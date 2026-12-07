<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * PBI-040: Tabel notifikasi hasil pemeriksaan kehamilan dan jadwal kontrol mendekat.
     */
    public function up(): void
    {
        if (!Schema::hasTable('notifikasis')) {
            Schema::create('notifikasis', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('pemeriksaan_kehamilan_id')
                    ->nullable()
                    ->constrained('pemeriksaan_kehamilans')
                    ->cascadeOnDelete();
                $table->string('jenis', 50)->default('hasil_pemeriksaan'); // 'hasil_pemeriksaan', 'jadwal_kontrol'
                $table->string('judul', 200);
                $table->text('pesan');
                $table->string('tautan')->nullable();
                $table->date('jadwal_kontrol_tanggal')->nullable();
                $table->boolean('is_read')->default(false);
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'is_read']);
                $table->index(['user_id', 'jenis']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifikasis');
    }
};
