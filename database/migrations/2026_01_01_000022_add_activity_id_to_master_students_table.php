<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_students', function (Blueprint $table) {
            $table->foreignId('activity_id')
                ->nullable()
                ->after('id')
                ->constrained('activities')
                ->cascadeOnDelete();
            $table->dropUnique(['nim']);
            $table->unique(['activity_id', 'nim']);
        });

        // Kaitkan data master lama ke kegiatan aktif (atau kegiatan terbaru)
        $defaultActivityId = DB::table('activities')->where('is_active', true)->orderByDesc('id')->value('id')
            ?? DB::table('activities')->orderByDesc('id')->value('id');

        if ($defaultActivityId) {
            DB::table('master_students')
                ->whereNull('activity_id')
                ->update(['activity_id' => $defaultActivityId]);
        }
    }

    public function down(): void
    {
        Schema::table('master_students', function (Blueprint $table) {
            $table->dropUnique(['activity_id', 'nim']);
            $table->dropForeign(['activity_id']);
            $table->dropColumn('activity_id');
            $table->unique('nim');
        });
    }
};
