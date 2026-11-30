<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_logs', function (Blueprint $table) {
            $table->id();
            $table->string('fitur')->default('general'); // review_cv | cek_email
            $table->string('step_name')->default('inference');
            $table->string('prompt_version')->default('v1');
            $table->string('model_name');
            $table->boolean('is_valid_schema')->default(false);
            $table->unsignedTinyInteger('retry_count')->default(0);
            $table->boolean('cache_hit')->default(false);
            $table->unsignedInteger('latency_ms')->default(0);
            $table->unsignedInteger('input_tokens_est')->default(0);
            $table->unsignedInteger('output_tokens_est')->default(0);
            $table->decimal('cost_usd_est', 10, 6)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_logs');
    }
};