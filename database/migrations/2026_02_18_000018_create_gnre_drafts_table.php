<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gnre_drafts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('imported_document_id')->nullable()->constrained('imported_documents')->nullOnDelete();
            $table->foreignId('rule_id')->nullable()->constrained('gnre_rules')->nullOnDelete();
            $table->foreignId('state_id')->constrained('brazil_states');
            $table->foreignId('scenario_id')->constrained('gnre_scenarios');
            $table->foreignId('revenue_id')->nullable()->constrained('gnre_revenues')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['rascunho', 'validada', 'pronta_exportar', 'exportada'])->default('rascunho');
            $table->json('emitente');
            $table->json('destinatario')->nullable();
            $table->enum('document_origin_type', ['NFe', 'CTe', 'Outros'])->nullable();
            $table->string('document_origin_key', 44)->nullable();
            $table->string('reference_period', 7)->nullable();
            $table->date('apuracao_start')->nullable();
            $table->date('apuracao_end')->nullable();
            $table->date('due_date')->nullable();
            $table->date('payment_date')->nullable();
            $table->string('tipo_valor', 2)->default('11');
            $table->decimal('value', 15, 2)->default(0);
            $table->boolean('use_document_suggested_value')->default(false);
            $table->json('extras')->nullable();
            $table->json('validation_errors')->nullable();
            $table->timestamp('validation_passed_at')->nullable();
            $table->string('rule_version', 50)->nullable();
            $table->json('rule_snapshot')->nullable();
            $table->string('xml_storage_disk', 40)->nullable();
            $table->string('xml_storage_path')->nullable();
            $table->string('xml_hash', 64)->nullable();
            $table->timestamp('exported_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'state_id', 'scenario_id']);
        });

        Schema::create('gnre_validation_issues', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('gnre_draft_id')->constrained()->cascadeOnDelete();
            $table->string('field', 80);
            $table->string('rule', 80);
            $table->text('message');
            $table->json('context')->nullable();
            $table->timestamps();
        });

        Schema::create('gnre_draft_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('gnre_draft_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event', 80);
            $table->string('old_status', 40)->nullable();
            $table->string('new_status', 40)->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gnre_draft_events');
        Schema::dropIfExists('gnre_validation_issues');
        Schema::dropIfExists('gnre_drafts');
    }
};
