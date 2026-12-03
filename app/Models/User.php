<?php

namespace App\Models;

use App\Enums\KraStatus;
use App\Enums\RiskCategory;
use App\Enums\Role;
use App\Enums\SubscriptionStatus;
use App\Notifications\QueuedResetPassword;
use App\Notifications\QueuedVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class User extends Authenticatable implements FilamentUser, HasName, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsActivity, Notifiable;

    /**
     * Mass-assignable by self-service flows. Privileged fields (role, kra_status,
     * is_active, 2FA) are deliberately NOT here — set them explicitly.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'mobile',
        'pan',
        'dob',
        'address',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
        'pan',
        'pan_hash',
        'dob',
        'address',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'kra_status' => KraStatus::class,
            'risk_category' => RiskCategory::class,
            'email_verified_at' => 'datetime',
            'email_first_verified_at' => 'datetime',
            'mobile_verified_at' => 'datetime',
            'kra_checked_at' => 'datetime',
            'profile_completed_at' => 'datetime',
            'onboarded_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
            // PII encrypted at rest (APP_KEY). Never log, never expose unmasked.
            'pan' => 'encrypted',
            'dob' => 'encrypted',
            'address' => 'encrypted',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
        ];
    }

    protected static function booted(): void
    {
        // Keep a keyed hash of the PAN so duplicates can be detected without decrypting.
        static::saving(function (User $user) {
            if ($user->isDirty('pan')) {
                $user->pan_hash = $user->pan ? static::hashPan($user->pan) : null;
            }

            if ($user->email_verified_at && ! $user->email_first_verified_at) {
                $user->email_first_verified_at = $user->email_verified_at;
            }
        });
    }

    /**
     * Client sign-ups whose email was never verified. Such an account has no onboarding, payments or
     * subscriptions (all behind the `verified` middleware), so it does not hold its email address:
     * registering again replaces it, and ra:prune-unverified-users deletes it after a few days.
     */
    public function scopeAbandonedSignups(Builder $query): Builder
    {
        return $query->clients()
            ->whereNull('email_verified_at')
            ->whereNull('email_first_verified_at')
            ->whereDoesntHave('payments')
            ->whereDoesntHave('subscriptions');
    }

    /** Deletes an abandoned sign-up and signs it out everywhere. */
    public function deleteAbandonedSignup(): void
    {
        DB::transaction(function () {
            DB::table('sessions')->where('user_id', $this->id)->delete();
            $this->delete();
        });
    }

    public static function normalizePan(string $pan): string
    {
        return strtoupper(preg_replace('/\s+/', '', $pan));
    }

    public static function hashPan(string $pan): string
    {
        return hash_hmac('sha256', static::normalizePan($pan), (string) config('app.key'));
    }

    /* ------------------------------------------------------------------ */
    /* Roles & panel access                                               */
    /* ------------------------------------------------------------------ */

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isClient(): bool
    {
        return $this->role === Role::Client;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin() && $this->is_active;
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }

    public function scopeClients(Builder $query): Builder
    {
        return $query->where('role', Role::Client);
    }

    public function scopeAdmins(Builder $query): Builder
    {
        return $query->where('role', Role::Admin);
    }

    /* ------------------------------------------------------------------ */
    /* Presentation helpers                                               */
    /* ------------------------------------------------------------------ */

    /** PAN masked for display, e.g. ABCDE****F. */
    protected function maskedPan(): Attribute
    {
        return Attribute::get(function () {
            $pan = $this->pan;
            if (! $pan || strlen($pan) !== 10) {
                return $pan ? str_repeat('*', strlen($pan)) : null;
            }

            return substr($pan, 0, 5).'****'.substr($pan, -1);
        });
    }

    public function hasTwoFactorEnabled(): bool
    {
        return ! empty($this->two_factor_secret) && $this->two_factor_confirmed_at !== null;
    }

    /* ------------------------------------------------------------------ */
    /* Onboarding state                                                   */
    /* ------------------------------------------------------------------ */

    public function hasCompletedProfile(): bool
    {
        return $this->profile_completed_at !== null;
    }

    public function hasSubmittedKyc(): bool
    {
        return ! empty($this->pan);
    }

    public function isKycVerified(): bool
    {
        return $this->kra_status === KraStatus::Verified;
    }

    public function hasRiskProfile(): bool
    {
        return $this->risk_category !== null;
    }

    public function isOnboarded(): bool
    {
        return $this->onboarded_at !== null;
    }

    /* ------------------------------------------------------------------ */
    /* Relationships                                                      */
    /* ------------------------------------------------------------------ */

    public function riskProfiles(): HasMany
    {
        return $this->hasMany(RiskProfile::class);
    }

    public function latestRiskProfile(): HasOne
    {
        return $this->hasOne(RiskProfile::class)->latestOfMany();
    }

    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscriptions(): HasMany
    {
        return $this->subscriptions()
            ->where('status', SubscriptionStatus::Active)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now());
    }

    public function loginLogs(): HasMany
    {
        return $this->hasMany(LoginLog::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    /* ------------------------------------------------------------------ */
    /* Auth emails: queued so SMTP never runs inside the request          */
    /* ------------------------------------------------------------------ */

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new QueuedVerifyEmail);
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new QueuedResetPassword($token));
    }

    /* ------------------------------------------------------------------ */
    /* Subscription gating                                                */
    /* ------------------------------------------------------------------ */

    public function hasActiveSubscription(): bool
    {
        return $this->activeSubscriptions()->exists();
    }

    /** Can this user see a given recommendation (by plan, or by segment when plan_id is null)? */
    public function canViewRecommendation(Recommendation $recommendation): bool
    {
        return $this->activeSubscriptions()
            ->when(
                $recommendation->plan_id,
                fn (Builder $q) => $q->where('plan_id', $recommendation->plan_id),
                fn (Builder $q) => $q->whereHas('plan', fn (Builder $p) => $p->where('segment', $recommendation->segment)),
            )
            ->exists();
    }

    /* ------------------------------------------------------------------ */
    /* Audit log — never record PII or secrets                            */
    /* ------------------------------------------------------------------ */

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'mobile', 'role', 'kra_status', 'kra_remarks', 'risk_category', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('users');
    }
}
