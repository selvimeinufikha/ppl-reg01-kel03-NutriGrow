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
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'nik')) {
                $table->string('nik', 20)->nullable()->unique()->after('phone');
            }
            if (!Schema::hasColumn('users', 'no_kia')) {
                $table->string('no_kia', 30)->nullable()->after('nik');
            }
            if (!Schema::hasColumn('users', 'tanggal_lahir')) {
                $table->date('tanggal_lahir')->nullable()->after('no_kia');
            }
            if (!Schema::hasColumn('users', 'golongan_darah')) {
                $table->string('golongan_darah', 5)->nullable()->after('tanggal_lahir');
            }
            if (!Schema::hasColumn('users', 'alamat')) {
                $table->text('alamat')->nullable()->after('golongan_darah');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['nik', 'no_kia', 'tanggal_lahir', 'golongan_darah', 'alamat']);
        });
    }
};

