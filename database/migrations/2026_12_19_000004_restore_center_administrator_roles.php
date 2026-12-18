<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Changing a user's role from the Users page replaced all their roles, so a center administrator
 * switched from "student" to "lecturer" lost the administrator role while still being the center's admin.
 * Give the role back to every administrator of a training center who lacks it.
 */
return new class extends Migration
{
    public function up(): void
    {
        $role = DB::table('roles')->where('name', 'center_administrator')->where('guard_name', 'web')->first();

        if (! $role) {
            return;
        }

        $admins = DB::table('center_user')
            ->join('centers', 'centers.id', '=', 'center_user.center_id')
            ->where('center_user.is_admin', true)
            ->where('centers.is_mother', false)
            ->pluck('center_user.user_id')->unique();

        foreach ($admins as $userId) {
            DB::table('model_has_roles')->insertOrIgnore([
                'role_id' => $role->id, 'model_type' => 'App\\Models\\User', 'model_id' => $userId,
            ]);
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void {}
};