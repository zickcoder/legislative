<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LoginOtpFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->unsignedBigInteger('role_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });

        config([
            'services.brevo.templates.login_otp' => 4,
            'otp.lifetime_minutes' => 3,
            'otp.max_attempts' => 5,
            'otp.login_verification_cookie_minutes' => 3,
        ]);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_password_login_sends_hashed_template_four_otp_before_authentication(): void
    {
        $user = $this->createUser();
        Http::fake(['api.brevo.com/*' => Http::response([], 201)]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'correct-password',
        ])->assertRedirect(route('login.otp.verify'));

        $this->assertGuest();
        $this->assertSame($user->id, session('login_otp_user_id'));
        $this->assertNotEmpty(session('login_otp_hash'));
        $this->assertNotSame(session('login_otp_hash'), session('login_otp'));
        $this->get(route('login.otp.verify'))
            ->assertOk()
            ->assertSee('Check your email')
            ->assertSee('six-digit code');

        Http::assertSent(function ($request) use ($user) {
            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request['templateId'] === 4
                && $request['to'][0]['email'] === $user->email
                && $request['params']['userName'] === $user->name
                && preg_match('/\A[0-9]{6}\z/', $request['params']['otp']) === 1
                && $request['params']['otpExpiresIn'] === '3 minutes';
        });
    }

    public function test_correct_otp_authenticates_and_updates_last_login(): void
    {
        $user = $this->createUser();
        $otp = $this->startLoginOtp($user);

        $this->post(route('login.otp.submit'), ['otp' => $otp])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertNull(session('login_otp_hash'));
    }

    public function test_wrong_password_does_not_send_otp_or_authenticate(): void
    {
        $user = $this->createUser();
        Http::fake();

        $this->from(route('login'))->post(route('login'), [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ])->assertRedirect(route('login'));

        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_incorrect_otp_counts_attempts_and_locks_after_the_configured_limit(): void
    {
        $user = $this->createUser();
        $otp = $this->startLoginOtp($user);
        $wrongOtp = $otp === '000000' ? '000001' : '000000';

        for ($attempt = 1; $attempt < 5; $attempt++) {
            $this->from(route('login.otp.verify'))
                ->post(route('login.otp.submit'), ['otp' => $wrongOtp])
                ->assertRedirect(route('login.otp.verify'))
                ->assertSessionHas('login_otp_attempts', $attempt);
        }

        $this->post(route('login.otp.submit'), ['otp' => $wrongOtp])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Invalid OTP. Maximum attempts exceeded. Please log in again.')
            ->assertSessionMissing('login_otp_hash');

        $this->assertGuest();
    }

    public function test_expired_otp_cannot_authenticate(): void
    {
        $user = $this->createUser();
        $otp = $this->startLoginOtp($user);
        $this->travel(4)->minutes();

        $this->post(route('login.otp.submit'), ['otp' => $otp])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Your login verification code has expired. Please log in again.');

        $this->assertGuest();
    }

    private function createUser(): User
    {
        return User::create([
            'name' => 'Legislative Staff',
            'email' => 'staff@example.test',
            'password' => Hash::make('correct-password'),
            'is_active' => true,
        ]);
    }

    private function startLoginOtp(User $user): string
    {
        Http::fake(['api.brevo.com/*' => Http::response([], 201)]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'correct-password',
        ])->assertRedirect(route('login.otp.verify'));

        $otp = null;
        Http::assertSent(function ($request) use (&$otp) {
            if ($request['templateId'] !== 4) {
                return false;
            }

            $otp = $request['params']['otp'];

            return true;
        });

        return $otp;
    }
}
