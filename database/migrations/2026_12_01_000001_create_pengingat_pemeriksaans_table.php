<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('pengingat_pemeriksaans')) {
            Schema::create('pengingat_pemeriksaans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->foreignId('pemeriksaan_kehamilan_id')->constrained('pemeriksaan_kehamilans')->onDelete('cascade');
                $table->foreignId('kehamilan_id')->nullable()->constrained('kehamilans')->onDelete('set null');
                $table->date('tgl_kontrol');
                $table->date('tgl_mulai_pengingat');
                $table->unsignedSmallInteger('hari_sebelum')->default(3);
                $table->string('faskes_tujuan')->nullable();
                $table->string('nama_pemeriksa')->nullable();
                $table->string('judul');
                $table->text('pesan');
                $table->string('status_pengiriman', 20)->default('terjadwal'); // terjadwal, terkirim, dibaca, selesai
                $table->timestamp('terkirim_at')->nullable();
                $table->timestamp('dibaca_at')->nullable();
                $table->timestamps();

                $table->unique('pemeriksaan_kehamilan_id', 'pengingat_pemeriksaan_unique');
                $table->index(['user_id', 'status_pengiriman', 'tgl_kontrol'], 'pengingat_user_status_idx');
            });
        }

        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengingat_pemeriksaans');
        Schema::dropIfExists('notifications');
    }
};
