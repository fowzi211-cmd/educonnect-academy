<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Which training center the signed-in person is limited to, if any.
 *
 *  - a center administrator is limited to the center they run;
 *  - platform staff (the mother center) see everything, unless a super admin has
 *    chosen to work inside one center ("enter as center admin");
 *  - everyone else (students, lecturers, visitors) is not limited here — their
 *    access follows their own enrolments and courses.
 *
 * Models that belong to a center read this through App\Models\Scopes\CenterScope.
 */
class CenterContext
{
    public const SESSION_KEY = 'acting_center_id';

    /** @var array<string, int|null> */
    private static array $memo = [];

    public static function restrictedId(): ?int
    {
        $user = Auth::user();

        if (! $user) {
            return null;
        }

        $acting = session(self::SESSION_KEY);
        $key = $user->getKey().'|'.$acting;

        if (! array_key_exists($key, self::$memo)) {
            self::$memo[$key] = self::resolve($user, $acting ? (int) $acting : null);
        }

        return self::$memo[$key];
    }

    private static function resolve(User $user, ?int $acting): ?int
    {
        if ($user->hasRole('center_administrator') && ! $user->hasAnyRole(['super_administrator', 'administrator'])) {
            $ids = DB::table('center_user')->where('user_id', $user->getKey())->where('is_admin', true)->pluck('center_id')->all();

            if ($ids === []) {
                return 0; // a center admin of no center sees nothing
            }

            return in_array($acting, $ids, true) ? $acting : $ids[0];
        }

        // Platform staff: only a super admin may work inside a center.
        if ($acting && $user->hasRole('super_administrator')) {
            return $acting;
        }

        return null;
    }

    /** True while the person is working inside one center (as its admin, or entered by the platform). */
    public static function isRestricted(): bool
    {
        return self::restrictedId() !== null;
    }

    /** The mother's super admin is working inside a center and may leave it. */
    public static function isActingAsCenter(): bool
    {
        $user = Auth::user();

        return $user && session(self::SESSION_KEY) && $user->hasRole('super_administrator');
    }

    public static function flush(): void
    {
        self::$memo = [];
    }
}
