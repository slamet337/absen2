<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->boolean('is_verified')->default(false)->after('scheduled_date')->index();
            $table->enum('verification_status', ['matched', 'mismatch', 'not_found'])
                ->default('not_found')
                ->after('is_verified');
            $table->string('verification_notes')->nullable()->after('verification_status');
            $table->timestamp('verified_at')->nullable()->after('verification_notes');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['is_verified', 'verification_status', 'verification_notes', 'verified_at']);
        });
    }
};
