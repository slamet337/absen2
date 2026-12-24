<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->unsignedTinyInteger('max_sessions')->default(4)->after('end_date');
        });

        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->cascadeOnDelete();
            $table->unsignedTinyInteger('session_number'); // 1..4
            $table->string('name', 100);
            $table->date('session_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->boolean('is_open')->default(true);
            $table->timestamps();

            $table->unique(['activity_id', 'session_number'], 'attendance_sessions_activity_number_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_sessions');

        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn('max_sessions');
        });
    }
};
