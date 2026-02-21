<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imported_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('import_batch_id')->nullable()->constrained('document_import_batches')->nullOnDelete();
            $table->enum('status', ['received', 'processing', 'imported', 'error', 'duplicated'])->default('received');
            $table->text('error_message')->nullable();
            $table->string('source_file_name')->nullable();
            $table->string('source_file_path')->nullable();
            $table->string('source_file_hash', 64)->nullable();
            $table->string('xml_storage_disk', 40)->default('private');
            $table->string('xml_storage_path');
            $table->string('xml_hash', 64);
            $table->enum('doc_type', ['NFe', 'CTe', 'Outros']);
            $table->string('document_key', 44);
            $table->string('document_number', 20)->nullable();
            $table->string('series', 10)->nullable();
            $table->dateTime('issued_at')->nullable();
            $table->string('emitente_cnpj_cpf', 20)->nullable();
            $table->string('emitente_razao')->nullable();
            $table->string('emitente_ie', 20)->nullable();
            $table->char('emitente_uf', 2)->nullable();
            $table->string('emitente_municipio_ibge', 7)->nullable();
            $table->string('destinatario_cnpj_cpf', 20)->nullable();
            $table->string('destinatario_razao')->nullable();
            $table->string('destinatario_ie', 20)->nullable();
            $table->char('destinatario_uf', 2)->nullable();
            $table->string('destinatario_municipio_ibge', 7)->nullable();
            $table->string('tomador_cnpj_cpf', 20)->nullable();
            $table->string('tomador_razao')->nullable();
            $table->char('tomador_uf', 2)->nullable();
            $table->char('uf_origem', 2)->nullable();
            $table->char('uf_destino', 2)->nullable();
            $table->decimal('valor_total', 15, 2)->nullable();
            $table->decimal('valor_icms', 15, 2)->nullable();
            $table->decimal('valor_icms_st', 15, 2)->nullable();
            $table->decimal('valor_fcp', 15, 2)->nullable();
            $table->json('parsed_payload')->nullable();
            $table->json('raw_metadata')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'document_key']);
            $table->index(['company_id', 'doc_type', 'status']);
            $table->index(['company_id', 'uf_destino', 'issued_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imported_documents');
    }
};
