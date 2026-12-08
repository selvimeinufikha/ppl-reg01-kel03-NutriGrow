<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * PBI-041: Hubungkan tabel notifikasis dengan data anak dan artikel edukasi gizi terkait.
     */
    public function up(): void
    {
        if (!Schema::hasTable('notifikasis')) {
            return;
        }

        Schema::table('notifikasis', function (Blueprint $table) {
            if (!Schema::hasColumn('notifikasis', 'anak_id')) {
                $table->foreignId('anak_id')
                    ->nullable()
                    ->after('pemeriksaan_kehamilan_id')
                    ->constrained('anaks')
                    ->cascadeOnDelete();
            }

            if (!Schema::hasColumn('notifikasis', 'edukasi_gizi_id')) {
                $table->foreignId('edukasi_gizi_id')
                    ->nullable()
                    ->after('anak_id')
                    ->constrained('edukasi_gizis')
                    ->cascadeOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('notifikasis')) {
            return;
        }

        Schema::table('notifikasis', function (Blueprint $table) {
            if (Schema::hasColumn('notifikasis', 'edukasi_gizi_id')) {
                $table->dropConstrainedForeignId('edukasi_gizi_id');
            }
            if (Schema::hasColumn('notifikasis', 'anak_id')) {
                $table->dropConstrainedForeignId('anak_id');
            }
        });
    }
};
