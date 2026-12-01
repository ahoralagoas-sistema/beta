<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('portal_theme', 20)->default('litoral');
            $table->json('portal_menu')->nullable();
        });

        Schema::create('pages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);
            $table->string('slug', 160);
            $table->mediumText('body');
            $table->boolean('published')->default(false);
            $table->timestamps();
            $table->unique(['tenant_id', 'slug']);
            $table->index(['tenant_id', 'published', 'id']);
        });
        Schema::table('articles', fn (Blueprint $table) => $table->index(['tenant_id', 'status', 'published_at']));
    }

    public function down(): void
    {
        Schema::table('articles', fn (Blueprint $table) => $table->dropIndex(['tenant_id', 'status', 'published_at']));
        Schema::dropIfExists('pages');
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn(['portal_theme', 'portal_menu']));
    }
};
