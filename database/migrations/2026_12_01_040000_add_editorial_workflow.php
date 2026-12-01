<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->dateTime('publish_at')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->index(['status', 'publish_at']);
            $table->index(['tenant_id', 'status', 'id']);
        });

        Schema::create('article_transitions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id');
            $table->foreignId('article_id');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 24);
            $table->string('status', 24);
            $table->text('note')->nullable();
            $table->timestamp('created_at');
            $table->index(['tenant_id', 'article_id', 'id']);
            $table->foreign(['tenant_id', 'article_id'])->references(['tenant_id', 'id'])->on('articles')->cascadeOnDelete();
        });

        Schema::create('editorial_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id');
            $table->foreignId('article_id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('event', 24);
            $table->timestamp('created_at');
            $table->timestamp('read_at')->nullable();
            $table->index(['tenant_id', 'user_id', 'read_at', 'id'], 'editorial_alerts_recipient');
            $table->foreign(['tenant_id', 'article_id'])->references(['tenant_id', 'id'])->on('articles')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('editorial_notifications');
        Schema::dropIfExists('article_transitions');
        Schema::table('articles', function (Blueprint $table): void {
            $table->dropIndex(['status', 'publish_at']);
            $table->dropIndex(['tenant_id', 'status', 'id']);
            $table->dropColumn(['publish_at', 'published_at']);
        });
    }
};
