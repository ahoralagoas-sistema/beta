<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_providers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('engine', 24);
            $table->string('model', 151);
            $table->text('secret')->nullable();
            $table->boolean('enabled')->default(false);
            $table->unsignedSmallInteger('daily_limit');
            $table->unsignedSmallInteger('output_limit');
            $table->timestamps();
            $table->unique(['tenant_id', 'engine']);
            $table->unique(['tenant_id', 'id']);
        });

        Schema::create('ai_prompts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('task', 28);
            $table->unsignedInteger('version');
            $table->text('instruction');
            $table->timestamp('created_at');
            $table->unique(['tenant_id', 'task', 'version']);
        });

        Schema::create('ai_usage', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id');
            $table->foreignId('provider_id');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('task', 28);
            $table->string('model', 151);
            $table->unsignedInteger('prompt_version')->nullable();
            $table->date('day');
            $table->string('state', 12);
            $table->string('failure_code', 30)->nullable();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->decimal('cost_usd', 16, 8)->nullable();
            $table->timestamp('created_at');
            $table->timestamp('finished_at')->nullable();
            $table->foreign(['tenant_id', 'provider_id'])->references(['tenant_id', 'id'])->on('ai_providers')->cascadeOnDelete();
            $table->index(['tenant_id', 'provider_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage');
        Schema::dropIfExists('ai_prompts');
        Schema::dropIfExists('ai_providers');
    }
};
