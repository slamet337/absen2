<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_qr_tokens', function (Blueprint $table) {
            $table->string('scope', 10)->default('room')->after('activity_id')->index();
            $table->dropForeign(['room_id']);
        });

        Schema::table('attendance_qr_tokens', function (Blueprint $table) {
            $table->unsignedBigInteger('room_id')->nullable()->change();
        });

        Schema::table('attendance_qr_tokens', function (Blueprint $table) {
            $table->foreign('room_id')->references('id')->on('rooms')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('attendance_qr_tokens', function (Blueprint $table) {
            $table->dropForeign(['room_id']);
            $table->dropIndex(['scope']);
            $table->dropColumn('scope');
        });

        Schema::table('attendance_qr_tokens', function (Blueprint $table) {
            $table->unsignedBigInteger('room_id')->nullable(false)->change();
        });

        Schema::table('attendance_qr_tokens', function (Blueprint $table) {
            $table->foreign('room_id')->references('id')->on('rooms')->cascadeOnDelete();
        });
    }
};
