<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->unique()->constrained('activities')->cascadeOnDelete();

            // Tema & tampilan visual
            $table->string('theme', 30)->default('classic'); // classic | modern | formal | custom_bg
            $table->string('primary_color', 20)->default('#123456');
            $table->string('accent_color', 20)->default('#c99d3b');
            $table->string('background_image_path')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('signature_image_path')->nullable();
            $table->boolean('show_logo')->default(true);
            $table->boolean('show_qr')->default(true);

            // Isi teks sertifikat
            $table->string('institution_name')->default('Kemahasiswaan Universitas Tadulako');
            $table->string('title')->default('SERTIFIKAT');
            $table->string('number_prefix', 60)->default('Nomor:');
            $table->string('number_pattern', 120)->default('{seq}/KMHS-UNTAD/{slug}/{year}');
            $table->string('intro_text')->default('Diberikan kepada:');
            $table->string('role_label', 80)->default('PESERTA');
            $table->text('body_text');

            // Bagian tanda tangan & QR
            $table->string('sign_city', 80)->default('Palu');
            $table->string('signer_title')->default('Wakil Rektor Bidang Kemahasiswaan');
            $table->string('signer_name')->default('Kemahasiswaan Universitas Tadulako');
            $table->string('signer_nip', 80)->nullable();
            $table->string('qr_title', 80)->default('Verifikasi Keaslian');
            $table->string('qr_note', 180)->default('Scan QR Code untuk memeriksa validitas sertifikat.');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_templates');
    }
};
