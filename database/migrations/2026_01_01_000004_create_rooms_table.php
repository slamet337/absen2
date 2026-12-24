<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->nullable()->constrained('activities')->nullOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 100);
            $table->string('gugus', 50)->nullable()->index();
            $table->enum('type', ['online', 'offline'])->default('online');
            $table->string('meeting_link', 255)->nullable();
            $table->date('schedule_date')->nullable();
            $table->time('attendance_start_time')->nullable();
            $table->time('attendance_end_time')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
