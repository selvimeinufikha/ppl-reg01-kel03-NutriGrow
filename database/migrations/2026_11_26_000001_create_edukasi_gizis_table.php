<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('edukasi_gizis', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('full_title')->nullable();
            $table->string('phase', 30)->default('anak'); // pra-hamil, hamil, anak
            $table->string('author')->default('Tenaga Kesehatan');
            $table->string('read_time', 50)->default('5 mnt baca');
            $table->string('status', 20)->default('terbit'); // terbit, draft
            $table->text('summary');
            $table->string('image')->nullable();
            $table->unsignedInteger('views')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('edukasi_gizis');
    }
};
