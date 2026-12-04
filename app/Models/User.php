<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Cashier\Billable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use Billable, HasFactory, HasUlids, Notifiable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'pin',
        'profile_photo_path',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'pin',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
        'stripe_id',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'avatar',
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
            'pin' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_admin' => 'boolean',
            'plan_credits' => 'integer',
            'purchased_credits' => 'integer',
            'trial_credits_granted_at' => 'datetime',
        ];
    }

    /**
     * Total spendable story credits across the plan allowance and purchased credits.
     */
    public function totalCredits(): int
    {
        return max(0, (int) $this->plan_credits + (int) $this->purchased_credits);
    }

    /**
     * Whether the user can afford the given number of credits.
     */
    public function canAffordCredits(int $credits): bool
    {
        return $this->totalCredits() >= $credits;
    }

    /**
     * Whether the user is exempt from credit billing.
     */
    public function isBillingExempt(): bool
    {
        return ! config('billing.enabled') || (config('billing.exempt_admins') && $this->is_admin);
    }

    /**
     * Get all credit ledger entries for the user.
     */
    public function creditTransactions(): HasMany
    {
        return $this->hasMany(CreditTransaction::class);
    }

    /**
     * Check if the user has a PIN set.
     */
    public function hasPin(): bool
    {
        return ! is_null($this->pin);
    }

    /**
     * Get the URL to the user's profile photo.
     */
    protected function avatar(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->profile_photo_path
                ? Storage::disk('public')->url($this->profile_photo_path)
                : null,
        );
    }

    /**
     * Delete the user's profile photo.
     */
    public function deleteProfilePhoto(): void
    {
        if ($this->profile_photo_path) {
            Storage::disk('public')->delete($this->profile_photo_path);
            $this->forceFill(['profile_photo_path' => null])->save();
        }
    }

    /**
     * Get all profiles for the user.
     */
    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }

    /**
     * Get the user's default profile.
     */
    public function defaultProfile(): ?Profile
    {
        return $this->profiles()->where('is_default', true)->first();
    }

    /**
     * Create a default profile for the user.
     */
    public function createDefaultProfile(): Profile
    {
        return $this->profiles()->create([
            'name' => $this->name,
            'age_group' => '18',
            'is_default' => true,
        ]);
    }

    /**
     * Get all reading history records for the user.
     */
    public function readingHistory(): HasMany
    {
        return $this->hasMany(ReadingHistory::class);
    }

    /**
     * Get all login attempts for the user.
     */
    public function loginAttempts(): HasMany
    {
        return $this->hasMany(LoginAttempt::class);
    }
}
