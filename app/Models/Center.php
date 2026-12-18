<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Center extends Model
{
    /** The mother center is the platform itself; everything that existed before centers belongs to it. */
    public const MOTHER_ID = 1;

    public const FINANCE_NONE = 'none';

    public const FINANCE_PERCENTAGE = 'percentage';

    public const FINANCE_LICENSE = 'license';

    protected $fillable = [
        'name', 'slug', 'join_code', 'is_mother', 'is_active', 'logo_path', 'description', 'mail_from_name',
        'lecturer_share_percent', 'brand_color', 'finance_model', 'share_percent', 'license_fee', 'license_currency', 'license_expires_at', 'terms_notes', 'last_reminded_at',
    ];

    protected function casts(): array
    {
        return [
            'is_mother' => 'boolean',
            'is_active' => 'boolean',
            'share_percent' => 'decimal:2',
            'lecturer_share_percent' => 'decimal:2',
            'license_fee' => 'decimal:2',
            'license_expires_at' => 'date',
            'last_reminded_at' => 'datetime',
        ];
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(CenterSettlement::class);
    }

    /** The name students see on emails from this center. */
    public function senderName(): string
    {
        return $this->mail_from_name ?: $this->name;
    }

    /** Lecturers the center presents publicly. */
    public function lecturers(): BelongsToMany
    {
        return $this->members()->wherePivot('is_lecturer', true)->orderBy('users.name');
    }

    /** The center's own colour for its page; only a plain #rrggbb ever reaches a stylesheet. */
    public function accent(): string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', (string) $this->brand_color) ? $this->brand_color : '#111827';
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->logo_path) : null;
    }

    /** An active center that a student can join with this code (the mother itself has no code to join). */
    public static function findByCode(string $code): ?self
    {
        $code = strtoupper(trim($code));

        return $code === '' ? null : static::where('join_code', $code)->where('is_active', true)->where('is_mother', false)->first();
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot(['is_admin', 'is_lecturer', 'joined_via', 'bio'])->withTimestamps();
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class)->withoutGlobalScopes();
    }

    /** Look a code up, but stop people from guessing: ten wrong tries an hour per visitor. */
    public static function findByCodeThrottled(string $code, string $field): ?self
    {
        $key = 'center-code:'.request()->ip();

        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($key, 10)) {
            throw \Illuminate\Validation\ValidationException::withMessages([$field => __('Too many attempts. Try again later.')]);
        }

        $center = static::findByCode($code);

        if (! $center) {
            \Illuminate\Support\Facades\RateLimiter::hit($key, 3600);
        }

        return $center;
    }

    public static function mother(): self
    {
        return static::findOrFail(self::MOTHER_ID);
    }

    /** A unique, easy-to-read code (no 0/O or 1/I) students type to join the center. */
    public static function newJoinCode(): string
    {
        do {
            $code = '';
            foreach (range(1, 8) as $ignored) {
                $code .= 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[random_int(0, 31)];
            }
        } while (static::where('join_code', $code)->exists());

        return $code;
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'center';
        $slug = $base;

        for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    /** Centers where the user may offer courses: ones they run or teach in (all of them for the platform's super admin). */
    public static function offeringFor(User $user)
    {
        if ($user->hasRole('super_administrator')) {
            return static::where('is_active', true)->orderBy('name')->get();
        }

        return static::where('is_active', true)
            ->whereIn('id', $user->centers()->wherePivot('is_lecturer', true)->pluck('centers.id')
                ->merge($user->centers()->wherePivot('is_admin', true)->pluck('centers.id')))
            ->orderBy('name')->get();
    }
}
