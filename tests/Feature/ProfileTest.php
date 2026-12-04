<?php

namespace Tests\Feature;

use App\Mail\VerifyProfileEmailMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(User $user): void
    {
        $user = $user->fresh();
        $this->actingAs($user)->withSession(['auth_version' => (int) $user->auth_version]);
    }

    private function emailToken(User $user, string $email): string
    {
        Mail::fake();
        config(['app.url' => 'https://lunasku.example']);
        $this->signIn($user);
        $this->post(route('profile.email.request'), ['email' => $email, 'current_password' => 'password'])
            ->assertRedirect(route('profile.edit'))->assertSessionHas('status');
        $mail = Mail::sent(VerifyProfileEmailMail::class)->sole();
        $this->assertTrue($mail->hasTo(strtolower($email)));
        $this->assertStringStartsWith('https://lunasku.example/', $mail->verifyUrl);
        parse_str(parse_url($mail->verifyUrl, PHP_URL_QUERY), $query);
        return $query['token'];
    }

    public function test_guest_and_temporary_account_cannot_manage_profile(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->patch(route('profile.update'), ['name' => 'Other'])->assertRedirect(route('login'));
        $user = User::factory()->create(['temporary_until' => now()->addDay()]);
        $this->signIn($user);
        $this->get(route('profile.edit'))->assertRedirect(route('password.edit'));
        $this->patch(route('profile.update'), ['name' => 'Other'])->assertRedirect(route('password.edit'));
    }

    public function test_both_roles_can_edit_own_name_but_cannot_change_privileges(): void
    {
        $other = User::factory()->create();
        foreach (['admin', 'user'] as $role) {
            $user = User::factory()->create(['role' => $role])->fresh();
            $this->signIn($user);
            $this->get(route('profile.edit'))->assertOk()->assertSee('Profil saya')->assertSee($user->email);
            $this->patch(route('profile.update'), ['name' => 'Nama Baru', 'id' => $other->id, 'role' => 'superadmin', 'email' => 'forged@example.test', 'auth_version' => 999])
                ->assertRedirect(route('profile.edit'));
            $updated = $user->fresh();
            $this->assertSame('Nama Baru', $updated->name);
            $this->assertSame($role, $updated->role);
            $this->assertSame($user->email, $updated->email);
            $this->assertSame($user->auth_version, $updated->auth_version);
            $this->assertSame($other->name, $other->fresh()->name);
        }
    }

    public function test_email_requires_current_password_and_unique_address(): void
    {
        Mail::fake();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->signIn($owner);
        $this->post(route('profile.email.request'), ['email' => 'new@example.test', 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->post(route('profile.email.request'), ['email' => strtoupper($other->email), 'current_password' => 'password'])->assertSessionHasErrors('email');
        $this->assertSame($owner->email, $owner->fresh()->email);
        Mail::assertNothingSent();
    }

    public function test_email_verification_is_owner_bound_single_use_and_revokes_reset_tokens(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $version = $owner->fresh()->auth_version;
        $broker = Password::broker('users');
        $oldToken = $broker->createToken($owner);
        $email = 'new@example.test';
        $token = $this->emailToken($owner, strtoupper($email));
        $this->assertSame($owner->email, $owner->fresh()->email);
        $this->get(route('profile.email.confirm', ['token' => $token]))->assertOk()->assertSee($email);
        $this->assertSame($owner->email, $owner->fresh()->email); // GET never changes state.
        $this->signIn($other);
        $this->post(route('profile.email.verify'), ['token' => $token, 'current_password' => 'password'])->assertForbidden();
        $this->signIn($owner);
        $this->post(route('profile.email.verify'), ['token' => $token, 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->post(route('profile.email.verify'), ['token' => $token, 'current_password' => 'password'])->assertRedirect(route('profile.edit'));
        $updated = $owner->fresh();
        $this->assertSame($email, $updated->email);
        $this->assertNotNull($updated->email_verified_at);
        $this->assertSame($version + 1, $updated->auth_version);
        $this->assertFalse($broker->tokenExists($owner, $oldToken));
        $this->assertSame($version + 1, session('auth_version'));
        $this->get(route('profile.edit'))->assertOk()->assertSee($email);
        $this->post(route('profile.email.verify'), ['token' => $token, 'current_password' => 'password'])->assertForbidden();
        $this->withSession(['auth_version' => $version])->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_expired_or_tampered_email_link_is_rejected(): void
    {
        $owner = User::factory()->create();
        $token = $this->emailToken($owner, 'next@example.test');
        $this->get(route('profile.email.confirm', ['token' => 'tampered']))->assertForbidden();
        $this->travel(31)->minutes();
        $this->post(route('profile.email.verify'), ['token' => $token, 'current_password' => 'password'])->assertForbidden();
        $this->assertSame($owner->email, $owner->fresh()->email);
    }

    public function test_email_taken_after_request_cannot_be_claimed(): void
    {
        $owner = User::factory()->create();
        $token = $this->emailToken($owner, 'next@example.test');
        User::factory()->create(['email' => 'next@example.test']);
        $this->post(route('profile.email.verify'), ['token' => $token, 'current_password' => 'password'])->assertSessionHasErrors('email');
        $this->assertSame($owner->email, $owner->fresh()->email);
    }

    public function test_password_change_validates_and_revokes_sessions_and_recovery(): void
    {
        $user = User::factory()->create();
        $this->signIn($user);
        $version = $user->fresh()->auth_version;
        $broker = Password::broker('users');
        $token = $broker->createToken($user);
        $new = 'Strong-new-password1!';
        $this->patch(route('profile.password.update'), ['current_password' => 'wrong', 'password' => $new, 'password_confirmation' => $new])->assertSessionHasErrors('current_password');
        $this->patch(route('profile.password.update'), ['current_password' => 'password', 'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->patch(route('profile.password.update'), ['current_password' => 'password', 'password' => $new, 'password_confirmation' => 'different'])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->patch(route('profile.password.update'), ['current_password' => 'password', 'password' => $new, 'password_confirmation' => $new])->assertRedirect(route('profile.edit'));
        $updated = $user->fresh();
        $this->assertTrue(Hash::check($new, $updated->password));
        $this->assertSame($version + 1, $updated->auth_version);
        $this->assertNotSame($user->remember_token, $updated->remember_token);
        $this->assertFalse($broker->tokenExists($user, $token));
        $this->get(route('profile.edit'))->assertOk();
        $this->withSession(['auth_version' => $version])->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_verification_email_has_brand_and_no_financial_data(): void
    {
        $mail = new VerifyProfileEmailMail('https://lunasku.example/profil/email/verifikasi?token=example', 30);
        $this->assertStringContainsString('Verifikasi email baru', $mail->render());
        $this->assertStringContainsString('Lunas', $mail->render());
        $this->assertStringNotContainsString('Rp', $mail->envelope()->subject);
    }
}
