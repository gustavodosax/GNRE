<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_import_batches', function (Blueprint $table): void {
            $table->dropUnique(['company_id', 'file_hash']);
            $table->index(['company_id', 'file_hash'], 'document_import_batches_company_file_hash_idx');
        });
    }

    public function down(): void
    {
        Schema::table('document_import_batches', function (Blueprint $table): void {
            $table->dropIndex('document_import_batches_company_file_hash_idx');
            $table->unique(['company_id', 'file_hash']);
        });
    }
};
