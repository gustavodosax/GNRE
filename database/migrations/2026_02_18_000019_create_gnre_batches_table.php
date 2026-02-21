<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gnre_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->enum('status', ['draft', 'processing', 'ready', 'error'])->default('draft');
            $table->unsignedInteger('total_gnres')->default(0);
            $table->decimal('total_value', 15, 2)->default(0);
            $table->string('zip_storage_disk', 40)->nullable();
            $table->string('zip_storage_path')->nullable();
            $table->string('zip_hash', 64)->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->json('summary')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status', 'created_at']);
        });

        Schema::create('gnre_batch_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('gnre_batch_id')->constrained('gnre_batches')->cascadeOnDelete();
            $table->foreignId('gnre_draft_id')->constrained('gnre_drafts')->cascadeOnDelete();
            $table->enum('status', ['queued', 'exported', 'error'])->default('queued');
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->unique(['gnre_batch_id', 'gnre_draft_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gnre_batch_items');
        Schema::dropIfExists('gnre_batches');
    }
};
