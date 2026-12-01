<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_layout_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->json('blocks');
            $table->dateTime('scheduled_for')->nullable();
            $table->dateTime('activated_at')->nullable();
            $table->timestamp('created_at');
            $table->index(['tenant_id', 'id']);
            $table->index(['scheduled_for', 'id']);
        });
        Schema::table('tenants', fn (Blueprint $table) => $table->unsignedBigInteger('home_layout_id')->nullable());
    }

    public function down(): void
    {
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn('home_layout_id'));
        Schema::dropIfExists('home_layout_versions');
    }
};
