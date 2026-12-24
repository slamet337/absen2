<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->enum('shift_group', ['A', 'B'])->nullable()->after('gugus')->index();
        });

        Schema::create('attendance_qr_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('attendance_session_id')->nullable()->constrained('attendance_sessions')->nullOnDelete();
            $table->unsignedTinyInteger('session_number')->default(1);
            $table->string('mode', 10)->default('offline'); // 'offline' atau 'online'
            $table->string('token', 64)->unique();
            $table->unsignedSmallInteger('duration_minutes')->default(10);
            $table->boolean('require_gps')->default(false);
            $table->timestamp('expires_at')->index();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_qr_tokens');

        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn('shift_group');
        });
    }
};
