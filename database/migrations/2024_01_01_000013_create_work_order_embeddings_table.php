<?php

declare(strict_types=1);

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
        Schema::create('work_order_embeddings', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('work_order_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('embedding'); // will be migrated to pgvector type later
            $table->string('model');
            $table->string('input_text_hash');
            $table->unsignedInteger('dimensions')->nullable();
            $table->timestamp('created_at');

            $table->index('work_order_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_order_embeddings');
    }
};
