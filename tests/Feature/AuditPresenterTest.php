<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AuditPresenter;
use App\Services\DebtLifecycle;
use App\Services\Ledger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditPresenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_comparison_formats_dates_and_unchanged_amounts(): void
    {
        $before = ['paid_on' => '2024-01-31', 'amount' => 850000, 'number' => 3];
        $after = ['paid_on' => '2024-02-01', 'amount' => '850000', 'number' => 3];
        $detail = AuditPresenter::present(json_encode($before), json_encode($after));
        $this->assertSame([['label' => 'Tanggal bayar', 'before' => '31 Januari 2024', 'after' => '1 Februari 2024']], $detail['changed']);
        $this->assertContains(['label' => 'Nominal pembayaran', 'before' => 'Rp850.000', 'after' => 'Rp850.000'], $detail['unchanged']);
        $this->assertFalse($detail['schedule']['available']);
    }

    public function test_schedule_creation_rebuild_and_missing_snapshots_are_distinguished(): void
    {
        $before = ['category_id' => 3, 'tenor' => 2, 'schedule' => [
            ['id' => 'old-1', 'number' => 1, 'amount' => 200000, 'due_on' => '2024-01-31'],
            ['id' => 'old-2', 'number' => 2, 'amount' => 200000, 'due_on' => '2024-02-29'],
        ]];
        $after = ['category_id' => 3, 'tenor' => 1, 'schedule' => [
            ['id' => 'new-1', 'number' => 1, 'amount' => 400000, 'due_on' => '2024-01-31'],
        ]];
        $detail = AuditPresenter::present(json_encode($before), json_encode($after));
        $this->assertTrue($detail['has_reference_ids']);
        $this->assertCount(2, $detail['schedule']['changed']);
        $this->assertSame('Cicilan ke-1', $detail['schedule']['changed'][0]['label']);
        $this->assertContains('Nominal cicilan: Rp400.000', $detail['schedule']['changed'][0]['after']);
        $this->assertSame(['Tidak ada cicilan'], $detail['schedule']['changed'][1]['after']);
        $creation = AuditPresenter::present(null, json_encode($after));
        $this->assertSame('absent', $creation['before_status']);
        $this->assertSame(['Tidak ada data'], $creation['schedule']['changed'][0]['before']);
        $missing = AuditPresenter::present(json_encode(['tenor' => 1]), json_encode($after));
        $this->assertSame(['Jadwal tidak tercatat'], $missing['schedule']['changed'][0]['before']);
    }

    public function test_invalid_and_legacy_snapshots_do_not_invent_values(): void
    {
        $detail = AuditPresenter::present('{broken', json_encode(['principal' => null, 'archived_at' => null, 'extra' => ['note' => 'Legacy']]));
        $this->assertSame('invalid', $detail['before_status']);
        $this->assertContains(['label' => 'Nilai transaksi / plafond', 'before' => 'Data tidak dapat dibaca', 'after' => 'Belum tercatat'], $detail['changed']);
        $this->assertContains(['label' => 'Extra / note', 'before' => 'Data tidak dapat dibaca', 'after' => 'Legacy'], $detail['changed']);
        $this->assertSame('invalid', AuditPresenter::present('"not an object"', null)['before_status']);
    }

    public function test_modal_displays_readable_comparison_without_raw_json_and_preserves_audit(): void
    {
        $this->seed();
        $owner = User::factory()->create(['role' => 'user']);
        $owner = $owner->fresh();
        $this->actingAs($owner)->withSession(['auth_version' => (int) $owner->auth_version]);
        $debt = app(Ledger::class)->create($owner, [
            'name' => 'Hutang uji audit', 'creditor' => 'Platform tes', 'channel' => 'Offline',
            'category_id' => DB::table('categories')->value('id'), 'debt_type_id' => DB::table('debt_types')->value('id'),
            'principal' => 850000, 'monthly_installment' => 850000, 'count' => 1, 'first_due' => '2024-01-31',
        ]);
        DebtLifecycle::record($debt, 'payment_corrected', ['paid_on' => '2024-01-31', 'amount' => 850000], ['paid_on' => '2024-02-01', 'amount' => 850000], '<script>alert(7)</script>');
        $audit = DB::table('debt_audits')->where('debt_id', $debt->id)->where('action', 'payment_corrected')->first();
        $response = $this->get(route('debts.audit'))->assertOk()->assertSee('Perubahan utama')->assertSee('Sebelum')->assertSee('Sesudah')
            ->assertSee('31 Januari 2024')->assertSee('1 Februari 2024')->assertSee('Rp850.000')->assertSee('Jadwal cicilan')
            ->assertDontSee('<script>alert(7)</script>', false);
        $dom = new \DOMDocument();
        $dom->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($dom);
        $dialog = '//dialog[@id="audit-detail-'.$audit->id.'"]';
        $this->assertSame(0, $xpath->query($dialog.'//pre')->length);
        $this->assertSame(1, $xpath->query($dialog.'//*[contains(@class,"audit-changed")]')->length);
        $this->assertStringContainsString('Tanggal bayar', $xpath->query($dialog.'//*[contains(@class,"audit-changed")]')->item(0)->textContent);
        $this->assertSame($audit->before_state, DB::table('debt_audits')->where('id', $audit->id)->value('before_state'));
        $this->assertSame($audit->after_state, DB::table('debt_audits')->where('id', $audit->id)->value('after_state'));
    }
}
