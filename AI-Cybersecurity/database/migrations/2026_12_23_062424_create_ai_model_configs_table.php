<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ai_model_configs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('provider'); // anthropic | openai | google | openrouter | custom
            $table->string('model');
            $table->text('api_key')->nullable(); // stored encrypted
            $table->string('base_url')->nullable(); // for custom / self-hosted endpoints
            $table->text('system_prompt')->nullable();
            $table->unsignedInteger('max_tokens')->default(4096);
            $table->decimal('temperature', 3, 2)->default(0.70);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_default', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_model_configs');
    }
};
