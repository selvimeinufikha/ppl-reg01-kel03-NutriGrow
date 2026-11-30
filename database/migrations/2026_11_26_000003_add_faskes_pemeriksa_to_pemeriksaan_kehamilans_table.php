<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pemeriksaan_kehamilans', function (Blueprint $table) {
            if (!Schema::hasColumn('pemeriksaan_kehamilans', 'faskes_pemeriksa')) {
                $table->string('faskes_pemeriksa', 255)->nullable()->after('nakes_id');
            }
        });

        Schema::table('riwayat_tumbuh_kembang', function (Blueprint $table) {
            if (!Schema::hasColumn('riwayat_tumbuh_kembang', 'nakes_id')) {
                $table->foreignId('nakes_id')->nullable()->after('anak_id')->constrained('users')->nullOnDelete();
            }
        });

        // Backfill faskes_pemeriksa dari akun nakes pemeriksa jika sudah ada
        $records = DB::table('pemeriksaan_kehamilans')
            ->whereNull('faskes_pemeriksa')
            ->whereNotNull('nakes_id')
            ->get(['id', 'nakes_id']);

        foreach ($records as $record) {
            $faskesName = DB::table('users')->where('id', $record->nakes_id)->value('faskes_name');
            if ($faskesName) {
                DB::table('pemeriksaan_kehamilans')
                    ->where('id', $record->id)
                    ->update(['faskes_pemeriksa' => $faskesName]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pemeriksaan_kehamilans', function (Blueprint $table) {
            if (Schema::hasColumn('pemeriksaan_kehamilans', 'faskes_pemeriksa')) {
                $table->dropColumn('faskes_pemeriksa');
            }
        });

        Schema::table('riwayat_tumbuh_kembang', function (Blueprint $table) {
            if (Schema::hasColumn('riwayat_tumbuh_kembang', 'nakes_id')) {
                $table->dropConstrainedForeignId('nakes_id');
            }
        });
    }
};
