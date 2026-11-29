<?php

namespace Tests\Feature;

use App\Models\Debt;
use App\Models\User;
use App\Services\Ledger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinancingTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $this->seed();
        DB::table('creditors')->insert(['name' => 'Platform Tes', 'user_id' => null]);
        $user = User::factory()->create()->fresh();
        $this->actingAs($user)->withSession(['auth_version' => (int) $user->auth_version]);
        return $user;
    }

    private function payload(array $override = []): array
    {
        return array_replace([
            'name' => 'Pinjaman pribadi',
            'creditor_id' => DB::table('creditors')->value('id'),
            'channel' => 'Online',
            'category_id' => DB::table('categories')->value('id'),
            'debt_type_id' => DB::table('debt_types')->value('id'),
            'principal' => '500.000',
            'monthly_installment' => '216.666',
            'count' => 3,
            'first_due' => '2024-01-31',
        ], $override);
    }

    public function test_financing_is_calculated_on_server_and_schedule_is_uniform(): void
    {
        $user = $this->owner();
        $this->get(route('debts.create'))->assertOk()
            ->assertSee('Nilai transaksi / plafond')->assertSee('Nominal cicilan per bulan')
            ->assertSee('Tenor')->assertSee('Platform')->assertSee('data-finance-total', false)
            ->assertDontSee('name="total"', false);
        $this->post(route('debts.store'), $this->payload(['total' => 1, 'interest' => 1]))
            ->assertRedirect();
        $debt = Debt::where('user_id', $user->id)->sole();
        $this->assertEquals(500000, $debt->principal);
        $this->assertEquals(216666, $debt->monthly_installment);
        $this->assertEquals(649998, $debt->total);
        $rows = $debt->installments()->orderBy('number')->get();
        $this->assertEquals([216666, 216666, 216666], $rows->pluck('amount')->all());
        $this->assertSame(['2024-01-31', '2024-02-29', '2024-03-31'],
            $rows->map(fn ($row) => $row->due_on->toDateString())->all());
        $this->get(route('debts.show', $debt))->assertOk()->assertSee('Rp649.998')
            ->assertSee('Rp149.998')->assertSee('30,00%');
        $this->post(route('payments.store', [$debt, $rows[0]]), ['paid_on' => '2024-01-31'])
            ->assertRedirect();
        $this->get(route('debts.show', $debt))->assertOk()->assertSee('Rp433.332')
            ->assertSee('Rp216.666')->assertSee('Rp149.998');
    }

    public function test_invalid_financing_is_rejected_without_creating_debt(): void
    {
        $this->owner();
        foreach ([
            [['principal' => '1.00.000'], 'principal'],
            [['principal' => ['500000']], 'principal'],
            [['principal' => 0], 'principal'],
            [['monthly_installment' => '216,666'], 'monthly_installment'],
            [['monthly_installment' => 0], 'monthly_installment'],
            [['monthly_installment' => 100000], 'monthly_installment'],
            [['monthly_installment' => 999999999999, 'count' => 360], 'monthly_installment'],
            [['count' => 361], 'count'],
            [['count' => 0], 'count'],
            [['principal' => null, 'total' => 649998], 'principal'],
        ] as [$override, $field]) {
            $this->postJson(route('debts.store'), $this->payload($override))
                ->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->assertDatabaseCount('debts', 0);
        $this->assertDatabaseCount('installments', 0);
    }

    public function test_zero_interest_and_platform_labels(): void
    {
        $user = $this->owner();
        $this->post(route('debts.store'), $this->payload([
            'principal' => 300000, 'monthly_installment' => 100000,
        ]))->assertRedirect();
        $debt = Debt::where('user_id', $user->id)->sole();
        $this->get(route('debts.show', $debt))->assertOk()->assertSee('0,00%');
        $this->get('/referensi/pemberi')->assertOk()->assertSee('Platform')
            ->assertSee('Nama platform baru')->assertDontSee('Pemberi pinjaman');
    }

    public function test_legacy_migration_preserves_schedule_and_payment(): void
    {
        $user = $this->owner();
        $attributes = $this->payload();
        unset($attributes['principal'], $attributes['monthly_installment']);
        $attributes['creditor'] = 'Platform Tes';
        $legacy = app(Ledger::class)->create($user, $attributes + ['total' => 1000000]);
        $uniform = app(Ledger::class)->create($user, $attributes + ['total' => 900000]);
        $rows = $legacy->installments()->orderBy('number')->get();
        $rows[0]->payment()->create(['paid_on' => '2024-01-31']);
        $migration = require database_path('migrations/2026_11_29_000003_add_financing_to_debts.php');
        $migration->down();
        $migration->up();
        $this->assertNull($legacy->fresh()->principal);
        $this->assertNull($legacy->fresh()->monthly_installment);
        $this->assertEquals(300000, $uniform->fresh()->monthly_installment);
        $this->assertNull($uniform->fresh()->principal);
        $this->assertEquals([333334, 333333, 333333],
            $legacy->installments()->orderBy('number')->pluck('amount')->all());
        $this->assertSame($rows->pluck('id')->all(),
            $legacy->installments()->orderBy('number')->pluck('id')->all());
        $this->assertDatabaseCount('payments', 1);
        $this->get(route('debts.show', $legacy))->assertOk()->assertSee('Belum diketahui')
            ->assertSee('Lihat jadwal cicilan')->assertSee('Rp666.666');
    }
}
