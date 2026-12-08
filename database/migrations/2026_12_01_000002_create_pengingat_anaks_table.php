<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('riwayat_tumbuh_kembang')) {
            Schema::table('riwayat_tumbuh_kembang', function (Blueprint $table) {
                if (!Schema::hasColumn('riwayat_tumbuh_kembang', 'tgl_kontrol_berikutnya')) {
                    $table->date('tgl_kontrol_berikutnya')->nullable()->after('catatan_klinis');
                }
                if (!Schema::hasColumn('riwayat_tumbuh_kembang', 'waktu_kontrol_berikutnya')) {
                    $table->string('waktu_kontrol_berikutnya', 5)->nullable()->after('tgl_kontrol_berikutnya');
                }
                if (!Schema::hasColumn('riwayat_tumbuh_kembang', 'jenis_layanan_berikutnya')) {
                    $table->string('jenis_layanan_berikutnya')->nullable()->after('waktu_kontrol_berikutnya');
                }
                if (!Schema::hasColumn('riwayat_tumbuh_kembang', 'rencana_imunisasi')) {
                    $table->string('rencana_imunisasi')->nullable()->after('jenis_layanan_berikutnya');
                }
            });
        }

        if (!Schema::hasTable('pengingat_anaks')) {
            Schema::create('pengingat_anaks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('anak_id')->constrained('anaks')->cascadeOnDelete();
                $table->foreignId('riwayat_tumbuh_kembang_id')
                    ->nullable()
                    ->constrained('riwayat_tumbuh_kembang')
                    ->cascadeOnDelete();
                $table->string('jenis_layanan')->default('Penimbangan & Imunisasi');
                $table->string('rencana_imunisasi')->nullable();
                $table->date('tgl_kontrol');
                $table->string('waktu_kontrol', 5)->default('08:00');
                $table->dateTime('scheduled_notify_at');
                $table->unsignedSmallInteger('hari_sebelum')->default(2);
                $table->string('faskes_tujuan')->nullable();
                $table->string('nama_pemeriksa')->nullable();
                $table->string('judul');
                $table->text('pesan');
                $table->enum('status_pengiriman', ['terjadwal', 'terkirim', 'dibaca', 'selesai'])->default('terjadwal');
                $table->dateTime('terkirim_at')->nullable();
                $table->unsignedInteger('delay_detik')->nullable();
                $table->dateTime('dibaca_at')->nullable();
                $table->timestamps();

                $table->unique('riwayat_tumbuh_kembang_id');
                $table->index(['user_id', 'status_pengiriman', 'scheduled_notify_at'], 'idx_pengingat_anak_due');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengingat_anaks');

        if (Schema::hasTable('riwayat_tumbuh_kembang')) {
            Schema::table('riwayat_tumbuh_kembang', function (Blueprint $table) {
                foreach (['rencana_imunisasi', 'jenis_layanan_berikutnya', 'waktu_kontrol_berikutnya', 'tgl_kontrol_berikutnya'] as $col) {
                    if (Schema::hasColumn('riwayat_tumbuh_kembang', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
