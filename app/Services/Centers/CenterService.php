<?php

namespace App\Services\Centers;

use App\Models\AuditLog;
use App\Models\Center;
use App\Models\User;
use App\Notifications\AccountOpened;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CenterService
{
    /** Set when a center was opened with a temporary password: shown once to the platform administrator, never stored. */
    public const TEMP_PASSWORD_DAYS = 7;

    public ?string $issuedPassword = null;

    /** Open a center together with the person who runs it (a new account, or an existing one). */
    public function createCenter(string $name, string $adminName, string $adminEmail, bool $temporaryPassword = false): Center
    {
        $existing = User::where('email', $adminEmail)->first();

        if ($existing && $existing->hasAnyRole(['administrator', 'super_administrator', 'center_administrator'])) {
            throw ValidationException::withMessages([
                'adminEmail' => __('This account already has an administrative role. Use another email.'),
            ]);
        }

        return DB::transaction(function () use ($name, $adminName, $adminEmail, $existing, $temporaryPassword) {
            $center = Center::create([
                'name' => $name,
                'slug' => Center::uniqueSlug($name),
                'join_code' => Center::newJoinCode(),
                'is_mother' => false,
                'is_active' => true,
            ]);

            [$admin, $created] = $this->account($adminName, $adminEmail, $existing);

            $center->members()->syncWithoutDetaching([$admin->id => ['is_admin' => true, 'is_lecturer' => false, 'joined_via' => 'admin']]);
            $admin->assignRole('center_administrator');

            if ($temporaryPassword && $created) {
                // Handed over by the platform administrator instead of being emailed.
                $this->issueTemporaryPassword($admin);
            } else {
                $this->welcome($admin, $created, $center);
            }

            AuditLog::record('center.created', subject: $center, new: ['name' => $name, 'admin' => $adminEmail]);

            return $center;
        });
    }

    /** Add a person to a center, creating their account if they have none. */
    public function addMember(Center $center, string $name, string $email, bool $lecturer = false): User
    {
        $existing = User::where('email', $email)->first();

        if ($existing && $existing->hasAnyRole(['administrator', 'super_administrator'])) {
            throw ValidationException::withMessages(['email' => __('This account cannot be added.')]);
        }

        return DB::transaction(function () use ($center, $name, $email, $lecturer, $existing) {
            [$user, $created] = $this->account($name, $email, $existing);

            $current = $center->members()->where('users.id', $user->id)->first();

            if (! $current) {
                $center->members()->attach($user->id, ['is_admin' => false, 'is_lecturer' => $lecturer, 'joined_via' => 'admin']);
            } elseif ($lecturer && ! $current->pivot->is_lecturer) {
                $center->members()->updateExistingPivot($user->id, ['is_lecturer' => true]);
            }

            if ($lecturer) {
                $user->assignRole('lecturer');
            }

            $this->welcome($user, $created, $center);
            AuditLog::record('center.member_added', subject: $center, new: ['user_id' => $user->id, 'lecturer' => $lecturer]);

            return $user;
        });
    }

    /** A signed-in person joins a center with its code. Returns null when the code is wrong or the center is closed. */
    public function joinByCode(User $user, string $code): ?Center
    {
        $center = Center::findByCode($code);

        if ($center) {
            if (! $center->members()->where('users.id', $user->id)->exists()) {
                $center->members()->attach($user->id, ['joined_via' => 'code']);
            }
        }

        return $center;
    }

    /**
     * Give someone a one-time password to be handed over in person. They must choose their own at first sign-in.
     * Platform administrators are never touched here.
     */
    public function issueTemporaryPassword(User $user): string
    {
        if ($user->hasAnyRole(['administrator', 'super_administrator'])) {
            throw ValidationException::withMessages(['adminEmail' => __('This account cannot be given a temporary password.')]);
        }

        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $groups = [];
        foreach (range(1, 3) as $ignored) {
            $group = '';
            foreach (range(1, 4) as $ignoredToo) {
                $group .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $groups[] = $group;
        }
        $password = implode('-', $groups);

        $user->forceFill([
            'password' => Hash::make($password),
            'must_change_password' => true,
            'temp_password_expires_at' => now()->addDays(self::TEMP_PASSWORD_DAYS),
            'remember_token' => Str::random(60),
        ])->save();

        AuditLog::record('user.temporary_password_issued', subject: $user);

        return $this->issuedPassword = $password;
    }

    public function setLecturer(Center $center, User $user, bool $lecturer): void
    {
        $center->members()->updateExistingPivot($user->id, ['is_lecturer' => $lecturer]);

        if ($lecturer) {
            $user->assignRole('lecturer');
        } elseif (! $user->centers()->wherePivot('is_lecturer', true)->exists() && $user->lecturerProfile?->status !== \App\Models\LecturerProfile::STATUS_APPROVED) {
            // Keep the role of someone approved as a platform lecturer; only the center's own grant is withdrawn.
            $user->removeRole('lecturer');
        }
    }

    /** @return array{0: User, 1: bool} the account, and whether it was just created */
    private function account(string $name, string $email, ?User $existing): array
    {
        if ($existing) {
            return [$existing, false];
        }

        $user = User::create(['name' => $name, 'email' => $email, 'password' => Hash::make(Str::password(32))]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->profile()->create(['preferred_language' => app()->getLocale() === 'ar' ? 'ar' : 'en']);
        $user->assignRole('student');

        return [$user, true];
    }

    private function welcome(User $user, bool $created, Center $center): void
    {
        if ($created) {
            $user->notify(new AccountOpened(Password::createToken($user), $center->senderName()));
        }
    }
}