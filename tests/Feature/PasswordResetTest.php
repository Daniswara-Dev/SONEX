<?php

namespace Tests\Feature;

use App\Mail\PasswordResetMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_forgot_password_pages_render_cleanly(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Lupa kata sandi?')
            ->assertSee(route('password.request'))
            ->assertDontSee('/auth/google/redirect')
            ->assertDontSee('/auth/github/redirect');

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Kirim Tautan Reset');
    }

    public function test_forgot_password_sends_custom_mail_and_prevents_account_enumeration(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'name' => 'Raka Pratama',
            'email' => 'raka@example.com',
            'password' => Hash::make('old-password-123'),
        ]);

        // 1. Registered email receives PasswordResetMail and neutral message
        $registeredRes = $this->post(route('password.email'), [
            'email' => 'raka@example.com',
        ]);
        $registeredRes->assertRedirect();
        $registeredRes->assertSessionHas('status');
        $neutralMessage = (string) session('status');

        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $mail) use ($user): bool {
            return $mail->hasTo($user->email)
                && $mail->userName === 'Raka Pratama'
                && str_contains($mail->resetUrl, '/reset-password/');
        });

        // 2. Unregistered email receives the EXACT same neutral message & sends no mail
        Mail::fake();
        $unknownRes = $this->post(route('password.email'), [
            'email' => 'tidak-terdaftar@example.com',
        ]);
        $unknownRes->assertRedirect();
        $unknownRes->assertSessionHas('status', $neutralMessage);
        Mail::assertNothingSent();
    }

    public function test_password_reset_updates_password_rotates_remember_token_and_rejects_reuse(): void
    {
        $user = User::factory()->create([
            'email' => 'nadia@example.com',
            'password' => Hash::make('sandi-lama-123'),
            'remember_token' => 'old-remember-token-xyz',
        ]);

        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Buat kata sandi baru');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'sandi-baru-9876',
            'password_confirmation' => 'sandi-baru-9876',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('sandi-baru-9876', $user->password));
        $this->assertNotSame('old-remember-token-xyz', $user->remember_token);

        // Reusing the same token must fail
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'sandi-lain-9999',
            'password_confirmation' => 'sandi-lain-9999',
        ])->assertSessionHasErrors('email');
    }
}
