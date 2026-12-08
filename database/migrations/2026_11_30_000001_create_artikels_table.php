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
        if (!Schema::hasTable('artikels')) {
            Schema::create('artikels', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('full_title')->nullable();
                $table->text('summary')->nullable();
                $table->longText('content')->nullable();
                $table->string('image')->nullable();
                $table->string('phase')->default('anak'); // pra-hamil, hamil, anak
                $table->string('category')->nullable(); // Gizi Seimbang, Zat Gizi Penting, Gizi Ibu & Kehamilan, Gizi Anak & Stunting
                $table->string('author')->nullable();
                $table->string('read_time')->default('5 mnt baca');
                $table->string('status')->default('draft'); // terbit, draft
                $table->unsignedInteger('views')->default(0);
                $table->string('publish_date')->nullable();
                $table->string('publish_time')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('artikels');
    }
};
