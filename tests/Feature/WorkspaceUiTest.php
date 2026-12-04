<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DebtLifecycle;
use App\Services\Ledger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WorkspaceUiTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(User $user): void
    {
        $user = $user->fresh();
        $this->actingAs($user)->withSession(['auth_version' => (int) $user->auth_version]);
    }

    private function debt(User $user, string $name = 'Hutang tes')
    {
        return app(Ledger::class)->create($user, [
            'name' => $name, 'creditor' => 'Platform tes', 'channel' => 'Offline',
            'category_id' => DB::table('categories')->value('id'),
            'debt_type_id' => DB::table('debt_types')->value('id'),
            'principal' => 100000, 'monthly_installment' => 100000,
            'count' => 1, 'first_due' => '2024-01-31',
        ]);
    }

    public function test_profile_link_is_in_account_footer_for_both_roles(): void
    {
        foreach (['user', 'admin'] as $role) {
            $this->signIn(User::factory()->create(['role' => $role]));
            $response = $this->get(route('dashboard'))->assertOk()->assertSee('data-sidebar-toggle', false);
            $dom = new \DOMDocument();
            $dom->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new \DOMXPath($dom);
            $this->assertSame(1, $xpath->query('//aside[@id="workspace-sidebar"]/a[@aria-label="Profil saya"]')->length);
            $this->assertSame(0, $xpath->query('//aside/nav//a[@href="'.route('profile.edit').'"]')->length);
            $this->assertSame(1, $xpath->query('//details[contains(@class,"mobile-nav")]//a[@aria-label="Profil saya"]')->length);
            $this->get(route('profile.edit'))->assertOk()->assertSee('Profil saya');
        }
    }

    public function test_history_uses_dialogs_and_correction_retains_table_context(): void
    {
        $this->seed();
        $owner = User::factory()->create();
        $this->signIn($owner);
        $debt = $this->debt($owner);
        $item = $debt->installments()->firstOrFail();
        $payment = $item->payment()->create(['paid_on' => '2024-01-31']);
        $params = ['sort' => 'paid_on', 'direction' => 'asc', 'per_page' => '10', 'page' => '1'];
        $history = route('history', $params);
        $id = 'payment-correct-'.$payment->id;
        $this->get($history)->assertOk()->assertSee('data-dialog-open="'.$id.'"', false)
            ->assertSee('id="'.$id.'"', false)->assertSee('payment-cancel-'.$payment->id)
            ->assertDontSee('class="lifecycle-payment"', false);
        $this->get(route('debts.show', [$debt, 'tab' => 'riwayat']))->assertOk()->assertSee($id);
        $data = ['workspace_modal' => $id, 'return_to' => 'history', 'history_sort' => 'paid_on',
            'history_direction' => 'asc', 'history_per_page' => '10', 'history_page' => '1'];
        $url = route('payments.correct', [$debt, $item, $payment]);
        // A browser returns the same session cookie on redirect. PHPUnit does not
        // automatically maintain a cookie jar for independent requests.
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->from($history)->patch($url, $data + ['paid_on' => '9999-01-01', 'reason' => 'Uji'])
            ->assertRedirect($history)->assertSessionHasErrors('paid_on')
            ->assertSessionHas('workspace.payment_retry.modal', $id);
        $this->assertSame('2024-01-31', $payment->fresh()->paid_on->toDateString());
        $response = $this->get($history)->assertOk();
        $dom = new \DOMDocument();
        $dom->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($dom);
        $this->assertSame(1, $xpath->query('//dialog[@id="'.$id.'"][@data-reopen="true"]')->length);
        $this->assertSame(1, $xpath->query('//dialog[@data-reopen]')->length);
        $this->assertSame('9999-01-01', $xpath->query('//dialog[@id="'.$id.'"]//input[@name="paid_on"]')->item(0)->getAttribute('value'));
        $this->assertSame('Uji', $xpath->query('//dialog[@id="'.$id.'"]//textarea[@name="reason"]')->item(0)->textContent);
        $this->get($history)->assertOk()->assertDontSee('data-reopen', false);
        $this->patch($url, $data + ['paid_on' => '2024-02-01', 'reason' => 'Koreksi tanggal'])
            ->assertRedirect($history);
        $this->assertSame('2024-02-01', $payment->fresh()->paid_on->toDateString());
        $this->assertDatabaseHas('debt_audits', ['debt_id' => $debt->id, 'action' => 'payment_corrected', 'reason' => 'Koreksi tanggal']);
        $this->patch($url, ['paid_on' => '2024-02-02', 'reason' => 'Koreksi detail'])
            ->assertRedirect(route('debts.show', [$debt, 'tab' => 'riwayat']));
    }

    public function test_cancel_is_still_protected_and_archived_payment_has_no_action(): void
    {
        $this->seed();
        $owner = User::factory()->create();
        $this->signIn($owner);
        $debt = $this->debt($owner);
        $item = $debt->installments()->firstOrFail();
        $payment = $item->payment()->create(['paid_on' => '2024-01-31']);
        $url = route('payments.cancel', [$debt, $item, $payment]);
        $debt->forceFill(['archived_at' => now()])->save();
        $this->get(route('history'))->assertOk()->assertDontSee('payment-correct-'.$payment->id)->assertSee('Pulihkan dari arsip');
        $this->delete($url, ['reason' => 'Uji', 'confirm' => 1])->assertSessionHasErrors('lifecycle');
        $debt->forceFill(['archived_at' => null])->save();
        $this->delete($url, ['reason' => 'Uji'])->assertSessionHasErrors('confirm');
        $this->delete($url, ['reason' => 'Salah cicilan', 'confirm' => 1, 'return_to' => 'history', 'history_sort' => 'https://evil.example'])
            ->assertRedirect(route('history'));
        $this->assertDatabaseMissing('payments', ['id' => $payment->id]);
        $this->assertDatabaseHas('debt_audits', ['debt_id' => $debt->id, 'action' => 'payment_cancelled']);
    }

    public function test_cancel_validation_reopens_only_the_cancel_dialog(): void
    {
        $this->seed();
        $owner = User::factory()->create();
        $this->signIn($owner);
        $debt = $this->debt($owner);
        $item = $debt->installments()->firstOrFail();
        $payment = $item->payment()->create(['paid_on' => '2024-01-31']);
        $history = route('history');
        $id = 'payment-cancel-'.$payment->id;
        $this->get($history)->assertOk();
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->from($history)->delete(route('payments.cancel', [$debt, $item, $payment]), [
            'workspace_modal' => 'forged-modal', 'return_to' => 'history', 'reason' => 'Uji pembatalan',
        ])->assertRedirect($history)->assertSessionHasErrors('confirm')
            ->assertSessionHas('workspace.payment_retry.modal', $id);
        $response = $this->get($history)->assertOk();
        $dom = new \DOMDocument();
        $dom->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($dom);
        $this->assertSame(1, $xpath->query('//dialog[@id="'.$id.'"][@data-reopen="true"]')->length);
        $this->assertSame(1, $xpath->query('//dialog[@data-reopen]')->length);
        $this->assertSame('Uji pembatalan', $xpath->query('//dialog[@id="'.$id.'"]//textarea[@name="reason"]')->item(0)->textContent);
        $this->assertDatabaseHas('payments', ['id' => $payment->id]);
    }

    public function test_audit_dialog_is_private_and_escapes_snapshot(): void
    {
        $this->seed();
        [$owner, $other] = User::factory()->count(2)->create();
        $this->signIn($owner);
        $own = $this->debt($owner);
        $foreign = $this->debt($other, 'Rahasia pemilik lain');
        DebtLifecycle::record($own, 'debt_updated', ['name' => '<script>alert(123)</script>'], ['name' => 'Baru'], 'Alasan uji');
        DebtLifecycle::record($foreign, 'debt_updated', null, ['name' => 'Rahasia pemilik lain']);
        $response = $this->get(route('debts.audit'))->assertOk()->assertSee('audit-detail-')
            ->assertSee('Detail perubahan')->assertSee('Alasan uji')->assertSee('Sebelum')->assertSee('Sesudah')
            ->assertDontSee('Rahasia pemilik lain')->assertDontSee('<script>alert(123)</script>', false)
            ->assertDontSee('class="lifecycle-audit"', false);
        $dom = new \DOMDocument();
        $dom->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($dom);
        $this->assertGreaterThan(0, $xpath->query('//tbody//button[@aria-haspopup="dialog"]')->length);
        $this->assertSame(0, $xpath->query('//tbody//details')->length);
    }
}
