<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Ledger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TableInteractionTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(User $user): void
    {
        $user = $user->fresh();
        $this->actingAs($user)->withSession(['auth_version' => (int) $user->auth_version]);
    }

    private function debt(User $user, array $values = [])
    {
        return app(Ledger::class)->create(
            $user,
            $values + [
                'name' => 'Hutang contoh',
                'creditor' => 'Koperasi',
                'channel' => 'Offline',
                'category_id' => DB::table('categories')->value('id'),
                'debt_type_id' => DB::table('debt_types')->value('id'),
                'count' => 1,
                'total' => 1000,
                'first_due' => '2024-01-31',
            ],
        );
    }

    public function test_numeric_sort_runs_before_pagination_and_retains_filters(): void
    {
        $this->seed();
        [$user, $other] = User::factory()->count(2)->create();
        foreach (range(1, 61) as $n) {
            $this->debt($user, ['name' => sprintf('Hutang %02d', $n), 'total' => $n * 100]);
        }
        $this->debt($other, ['name' => 'Rahasia pengguna lain', 'total' => 1]);
        $this->signIn($user);
        $base = '/hutang?q=Hutang&status=aktif&per_page=10&sort=balance&direction=asc';
        $first = $this->get($base)->assertOk()->assertDontSee('Rahasia pengguna lain');
        $this->assertEquals(
            range(100, 1000, 100),
            $first->viewData('debts')->pluck('balance')->all(),
        );
        $second = $this->get($base . '&page=2')->assertOk();
        $this->assertEquals(
            range(1100, 2000, 100),
            $second->viewData('debts')->pluck('balance')->all(),
        );
        $second
            ->assertSee('11–20 dari 61')
            ->assertSee('aria-current="page"', false)
            ->assertSee('Prev')
            ->assertSee('Next');

        $dom = new \DOMDocument();
        $dom->loadHTML($second->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($dom);
        foreach ($xpath->query('//nav[@aria-label="Halaman data"]/a') as $link) {
            parse_str(parse_url($link->getAttribute('href'), PHP_URL_QUERY), $query);
            $this->assertSame('10', $query['per_page']);
            $this->assertSame('balance', $query['sort']);
            $this->assertSame('Hutang', $query['q']);
            $this->assertSame('aktif', $query['status']);
        }
        foreach ($xpath->query('//th/a') as $link) {
            parse_str(parse_url($link->getAttribute('href'), PHP_URL_QUERY), $query);
            $this->assertArrayNotHasKey('page', $query);
            $this->assertSame('10', $query['per_page']);
        }
        $this->assertSame(0, $xpath->query('//form[@data-page-size]/input[@name="page"]')->length);
        $this->get($base . '&page=7')
            ->assertSee('61–61 dari 61')
            ->assertSee('aria-disabled="true"', false);
        $desc = $this->get(str_replace('direction=asc', 'direction=desc', $base))->assertOk();
        $this->assertEquals(6100, $desc->viewData('debts')->first()->balance);
    }

    public function test_all_user_columns_sort_in_both_directions_without_changing_latest_payment(): void
    {
        $this->seed();
        $user = User::factory()->create();
        $debt = $this->debt($user, ['count' => 12, 'total' => 12000]);
        $installments = $debt->installments()->orderBy('number')->get();
        $installments[0]->payment()->create(['paid_on' => '2024-03-20']);
        $installments[1]->payment()->create(['paid_on' => '2024-01-10']);
        $this->signIn($user);
        $routes = [
            '/hutang' => ['name', 'channel', 'balance', 'paid_count', 'status'],
            '/jadwal' => ['debt', 'number', 'due_on', 'amount'],
            '/pembayaran' => ['debt', 'number', 'due_on', 'amount', 'paid_on'],
            '/hutang/' . $debt->id => ['number', 'due_on', 'amount'],
            '/hutang/' . $debt->id . '?tab=riwayat' => ['number', 'due_on', 'amount', 'paid_on'],
        ];
        foreach ($routes as $url => $columns) {
            foreach ($columns as $column) {
                foreach (['asc', 'desc'] as $direction) {
                    $this->get(
                        $url .
                            (str_contains($url, '?') ? '&' : '?') .
                            http_build_query([
                                'sort' => $column,
                                'direction' => $direction,
                                'per_page' => 10,
                            ]),
                    )
                        ->assertOk()
                        ->assertSee(
                            'aria-sort="' .
                                ($direction === 'asc' ? 'ascending' : 'descending') .
                                '"',
                            false,
                        );
                }
            }
        }
        $response = $this->get(
            '/hutang/' . $debt->id . '?tab=riwayat&sort=paid_on&direction=asc',
        )->assertOk();
        $this->assertSame('2024-03-20', $response->viewData('latest')->paid_on->toDateString());
        $this->assertSame(
            '2024-01-10',
            $response->viewData('rows')->first()->paid_on->toDateString(),
        );
        $rows = $this->get('/jadwal?sort=number&direction=desc')->viewData('rows');
        $this->assertSame(range(12, 3), $rows->pluck('number')->all());
        $rows = $this->get('/pembayaran?sort=due_on&direction=asc')->viewData('rows');
        $this->assertSame([1, 2], $rows->map(fn($row) => $row->installment->number)->all());
    }

    public function test_catalog_and_accounts_sorting_preserves_access_boundaries(): void
    {
        $this->seed();
        [$user, $other] = User::factory()->count(2)->create();
        foreach (
            ['kategori' => 'categories', 'jenis' => 'debt_types', 'pemberi' => 'creditors']
            as $kind => $table
        ) {
            DB::table($table)->insert([
                ['name' => 'Z Umum', 'user_id' => null],
                ['name' => 'A Pribadi', 'user_id' => $user->id],
                ['name' => 'Rahasia lainnya', 'user_id' => $other->id],
            ]);
            $this->signIn($user);
            foreach (['name', 'scope'] as $column) {
                foreach (['asc', 'desc'] as $direction) {
                    $this->get(
                        '/referensi/' . $kind . '?sort=' . $column . '&direction=' . $direction,
                    )
                        ->assertOk()
                        ->assertDontSee('Rahasia lainnya');
                }
            }
            $this->assertSame(
                'A Pribadi',
                $this->get('/referensi/' . $kind . '?sort=scope')
                    ->viewData('items')
                    ->first()->name,
            );
        }
        $admin = User::factory()->create(['role' => 'admin']);
        $this->signIn($admin);
        foreach (['name', 'email', 'password_status'] as $column) {
            foreach (['asc', 'desc'] as $direction) {
                $this->get('/admin/pengguna?sort=' . $column . '&direction=' . $direction)
                    ->assertOk()
                    ->assertViewHas('users', fn($users) => $users->total() === 2);
            }
        }
        $this->get('/referensi/kategori?sort=scope')
            ->assertDontSee('A Pribadi')
            ->assertDontSee('Rahasia lainnya');
        $this->get('/hutang?sort=name')->assertForbidden();
    }

    public function test_invalid_sort_parameters_are_rejected_and_empty_tables_render(): void
    {
        $user = User::factory()->create();
        $this->signIn($user);
        $this->get('/hutang')
            ->assertOk()
            ->assertSee('0–0 dari 0')
            ->assertSee('Prev')
            ->assertSee('Next');
        foreach (
            [
                'sort=amount',
                'sort[]=name',
                'sort=name%20desc',
                'direction=sideways',
                'direction[]=asc',
            ]
            as $query
        ) {
            $this->getJson('/hutang?' . $query)->assertUnprocessable();
        }
        $this->getJson('/hutang?per_page=500')->assertUnprocessable();
    }
}
