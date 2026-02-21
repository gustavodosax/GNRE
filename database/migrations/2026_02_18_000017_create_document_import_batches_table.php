<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_import_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source_filename');
            $table->string('storage_disk', 40)->default('private');
            $table->string('storage_path');
            $table->string('file_hash', 64);
            $table->enum('status', ['received', 'processing', 'imported', 'error', 'partial'])->default('received');
            $table->timestamp('received_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('total_files')->default(0);
            $table->unsignedInteger('processed_files')->default(0);
            $table->unsignedInteger('imported_files')->default(0);
            $table->unsignedInteger('error_files')->default(0);
            $table->text('error_summary')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'file_hash']);
            $table->index(['company_id', 'status', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_import_batches');
    }
};
