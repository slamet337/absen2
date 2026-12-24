<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->foreignId('attendance_session_id')
                ->nullable()
                ->after('room_id')
                ->constrained('attendance_sessions')
                ->nullOnDelete();
            $table->unsignedTinyInteger('session_number')->default(1)->after('attendance_session_id');
        });

        // Tambah index tunggal untuk student_id sebelum drop composite unique lama (MySQL butuh index untuk FK)
        Schema::table('attendances', function (Blueprint $table) {
            $table->index('student_id', 'attendances_student_id_index');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique('attendances_student_activity_date_unique');
            $table->unique(
                ['student_id', 'activity_id', 'attendance_date', 'session_number'],
                'attendances_student_activity_date_session_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique('attendances_student_activity_date_session_unique');
            $table->unique(['student_id', 'activity_id', 'attendance_date'], 'attendances_student_activity_date_unique');
            $table->dropIndex('attendances_student_id_index');
            $table->dropConstrainedForeignId('attendance_session_id');
            $table->dropColumn('session_number');
        });
    }
};
