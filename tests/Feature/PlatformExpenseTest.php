<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Ledger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlatformExpenseTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(User $user): void
    {
        $user = $user->fresh();
        $this->actingAs($user)->withSession(['auth_version' => (int) $user->auth_version]);
    }

    private function debt(User $user, string $platform, int $amount, int $count = 1, ?int $id = null)
    {
        return app(Ledger::class)->create($user, [
            'name' => 'Hutang tes',
            'creditor' => $platform,
            'creditor_id' => $id,
            'channel' => 'Online',
            'category_id' => DB::table('categories')->value('id'),
            'debt_type_id' => DB::table('debt_types')->value('id'),
            'principal' => $amount * $count,
            'monthly_installment' => $amount,
            'count' => $count,
            'first_due' => '2024-01-31',
        ]);
    }

    public function test_grouping_uses_actual_payment_dates_and_owner_scope(): void
    {
        $this->seed();
        [$user, $other] = User::factory()->count(2)->create();
        $id = DB::table('creditors')->insertGetId(['name' => 'Platform A', 'user_id' => $user->id]);
        $a = $this->debt($user, 'Platform A', 100000, 3, $id);
        $rows = $a->installments()->orderBy('number')->get();
        $rows[0]->payment()->create(['paid_on' => '2024-02-01']);
        $rows[1]->payment()->create(['paid_on' => '2024-02-02']);
        $b = $this->debt($user, 'Platform B', 300000);
        $b->installments()->firstOrFail()->payment()->create(['paid_on' => '2024-02-01']);
        $b->forceFill(['archived_at' => now()])->save();
        $c = $this->debt($user, 'Platform A', 50000, 1, $id);
        $c->installments()->firstOrFail()->payment()->create(['paid_on' => '2024-02-01']);
        $secret = $this->debt($other, 'Platform Rahasia', 900000);
        $secret->installments()->firstOrFail()->payment()->create(['paid_on' => '2024-02-01']);
        $this->signIn($user);
        foreach ([
            ['period=harian&date=2024-02-01', 450000, 150000, 2],
            ['period=bulanan&date=2024-02-15', 550000, 250000, 3],
            ['period=tahunan&date=2024-01-01', 550000, 250000, 3],
            ['period=custom&from=2024-02-01&to=2024-02-02', 550000, 250000, 3],
        ] as [$query, $total, $platformA, $count]) {
            $response = $this->get('/dashboard?' . $query)->assertOk()
                ->assertSee('Pengeluaran per platform')->assertSee('data-expense-segment', false)
                ->assertDontSee('Platform Rahasia');
            $this->assertEquals($total, $response->viewData('expense'));
            $platforms = $response->viewData('expenseByPlatform')->keyBy('platform');
            $this->assertCount(2, $platforms);
            $this->assertEquals($platformA, $platforms['Platform A']->amount);
            $this->assertEquals($count, $platforms['Platform A']->payment_count);
            $this->assertEquals(300000, $platforms['Platform B']->amount);
            $this->assertEquals(1, $platforms['Platform B']->payment_count);
        }
    }

    public function test_correction_cancellation_and_empty_period_are_reflected(): void
    {
        $this->seed();
        $user = User::factory()->create();
        $debt = $this->debt($user, 'Platform Koreksi', 500000);
        $payment = $debt->installments()->firstOrFail()->payment()->create(['paid_on' => '2024-02-01']);
        $this->signIn($user);
        $url = '/dashboard?period=harian&date=2024-02-01';
        $this->get($url)->assertOk()->assertViewHas('expense', 500000);
        $payment->update(['paid_on' => '2024-02-02']);
        $this->get($url)->assertOk()->assertViewHas('expense', 0)
            ->assertSee('Tidak ada pembayaran hutang pada periode ini.');
        $next = '/dashboard?period=harian&date=2024-02-02';
        $this->get($next)->assertOk()->assertViewHas('expense', 500000);
        $payment->delete();
        $this->get($next)->assertOk()->assertViewHas('expense', 0)
            ->assertDontSee('data-expense-row', false);
        $this->assertEquals(500000, $this->get($next)->viewData('balance'));
    }

    public function test_trashed_debt_is_excluded_and_legacy_platform_has_a_label(): void
    {
        $this->seed();
        $user = User::factory()->create();
        $legacy = $this->debt($user, 'Platform Lama', 120000);
        $legacy->installments()->firstOrFail()->payment()->create(['paid_on' => '2024-02-01']);
        $trash = $this->debt($user, 'Platform Sampah', 800000);
        // Deliberately construct an inconsistent historical record to test query-level defense.
        $trash->installments()->firstOrFail()->payment()->create(['paid_on' => '2024-02-01']);
        $trash->delete();
        $this->signIn($user);
        $response = $this->get('/dashboard?period=harian&date=2024-02-01')->assertOk()
            ->assertSee('Platform Lama')->assertDontSee('Platform Sampah');
        $this->assertEquals(120000, $response->viewData('expense'));
        $this->assertCount(1, $response->viewData('expenseByPlatform'));
    }
}
