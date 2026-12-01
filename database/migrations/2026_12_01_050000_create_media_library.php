<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 180);
            $table->string('alt', 300);
            $table->string('credit', 180);
            $table->string('license', 180);
            $table->string('folder', 120)->nullable();
            $table->json('tags');
            $table->string('hash', 64);
            $table->string('original');
            $table->string('original_preview');
            $table->json('variants');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->json('crop')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'hash']);
            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'folder']);
        });

        Schema::create('article_media', function (Blueprint $table): void {
            $table->foreignId('tenant_id');
            $table->foreignId('article_id');
            $table->foreignId('media_id');
            $table->primary(['tenant_id', 'article_id', 'media_id']);
            $table->foreign(['tenant_id', 'article_id'])->references(['tenant_id', 'id'])->on('articles')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'media_id'])->references(['tenant_id', 'id'])->on('media')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_media');
        Schema::dropIfExists('media');
    }
};
