<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('title')->unique();
            $table->enum('type', ['anime', 'manga', 'drama', 'light_novel']);
            $table->string('genre');
            $table->integer('year');
            $table->decimal('rating', 3, 1);

            $table->unsignedInteger('episodes')->nullable();
            $table->string('studio')->nullable();
            $table->unsignedInteger('chapters')->nullable();
            $table->unsignedInteger('volumes')->nullable();
            $table->string('author')->nullable();
            $table->string('network')->nullable();
            $table->string('country')->nullable();
            $table->enum('status', ['ongoing', 'completed', 'hiatus'])->nullable();

            $table->string('thumbnail')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
