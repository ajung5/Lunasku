<?php

namespace Tests\Feature;

use App\Mail\InstallmentReminderMail;
use App\Mail\PasswordRecoveryMail;
use App\Models\Debt;
use App\Models\User;
use App\Services\Ledger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class SecureWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private function challenge(string $url): string
    {
        config(['lunasku.captcha' => 'math']);
        $this->get($url)->assertOk()->assertSee('data-theme-toggle', false);
        return (string) session('lunasku.captcha.answer');
    }

    public function test_login_captcha_is_required_and_single_use(): void
    {
        $user = User::factory()->create();
        $answer = $this->challenge('/masuk');
        $data = ['email' => $user->email, 'password' => 'password'];
        $this->post('/masuk', $data + ['captcha' => '0'])->assertSessionHasErrors('captcha');
        $this->post('/masuk', $data + ['captcha' => $answer])->assertSessionHasErrors('captcha');
        $this->assertGuest();
        $this->post('/masuk', $data + ['captcha' => $this->challenge('/masuk')])->assertRedirect(route('dashboard'));
        $this->get('/dashboard')->assertOk()->assertSee('data-theme-toggle', false);
    }

    public function test_turnstile_verification_fails_closed(): void
    {
        config(['lunasku.captcha' => 'turnstile', 'lunasku.turnstile_site_key' => 'site', 'lunasku.turnstile_secret_key' => 'secret']);
        $user = User::factory()->create();
        Http::fake(['https://challenges.cloudflare.com/*' => Http::sequence()->push(['success' => false])->push(['success' => true])]);
        $this->post('/masuk', ['email' => $user->email, 'password' => 'password', 'cf-turnstile-response' => 'invalid'])->assertSessionHasErrors('captcha');
        $this->assertGuest();
        $this->post('/masuk', ['email' => $user->email, 'password' => 'password', 'cf-turnstile-response' => 'valid'])->assertRedirect(route('dashboard'));
    }

    public function test_recovery_is_generic_single_use_and_revokes_previous_sessions(): void
    {
        Mail::fake();
        config(['app.url' => 'https://lunasku.example']);
        $user = User::factory()->create(['temporary_until' => now()->addDay()]);
        $url = route('password.request');
        $this->post(route('password.email'), ['email' => $user->email, 'captcha' => $this->challenge($url)])->assertSessionHas('status');
        $message = Mail::sent(PasswordRecoveryMail::class)->sole();
        $this->assertTrue($message->hasTo($user->email));
        $this->assertStringStartsWith('https://lunasku.example/', $message->resetUrl);
        $token = basename(parse_url($message->resetUrl, PHP_URL_PATH));
        $oldVersion = $user->fresh()->auth_version;
        $data = ['email' => $user->email, 'token' => $token, 'password' => 'Strong-new-password1!', 'password_confirmation' => 'Strong-new-password1!'];
        $this->post(route('password.reset.store'), $data)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check($data['password'], $user->fresh()->password));
        $this->assertNull($user->fresh()->temporary_until);
        $this->assertSame($oldVersion + 1, $user->fresh()->auth_version);
        $this->post(route('password.reset.store'), $data)->assertSessionHasErrors('email');
        $this->post(route('password.email'), ['email' => 'unknown@example.test', 'captcha' => $this->challenge($url)])->assertSessionHas('status');
        Mail::assertSentCount(1);
        $this->actingAs($user->fresh())->withSession(['auth_version' => $oldVersion])->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_expired_reset_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $token = Password::broker('users')->createToken($user);
        DB::table('password_reset_tokens')->where('email', $user->email)->update(['created_at' => now()->subHours(2)]);
        $this->post(route('password.reset.store'), ['email' => $user->email, 'token' => $token, 'password' => 'Strong-new-password1!', 'password_confirmation' => 'Strong-new-password1!'])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_email_templates_render_with_brand_and_safe_subjects(): void
    {
        $reset = new PasswordRecoveryMail('https://lunasku.example/reset-password/test', 60);
        $this->assertStringContainsString('Atur password baru', $reset->render());
        $reminder = new InstallmentReminderMail(1, 'Hutang contoh', 'Platform contoh', 2, '4 Desember 2026', 350000, 'https://lunasku.example/jadwal');
        $this->assertStringContainsString('Rp350.000', $reminder->render());
        $this->assertStringNotContainsString('Hutang contoh', $reminder->envelope()->subject);
    }

    private function debt(User $owner, int $days): Debt
    {
        return app(Ledger::class)->create($owner, ['name' => 'Test debt', 'creditor' => 'Test platform',
            'category_id' => DB::table('categories')->value('id'), 'debt_type_id' => DB::table('debt_types')->value('id'),
            'channel' => 'Offline', 'principal' => 100000, 'monthly_installment' => 100000, 'count' => 1,
            'first_due' => now('Asia/Jakarta')->addDays($days)->toDateString()]);
    }

    public function test_reminder_offsets_owner_filters_and_deduplication(): void
    {
        $this->seed();
        Mail::fake();
        config(['lunasku.reminders_enabled' => true, 'app.url' => 'https://lunasku.example']);
        $owner = User::factory()->create();
        $other = User::factory()->create();
        foreach ([7,5,3,1,2,0] as $days) {
            $this->debt($owner, $days);
        }
        $this->debt($other, 7);
        $archived = $this->debt($owner, 7);
        $archived->archived_at = now(); $archived->save();
        $this->debt($owner, 5)->delete();
        $this->debt($owner, 3)->installments()->firstOrFail()->payment()->create(['paid_on' => today()]);
        $this->artisan('lunasku:remind', ['--dry-run' => true])->assertSuccessful();
        Mail::assertNothingSent();
        $this->artisan('lunasku:remind')->assertSuccessful();
        $this->artisan('lunasku:remind')->assertSuccessful();
        Mail::assertSentCount(5);
        foreach ([7,5,3,1] as $days) {
            Mail::assertSent(InstallmentReminderMail::class, fn ($mail) => $mail->days === $days && $mail->hasTo($owner->email) && !$mail->hasTo($other->email));
        }
        Mail::assertSent(InstallmentReminderMail::class, fn ($mail) => $mail->days === 7 && $mail->hasTo($other->email));
        $this->assertDatabaseCount('installment_reminders', 5);
    }
}
