<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_usage', fn (Blueprint $table) => $table->unique(['tenant_id', 'id']));

        Schema::create('ai_suggestions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id');
            $table->foreignId('article_id');
            $table->foreignId('usage_id')->unique();
            $table->foreign(['tenant_id', 'usage_id'])->references(['tenant_id', 'id'])->on('ai_usage')->cascadeOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('source_revision');
            $table->string('task', 28);
            $table->json('baseline');
            $table->mediumText('suggestion');
            $table->mediumText('review_text')->nullable();
            $table->string('applied_field', 24)->nullable();
            $table->string('state', 12)->default('pending');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('created_at');
            $table->foreign(['tenant_id', 'article_id'])->references(['tenant_id', 'id'])->on('articles')->cascadeOnDelete();
            $table->index(['tenant_id', 'article_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_suggestions');
        Schema::table('ai_usage', fn (Blueprint $table) => $table->dropUnique(['tenant_id', 'id']));
    }
};
