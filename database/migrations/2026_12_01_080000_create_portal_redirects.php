<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redirects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('source', 240);
            $table->string('destination', 240);
            $table->unsignedSmallInteger('code');
            $table->unique(['tenant_id', 'source']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirects');
    }
};
