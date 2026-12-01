<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 180);
            $table->string('slug', 180);
            $table->string('subtitle', 240)->nullable();
            $table->string('eyebrow', 80)->nullable();
            $table->text('summary')->nullable();
            $table->mediumText('body')->nullable();
            $table->text('sources')->nullable();
            $table->text('credits')->nullable();
            $table->text('rights')->nullable();
            $table->string('seo_title', 160)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->json('custom_fields')->nullable();
            $table->string('status', 24)->default('draft');
            $table->dateTime('planned_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'slug']);
            $table->index(['tenant_id', 'created_by', 'id']);
        });

        Schema::create('editorial_terms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 24);
            $table->string('name', 120);
            $table->string('slug', 120);
            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'kind', 'slug']);
        });

        Schema::create('article_terms', function (Blueprint $table): void {
            $table->foreignId('tenant_id');
            $table->foreignId('article_id');
            $table->foreignId('editorial_term_id');
            $table->primary(['tenant_id', 'article_id', 'editorial_term_id']);
            $table->foreign(['tenant_id', 'article_id'])->references(['tenant_id', 'id'])->on('articles')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'editorial_term_id'])->references(['tenant_id', 'id'])->on('editorial_terms')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_terms');
        Schema::dropIfExists('editorial_terms');
        Schema::dropIfExists('articles');
    }
};
