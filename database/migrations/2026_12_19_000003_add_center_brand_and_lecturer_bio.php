<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('centers', function (Blueprint $table) {
            $table->string('brand_color', 7)->nullable();
        });

        Schema::table('center_user', function (Blueprint $table) {
            // What a center says about its own lecturer on its public page.
            $table->text('bio')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('center_user', fn (Blueprint $table) => $table->dropColumn('bio'));
        Schema::table('centers', fn (Blueprint $table) => $table->dropColumn('brand_color'));
    }
};