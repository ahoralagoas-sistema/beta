<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id');
            $table->foreignId('article_id');
            $table->unsignedInteger('revision');
            $table->json('snapshot');
            $table->timestamp('created_at');
            $table->unique(['tenant_id', 'article_id', 'revision']);
            $table->foreign(['tenant_id', 'article_id'])->references(['tenant_id', 'id'])->on('articles')->cascadeOnDelete();
        });

        Schema::create('editorial_comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id');
            $table->foreignId('article_id');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('text', 2000);
            $table->timestamp('created_at');
            $table->index(['tenant_id', 'article_id', 'id']);
            $table->foreign(['tenant_id', 'article_id'])->references(['tenant_id', 'id'])->on('articles')->cascadeOnDelete();
        });

        Schema::create('editorial_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->boolean('completed')->default(false);
            $table->dateTime('due_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'assignee_id', 'id']);
            $table->index(['tenant_id', 'due_at']);
        });

        Schema::table('articles', fn (Blueprint $table) => $table->index(['tenant_id', 'planned_at']));
    }

    public function down(): void
    {
        Schema::table('articles', fn (Blueprint $table) => $table->dropIndex(['tenant_id', 'planned_at']));
        Schema::dropIfExists('editorial_tasks');
        Schema::dropIfExists('editorial_comments');
        Schema::dropIfExists('article_versions');
    }
};
