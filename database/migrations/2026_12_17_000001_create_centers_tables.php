<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('centers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('join_code', 20)->unique();
            $table->boolean('is_mother')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('center_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('center_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_admin')->default(false);
            $table->boolean('is_lecturer')->default(false);
            $table->string('joined_via', 20)->default('admin');
            $table->timestamps();

            $table->unique(['center_id', 'user_id']);
        });

        // Plain indexed columns (no foreign keys): SQLite cannot add them to an existing table.
        foreach (['courses', 'bank_accounts', 'coupons'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('center_id')->nullable()->index();
            });
        }

        // Everything that exists today belongs to the mother center (id 1).
        $name = DB::table('settings')->where('key', 'branding.platform_name')->value('value') ?: config('app.name');

        DB::table('centers')->insert([
            'id' => 1,
            'name' => $name,
            'slug' => 'main',
            'join_code' => strtoupper(Str::random(8)),
            'is_mother' => true,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (['courses', 'bank_accounts', 'coupons'] as $tableName) {
            DB::table($tableName)->update(['center_id' => 1]);
        }

        $lecturerRoleId = Schema::hasTable('roles') ? DB::table('roles')->where('name', 'lecturer')->value('id') : null;
        $lecturers = $lecturerRoleId
            ? DB::table('model_has_roles')->where('role_id', $lecturerRoleId)->where('model_type', 'App\\Models\\User')->pluck('model_id')->flip()
            : collect();

        foreach (DB::table('users')->pluck('id')->chunk(500) as $ids) {
            DB::table('center_user')->insert($ids->map(fn ($id) => [
                'center_id' => 1,
                'user_id' => $id,
                'is_admin' => false,
                'is_lecturer' => $lecturers->has($id),
                'joined_via' => 'backfill',
                'created_at' => now(),
                'updated_at' => now(),
            ])->all());
        }
    }

    public function down(): void
    {
        foreach (['courses', 'bank_accounts', 'coupons'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropIndex(['center_id']);
                $table->dropColumn('center_id');
            });
        }

        Schema::dropIfExists('center_user');
        Schema::dropIfExists('centers');
    }
};
