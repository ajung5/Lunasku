<?php

namespace Tests\Feature;

use App\Models\Debt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DebtLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        DB::table('creditors')->insert(['name' => 'Platform lifecycle', 'user_id' => null]);
    }

    private function signIn(User $user): void
    {
        $user = $user->fresh();
        $this->actingAs($user)->withSession(['auth_version' => (int) $user->auth_version]);
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Hutang lifecycle', 'creditor_id' => DB::table('creditors')->value('id'),
            'category_id' => DB::table('categories')->value('id'), 'debt_type_id' => DB::table('debt_types')->value('id'),
            'channel' => 'Online', 'principal' => '500.000', 'monthly_installment' => '216.666',
            'count' => 3, 'first_due' => '2024-01-31',
        ], $overrides);
    }

    private function create(User $owner, array $overrides = []): Debt
    {
        $this->signIn($owner);
        $this->post(route('debts.store'), $this->payload($overrides))->assertRedirect();
        return Debt::where('user_id', $owner->id)->latest('id')->firstOrFail();
    }

    private function editPayload(array $overrides = []): array
    {
        $data = $this->payload();
        unset($data['monthly_installment'], $data['count'], $data['first_due']);
        return array_replace($data, ['schedule_mode' => 'keep'], $overrides);
    }

    public function test_unpaid_debt_can_be_edited_and_rebuilt_without_changing_master_id(): void
    {
        $debt = $this->create(User::factory()->create());
        $this->get(route('debts.edit', $debt))->assertOk()->assertSee('Edit hutang');
        $ids = $debt->installments()->orderBy('number')->pluck('id')->all();
        $this->put(route('debts.update', $debt), $this->editPayload(['name' => 'Nama baru']))->assertRedirect();
        $this->assertSame($ids, $debt->installments()->orderBy('number')->pluck('id')->all());
        $this->put(route('debts.update', $debt), $this->payload(['name' => 'Nama baru', 'schedule_mode' => 'rebuild', 'monthly_installment' => '200.000', 'count' => 4, 'total' => 1, 'user_id' => 999]))->assertRedirect();
        $this->assertEquals(800000, $debt->fresh()->total);
        $rows = $debt->installments()->orderBy('number')->get();
        $this->assertEquals([200000, 200000, 200000, 200000], $rows->pluck('amount')->all());
        $this->assertSame(['2024-01-31', '2024-02-29', '2024-03-31', '2024-04-30'], $rows->map(fn ($i) => $i->due_on->toDateString())->all());
        $this->assertDatabaseHas('debt_audits', ['debt_id' => $debt->id, 'action' => 'schedule_updated']);
        $this->assertEquals($debt->user_id, $debt->fresh()->user_id);
    }

    public function test_paid_schedule_is_locked_and_principal_correction_requires_reason(): void
    {
        $debt = $this->create(User::factory()->create());
        $item = $debt->installments()->orderBy('number')->firstOrFail();
        $this->post(route('payments.store', [$debt, $item]), ['paid_on' => '2024-01-31'])->assertRedirect();
        $this->putJson(route('debts.update', $debt), $this->payload(['schedule_mode' => 'rebuild']))->assertUnprocessable()->assertJsonValidationErrors('schedule_mode');
        $this->putJson(route('debts.update', $debt), $this->editPayload(['count' => 99]))->assertUnprocessable();
        $this->putJson(route('debts.update', $debt), $this->editPayload(['principal' => 450000]))->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->put(route('debts.update', $debt), $this->editPayload(['principal' => 450000, 'reason' => 'Koreksi kontrak']))->assertRedirect();
        $this->assertEquals(450000, $debt->fresh()->principal);
        $this->assertEquals(649998, $debt->fresh()->total);
        $this->deleteJson(route('debts.destroy', $debt), ['confirm' => 1])->assertUnprocessable();
        $this->patchJson(route('debts.archive.store', $debt))->assertUnprocessable();
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('debt_audits', ['debt_id' => $debt->id, 'action' => 'debt_updated', 'reason' => 'Koreksi kontrak']);
    }

    public function test_soft_delete_restore_and_purge_update_dashboard_and_retain_audit(): void
    {
        $debt = $this->create(User::factory()->create());
        $item = $debt->installments()->firstOrFail();
        $this->get(route('debts.delete.confirm', $debt))->assertOk();
        $this->deleteJson(route('debts.destroy', $debt))->assertUnprocessable();
        $this->delete(route('debts.destroy', $debt), ['confirm' => 1])->assertRedirect();
        $this->assertSoftDeleted('debts', ['id' => $debt->id]);
        $this->get('/dashboard')->assertOk()->assertViewHas('balance', 0)->assertSee('Saldo hutang Anda Rp0.');
        $this->get('/jadwal')->assertDontSee($item->id);
        $this->get(route('debts.show', $debt))->assertNotFound();
        $this->post(route('payments.store', [$debt, $item]), ['paid_on' => '2024-01-31'])->assertNotFound();
        $this->get(route('debts.trash'))->assertOk()->assertSee($debt->name);
        $this->patch(route('debts.restore', $debt))->assertRedirect();
        $this->get('/dashboard')->assertViewHas('balance', 649998);
        $this->assertDatabaseHas('installments', ['id' => $item->id]);
        $this->delete(route('debts.destroy', $debt), ['confirm' => 1])->assertRedirect();
        $this->get(route('debts.purge.confirm', $debt))->assertOk();
        $this->deleteJson(route('debts.purge', $debt), ['confirmation' => 'SALAH', 'reason' => 'Duplikat'])->assertUnprocessable();
        $this->delete(route('debts.purge', $debt), ['confirmation' => 'HAPUS', 'reason' => 'Duplikat'])->assertRedirect();
        $this->assertDatabaseMissing('debts', ['id' => $debt->id]);
        $this->assertDatabaseMissing('installments', ['debt_id' => $debt->id]);
        $this->assertDatabaseHas('debt_audits', ['debt_id' => $debt->id, 'action' => 'debt_purged', 'reason' => 'Duplikat']);
        $this->get(route('debts.audit'))->assertOk()->assertSee('Dihapus permanen');
    }

    public function test_archive_preserves_expense_and_corrections_restore_outstanding_balance(): void
    {
        $debt = $this->create(User::factory()->create(), ['count' => 1, 'principal' => 100000]);
        $item = $debt->installments()->firstOrFail();
        $this->post(route('payments.store', [$debt, $item]), ['paid_on' => '2024-01-31'])->assertRedirect();
        $payment = $item->payment()->firstOrFail();
        $this->patch(route('debts.archive.store', $debt))->assertRedirect();
        $this->get('/hutang')->assertDontSee($debt->name);
        $this->get(route('debts.archive'))->assertSee($debt->name);
        $this->get('/dashboard?period=harian&date=2024-01-31')->assertViewHas('expense', 216666)->assertViewHas('paid', 216666);
        $this->get('/pembayaran')->assertSee($debt->name);
        $url = route('payments.correct', [$debt, $item, $payment]);
        $this->patchJson($url, ['paid_on' => '2024-02-01', 'reason' => 'Salah tanggal'])->assertUnprocessable();
        $this->patch(route('debts.unarchive', $debt))->assertRedirect();
        $this->patchJson($url, ['paid_on' => '2024-02-01'])->assertUnprocessable();
        $this->patch($url, ['paid_on' => '2024-02-01', 'reason' => 'Salah tanggal'])->assertRedirect();
        $this->get('/dashboard?period=harian&date=2024-01-31')->assertViewHas('expense', 0);
        $this->get('/dashboard?period=harian&date=2024-02-01')->assertViewHas('expense', 216666);
        $cancel = route('payments.cancel', [$debt, $item, $payment]);
        $this->deleteJson($cancel, ['confirm' => 1])->assertUnprocessable();
        $this->delete($cancel, ['confirm' => 1, 'reason' => 'Salah cicilan'])->assertRedirect();
        $this->assertDatabaseMissing('payments', ['id' => $payment->id]);
        $this->get('/dashboard')->assertViewHas('balance', 216666)->assertViewHas('paid', 0);
        $this->assertDatabaseHas('debt_audits', ['action' => 'payment_cancelled', 'debt_id' => $debt->id]);
        $this->post(route('payments.store', [$debt, $item]), ['paid_on' => '2024-02-01'])->assertRedirect();
        $this->assertDatabaseCount('payments', 1);
        $this->deleteJson($cancel, ['confirm' => 1, 'reason' => 'Stale form'])->assertNotFound();
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_ownership_reference_and_admin_boundaries_apply_to_lifecycle(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $foreign = $this->create($b, ['name' => 'Rahasia B']);
        $item = $foreign->installments()->firstOrFail();
        $payment = $item->payment()->create(['paid_on' => '2024-01-31']);
        $own = $this->create($a);
        $private = DB::table('creditors')->insertGetId(['name' => 'Rahasia platform', 'user_id' => $b->id]);
        $this->get(route('debts.edit', $foreign))->assertNotFound();
        $this->putJson(route('debts.update', $foreign), $this->editPayload())->assertNotFound();
        $this->putJson(route('debts.update', $own), $this->editPayload(['creditor_id' => $private]))->assertUnprocessable()->assertJsonValidationErrors('creditor_id');
        $this->deleteJson(route('debts.destroy', $foreign), ['confirm' => 1])->assertNotFound();
        $this->patchJson(route('payments.correct', [$own, $item, $payment]), ['paid_on' => '2024-01-30', 'reason' => 'Uji'])->assertNotFound();
        $this->deleteJson(route('payments.cancel', [$foreign, $item, $payment]), ['confirm' => 1, 'reason' => 'Uji'])->assertNotFound();
        $this->get(route('debts.audit'))->assertDontSee('Rahasia B');
        $this->get(route('debts.audit', ['debt' => $foreign->id]))->assertDontSee('Rahasia B');
        $this->signIn(User::factory()->create(['role' => 'admin']));
        foreach (['debts.trash', 'debts.archive', 'debts.audit'] as $route) $this->get(route($route))->assertForbidden();
        $this->get(route('debts.edit', $own))->assertForbidden();
    }
}
