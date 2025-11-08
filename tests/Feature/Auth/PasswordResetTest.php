<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Mail\OtpVerificationMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use ($user) {
            return $mail->hasTo($user->email) && $mail->purpose === 'reset';
        });
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect(route('password.otp.notice'));

        $otpCode = null;

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use ($user, &$otpCode) {
            if (! $mail->hasTo($user->email) || $mail->purpose !== 'reset') {
                return false;
            }

            $otpCode = $mail->code;

            return true;
        });

        $verifyResponse = $this->post('/forgot-password/otp', [
            'email' => $user->email,
            'code' => $otpCode,
        ]);

        $verifyResponse->assertRedirect();

        $resetUrl = $verifyResponse->headers->get('Location');
        $this->assertNotNull($resetUrl);

        $this->get($resetUrl)->assertStatus(200);
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect(route('password.otp.notice'));

        $otpCode = null;

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use ($user, &$otpCode) {
            if (! $mail->hasTo($user->email) || $mail->purpose !== 'reset') {
                return false;
            }

            $otpCode = $mail->code;

            return true;
        });

        $verifyResponse = $this->post('/forgot-password/otp', [
            'email' => $user->email,
            'code' => $otpCode,
        ]);

        $verifyResponse->assertRedirect();
        $resetUrl = $verifyResponse->headers->get('Location');
        $this->assertNotNull($resetUrl);

        $token = Str::after($resetUrl, '/reset-password/');
        $token = Str::of($token)->before('?')->toString();

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));
    }
}
