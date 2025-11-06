<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'otp_code',
        'otp_expires_at',
        'is_verified',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'otp_code',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'otp_expires_at' => 'datetime',
            'is_verified' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isCashier(): bool
    {
        return $this->role === 'cashier';
    }

    public function requiresOtpVerification(): bool
    {
        return ! $this->isAdmin();
    }

    public function hasVerifiedAccount(): bool
    {
        return ! $this->requiresOtpVerification() || (bool) $this->is_verified;
    }

    public function generateOtp(?int $ttlMinutes = null, string $purpose = 'verification'): string
    {
        if ($purpose === 'verification' && ! $this->requiresOtpVerification()) {
            $this->markAsVerified();

            return '';
        }

        $ttl = $ttlMinutes ?? (int) config('auth.otp.ttl', 15);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $attributes = [
            'otp_code' => Hash::make($code),
            'otp_expires_at' => now()->addMinutes($ttl),
        ];

        if ($purpose === 'verification') {
            $attributes['is_verified'] = false;
        }

        if ($this->otpPurposeColumnEnabled()) {
            $attributes['otp_purpose'] = $purpose;
        }

        $this->forceFill($attributes)->save();

        return $code;
    }

    public function otpIsValid(string $code, ?string $purpose = null): bool
    {
        if (! $this->otp_code || $this->otpExpired()) {
            return false;
        }

        if ($purpose !== null && $this->otpPurposeColumnEnabled() && $this->otp_purpose !== $purpose) {
            return false;
        }

        return Hash::check($code, $this->otp_code);
    }

    public function otpExpired(): bool
    {
        return $this->otp_expires_at !== null && now()->greaterThan($this->otp_expires_at);
    }

    public function markAsVerified(): void
    {
        $this->forceFill([
            'is_verified' => true,
            'email_verified_at' => $this->email_verified_at ?? now(),
        ])->save();

        $this->clearOtp();
    }

    public function clearOtp(): void
    {
        $attributes = [
            'otp_code' => null,
            'otp_expires_at' => null,
        ];

        if ($this->otpPurposeColumnEnabled()) {
            $attributes['otp_purpose'] = null;
        }

        $this->forceFill($attributes)->save();
    }

    public function currentOtpPurpose(): ?string
    {
        return $this->otpPurposeColumnEnabled() ? $this->otp_purpose : null;
    }

    public function otpPurposeMatches(string $purpose): bool
    {
        return $this->otpPurposeColumnEnabled()
            ? $this->otp_purpose === $purpose
            : true;
    }

    protected function otpPurposeColumnEnabled(): bool
    {
        static $hasColumn;

        if ($hasColumn === null) {
            $hasColumn = Schema::hasColumn($this->getTable(), 'otp_purpose');
        }

        return $hasColumn;
    }
}
