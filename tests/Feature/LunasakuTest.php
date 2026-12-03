<?php

namespace Tests\Feature;

use App\Models\Debt;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LunasakuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        DB::table('creditors')->insert(['name' => 'Koperasi', 'user_id' => null]);
    }

    private function postLogin(array $data)
    {
        config(['lunasku.captcha' => 'math']);
        $this->get('/masuk')->assertOk();
        return $this->post('/masuk', $data + ['captcha' => (string) session('lunasku.captcha.answer')]);
    }

    private function asUser(User $user): static
    {
        return $this->actingAs($user->fresh())->withSession([
            'auth_version' => (int) $user->fresh()->auth_version,
        ]);
    }

    public function test_personal_references_are_private_and_cannot_be_forged(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        foreach (
            ['kategori' => 'categories', 'jenis' => 'debt_types', 'pemberi' => 'creditors']
            as $kind => $table
        ) {
            $this->asUser($a)
                ->post('/referensi/' . $kind, ['name' => 'Referensi rahasia'])
                ->assertRedirect();
            $id = DB::table($table)->where('user_id', $a->id)->value('id');
            $this->asUser($b)
                ->get('/referensi/' . $kind)
                ->assertOk()
                ->assertDontSee('Referensi rahasia');
            $field = [
                'categories' => 'category_id',
                'debt_types' => 'debt_type_id',
                'creditors' => 'creditor_id',
            ][$table];
            $this->post('/hutang', $this->payload([$field => $id]))->assertSessionHasErrors($field);
        }
        $this->assertDatabaseCount('debts', 0);
    }

    public function test_currency_input_and_payment_periods(): void
    {
        $u = User::factory()->create();
        $d = $this->createDebt($u, ['monthly_installment' => '1.000.000', 'count' => 1]);
        $this->assertEquals(1000000, $d->total);
        $i = $d->installments()->firstOrFail();
        $this->post(route('payments.store', [$d, $i]), [
            'paid_on' => '2024-02-29',
        ])->assertRedirect();
        foreach (['harian', 'bulanan', 'tahunan', 'custom'] as $period) {
            $this->get(
                route('dashboard', [
                    'period' => $period,
                    'date' => '2024-02-29',
                    'from' => '2024-02-29',
                    'to' => '2024-02-29',
                ]),
            )
                ->assertOk()
                ->assertViewHas('expense', 1000000);
        }
        $this->get('/dashboard?period=harian&date=2024-03-01')->assertViewHas('expense', 0);
        $this->get(
            '/dashboard?period=custom&from=2024-03-01&to=2024-02-01',
        )->assertSessionHasErrors('to');
        $this->post('/hutang', $this->payload(['monthly_installment' => '1.00.000']))->assertSessionHasErrors(
            'monthly_installment',
        );
    }

    public function test_every_table_accepts_allowed_page_sizes(): void
    {
        $u = User::factory()->create();
        $d = $this->createDebt($u);
        foreach ([10, 25, 50, 100] as $size) {
            foreach (
                [
                    '/hutang',
                    '/jadwal',
                    '/pembayaran',
                    '/referensi/pemberi',
                    '/hutang/' . $d->id,
                    '/hutang/' . $d->id . '?tab=riwayat',
                ]
                as $url
            ) {
                $this->get($url . (str_contains($url, '?') ? '&' : '?') . 'per_page=' . $size)
                    ->assertOk()
                    ->assertSee('Baris per halaman');
            }
        }
        $this->get('/hutang?per_page=999')->assertSessionHasErrors('per_page');
        $this->asUser(User::factory()->create(['role' => 'admin']))
            ->get('/admin/pengguna?per_page=100')
            ->assertOk()
            ->assertViewHas('users', fn($v) => $v->perPage() === 100);
    }

    private function payload(array $override = []): array
    {
        return array_replace(
            [
                'name' => 'Laptop kerja',
                'creditor_id' => DB::table('creditors')->value('id'),
                'channel' => 'Offline',
                'category_id' => DB::table('categories')->value('id'),
                'debt_type_id' => DB::table('debt_types')->value('id'),
                'count' => 3,
                'principal' => 300000,
                'monthly_installment' => 333333,
                'first_due' => '2024-01-31',
            ],
            $override,
        );
    }

    private function createDebt(User $u, array $override = []): Debt
    {
        $this->asUser($u)->post(route('debts.store'), $this->payload($override))->assertRedirect();

        return Debt::where('user_id', $u->id)->latest('id')->firstOrFail();
    }

    public function test_both_roles_render_inline_icons_in_navigation_and_dashboard_cards(): void
    {
        foreach (['admin', 'user'] as $role) {
            $html = $this->asUser(User::factory()->create(['role' => $role]))
                ->get(route('dashboard'))
                ->assertOk()
                ->getContent();
            $document = new \DOMDocument();
            $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new \DOMXPath($document);
            foreach (['//aside/nav/a', '//details/nav/a', '//div[@class="cardtop"]'] as $selector) {
                $elements = $xpath->query($selector);
                $this->assertGreaterThan(0, $elements->length);
                foreach ($elements as $element) {
                    $paths = $xpath->query(
                        './/svg[@aria-hidden="true"]/path[string-length(@d) > 0]',
                        $element,
                    );
                    $this->assertSame(
                        1,
                        $paths->length,
                        $role . ' / ' . trim($element->textContent),
                    );
                }
            }
        }
    }

    public function test_guest_login_and_footer_version_are_global(): void
    {
        config(['app.version' => '1.2.3']);
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/masuk')->assertOk()->assertSee('v1.2.3');
        $u = User::factory()->create();
        $this->postLogin(['email' => $u->email, 'password' => 'password'])->assertRedirect(
            route('dashboard'),
        );
        $this->get('/dashboard')->assertOk()->assertSee('Dashboard pribadi')->assertSee('v1.2.3');
        $this->post('/keluar')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_installments_preserve_whole_rupiah_and_month_end(): void
    {
        $u = User::factory()->create();
        $d = $this->createDebt($u, ['user_id' => 999]);
        $rows = $d->installments()->orderBy('number')->get();
        $this->assertEquals([333333, 333333, 333333], $rows->pluck('amount')->all());
        $this->assertSame(
            ['2024-01-31', '2024-02-29', '2024-03-31'],
            $rows->map(fn($i) => $i->due_on->toDateString())->all(),
        );
        $this->assertCount(3, $rows->pluck('id')->unique());
        $this->get(route('debts.index', ['q' => 'Koperasi']))
            ->assertOk()
            ->assertSee('Laptop kerja');
        $this->get(route('debts.index', ['q' => 'Tidak sesuai']))
            ->assertOk()
            ->assertDontSee('Laptop kerja');
        $this->get(route('dashboard'))->assertOk()->assertSee('Rp999.999');
    }

    public function test_debt_validation_rejects_zero_installments_and_invalid_references(): void
    {
        $this->asUser(User::factory()->create())
            ->post('/hutang', $this->payload(['count' => 0, 'category_id' => 9999]))
            ->assertSessionHasErrors(['count', 'category_id']);
        $this->post(
            '/hutang',
            $this->payload(['count' => 3, 'monthly_installment' => 2]),
        )->assertSessionHasErrors('monthly_installment');
        $this->assertDatabaseCount('debts', 0);
    }

    public function test_payment_is_idempotent_and_retains_period_and_transaction_date(): void
    {
        $u = User::factory()->create();
        $d = $this->createDebt($u);
        $i = $d->installments()->where('number', 2)->firstOrFail();
        $url = route('payments.store', [$d, $i]);
        $this->post($url, ['paid_on' => '2024-01-25', 'amount' => 1])->assertRedirect();
        $this->post($url, ['paid_on' => '2024-01-26'])->assertRedirect();
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame('2024-01-25', $i->payment()->firstOrFail()->paid_on->toDateString());
        $this->get(route('debts.show', $d))
            ->assertOk()
            ->assertDontSee('CIC-' . $i->id)
            ->assertSee('Rp666.666')
            ->assertSee('Februari 2024')
            ->assertSee('25 Januari 2024');
        $this->get(route('debts.show', [$d, 'tab' => 'riwayat']))
            ->assertOk()
            ->assertSee('CIC-' . $i->id)
            ->assertSee('BYR-' . Payment::firstOrFail()->id);
        $this->get('/jadwal')->assertOk()->assertDontSee($i->id);
        $this->get('/pembayaran')->assertOk()->assertSee($i->id);
    }

    public function test_paid_debt_stays_searchable_with_empty_outstanding_schedule(): void
    {
        $u = User::factory()->create();
        $d = $this->createDebt($u, ['count' => 1]);
        $i = $d->installments()->firstOrFail();
        $this->post(route('payments.store', [$d, $i]), [
            'paid_on' => today()->addDay()->toDateString(),
        ])->assertSessionHasErrors('paid_on');
        $this->post(route('payments.store', [$d, $i]), [
            'paid_on' => '2024-01-31',
        ])->assertRedirect();
        $this->get(route('debts.index', ['status' => 'lunas']))->assertSee('Laptop kerja');
        $this->get(route('debts.index', ['status' => 'aktif']))->assertDontSee('Laptop kerja');
        $this->get(route('debts.show', $d))->assertSee('Semua cicilan sudah lunas.');
    }

    public function test_debt_endpoints_scope_both_owner_and_installment(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $first = $this->createDebt($a);
        $other = $this->createDebt($b, ['name' => 'Catatan milik B']);
        $installment = $other->installments()->firstOrFail();
        $this->asUser($a)->get(route('debts.show', $other))->assertNotFound();
        $this->post(route('payments.store', [$other, $installment]), [
            'paid_on' => '2024-01-01',
        ])->assertNotFound();
        $this->post(route('payments.store', [$first, $installment]), [
            'paid_on' => '2024-01-01',
        ])->assertNotFound();
        foreach (['/hutang', '/jadwal', '/pembayaran', '/dashboard'] as $path) {
            $this->get($path)->assertOk()->assertDontSee('Catatan milik B');
        }
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_admin_can_manage_catalogs_but_cannot_read_or_pay_debts(): void
    {
        $u = User::factory()->create();
        $d = $this->createDebt($u);
        $this->asUser(User::factory()->create(['role' => 'admin']));
        foreach (
            ['/hutang', '/hutang/tambah', '/jadwal', '/pembayaran', route('debts.show', $d)]
            as $path
        ) {
            $this->get($path)->assertForbidden();
        }
        $this->post('/hutang', $this->payload())->assertForbidden();
        $this->post(route('payments.store', [$d, $d->installments()->firstOrFail()]), [
            'paid_on' => '2024-01-01',
        ])->assertForbidden();
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Pengguna terdaftar')
            ->assertDontSee('Laptop kerja')
            ->assertDontSee('Rp999.999');
        $this->post('/admin/referensi/kategori', ['name' => 'Darurat'])->assertRedirect();
        $this->get('/referensi/kategori')->assertSee('Darurat');
        $this->get('/admin/pengguna')->assertOk()->assertSee($u->email);
    }

    public function test_user_cannot_manage_accounts_and_admin_cannot_reset_an_admin(): void
    {
        $u = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->asUser($u)->get('/admin/pengguna')->assertForbidden();
        $this->post('/admin/pengguna', [
            'name' => 'X',
            'email' => 'x@example.test',
        ])->assertForbidden();
        $this->post(route('admin.users.reset', $u))->assertForbidden();
        $this->post('/admin/referensi/jenis', ['name' => 'X'])->assertForbidden();
        $this->get('/referensi/jenis')->assertOk()->assertDontSee('Tambah jenis');
        $this->asUser($admin)->post(route('admin.users.reset', $admin))->assertForbidden();
    }

    public function test_admin_creates_only_user_and_plaintext_is_shown_once(): void
    {
        $this->asUser(User::factory()->create(['role' => 'admin']));
        $values = ['name' => 'User Tes', 'email' => 'BARU@example.test', 'role' => 'admin'];
        $this->post('/admin/pengguna', $values)->assertRedirect(route('admin.credentials'));
        $u = User::whereEmail('baru@example.test')->firstOrFail();
        $this->assertSame('user', $u->role);
        $payload = json_decode(Crypt::decryptString(session('issued')), true);
        $this->assertTrue(Hash::check($payload['secret'], $u->password));
        $this->get(route('admin.credentials'))->assertOk()->assertSee($payload['secret']);
        $this->get(route('admin.credentials'))->assertRedirect(route('admin.users'));
        $this->post('/admin/pengguna', $values)->assertSessionHasErrors('email');
    }

    public function test_reset_revokes_old_session_and_requires_password_change(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $u = User::factory()->create();
        $this->asUser($admin)->post(route('admin.users.reset', $u))->assertRedirect();
        $temp = json_decode(Crypt::decryptString(session('issued')), true)['secret'];
        $this->actingAs($u->fresh())
            ->withSession(['auth_version' => 1])
            ->get('/dashboard')
            ->assertRedirect(route('login'));
        $this->postLogin([
            'email' => $u->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->postLogin(['email' => $u->email, 'password' => $temp])->assertRedirect(
            route('password.edit'),
        );
        $this->get('/hutang')->assertRedirect(route('password.edit'));
        $this->get('/password')->assertOk()->assertSee('Ganti password sementara');
        $this->post('/password', [
            'password' => $temp,
            'password_confirmation' => $temp,
        ])->assertSessionHasErrors('password');
        $new = 'Kata-baru-untuk-pengujian';
        $this->post('/password', [
            'password' => $new,
            'password_confirmation' => $new,
        ])->assertRedirect(route('dashboard'));
        $this->post('/keluar');
        $this->postLogin(['email' => $u->email, 'password' => $temp])->assertSessionHasErrors(
            'email',
        );
        $this->postLogin(['email' => $u->email, 'password' => $new])->assertRedirect(
            route('dashboard'),
        );
    }

    public function test_expired_temporary_password_cannot_open_a_session(): void
    {
        $u = User::factory()->create(['temporary_until' => now()->subSecond()]);
        $this->postLogin([
            'email' => $u->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_console_bootstrap_creates_admin_without_default_password(): void
    {
        $this->artisan('lunasaku:admin')
            ->expectsQuestion('Nama admin', 'Pengelola')
            ->expectsQuestion('Email admin', 'admin@example.test')
            ->expectsQuestion('Password admin (minimal 12 karakter)', 'uji-password-console')
            ->expectsQuestion('Ulangi password', 'uji-password-console')
            ->assertExitCode(0);
        $this->assertDatabaseHas('users', ['email' => 'admin@example.test', 'role' => 'admin']);
    }
}
