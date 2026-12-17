<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('centers', function (Blueprint $table) {
            $table->string('logo_path')->nullable();
            $table->text('description')->nullable();
            $table->string('mail_from_name')->nullable();
            // none | percentage | license : what the center has agreed to give the mother (none = nothing owed)
            $table->string('finance_model')->default('none');
            $table->decimal('share_percent', 5, 2)->nullable();
            $table->decimal('license_fee', 10, 2)->nullable();
            $table->string('license_currency', 3)->nullable();
            $table->date('license_expires_at')->nullable();
            $table->text('terms_notes')->nullable();
            $table->timestamp('last_reminded_at')->nullable();
        });

        Schema::create('center_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('center_id')->constrained()->cascadeOnDelete();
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
        Schema::dropIfExists('center_settlements');
        Schema::table('centers', function (Blueprint $table) {
            $table->dropColumn(['logo_path', 'description', 'mail_from_name', 'finance_model', 'share_percent', 'license_fee', 'license_currency', 'license_expires_at', 'terms_notes', 'last_reminded_at']);
        });
    }
};