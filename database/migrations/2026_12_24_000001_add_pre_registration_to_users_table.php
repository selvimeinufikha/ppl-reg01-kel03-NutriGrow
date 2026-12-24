<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();

            if (!Schema::hasColumn('users', 'is_registered')) {
                $table->boolean('is_registered')->default(true)->after('status');
            }
            if (!Schema::hasColumn('users', 'registered_at')) {
                $table->timestamp('registered_at')->nullable()->after('is_registered');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'registered_at')) {
                $table->dropColumn('registered_at');
            }
            if (Schema::hasColumn('users', 'is_registered')) {
                $table->dropColumn('is_registered');
            }
        });
    }
};
