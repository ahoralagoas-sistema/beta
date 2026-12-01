<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', fn (Blueprint $table) => $table->string('newsletter_url', 500)->nullable());
        Schema::table('articles', function (Blueprint $table): void {
            $table->dateTime('breaking_until')->nullable();
            $table->index(['tenant_id', 'status', 'breaking_until']);
        });
        Schema::create('article_daily_reads', function (Blueprint $table): void {
            $table->foreignId('tenant_id');
            $table->foreignId('article_id');
            $table->date('day');
            $table->unsignedBigInteger('read_count');
            $table->primary(['tenant_id', 'article_id', 'day']);
            $table->index(['tenant_id', 'day']);
            $table->foreign(['tenant_id', 'article_id'])->references(['tenant_id', 'id'])->on('articles')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_daily_reads');
        Schema::table('articles', function (Blueprint $table): void {
            $table->dropIndex(['tenant_id', 'status', 'breaking_until']);
            $table->dropColumn('breaking_until');
        });
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn('newsletter_url'));
    }
};
