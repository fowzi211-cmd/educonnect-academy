<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('centers', function (Blueprint $table) {
            // The share of a course's net revenue the center gives the lecturer of that course (null = settled outside the platform).
            $table->decimal('lecturer_share_percent', 5, 2)->nullable();
        });

        Schema::create('center_lecturer_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('center_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3);
            $table->date('paid_on');
            $table->string('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('center_lecturer_payments');
        Schema::table('centers', function (Blueprint $table) {
            $table->dropColumn('lecturer_share_percent');
        });
    }
};