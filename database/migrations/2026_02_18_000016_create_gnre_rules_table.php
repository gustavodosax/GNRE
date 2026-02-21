<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gnre_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('rule_package_id')->nullable()->constrained('gnre_rule_packages')->nullOnDelete();
            $table->foreignId('state_id')->constrained('brazil_states');
            $table->foreignId('scenario_id')->constrained('gnre_scenarios');
            $table->foreignId('revenue_id')->nullable()->constrained('gnre_revenues')->nullOnDelete();
            $table->enum('source_doc_type', ['NFe', 'CTe', 'Outros'])->default('NFe');
            $table->string('rule_code');
            $table->string('version', 50);
            $table->unsignedTinyInteger('priority')->default(50);
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('required_fields');
            $table->json('extra_fields_schema')->nullable();
            $table->json('validation_rules')->nullable();
            $table->json('dependencies')->nullable();
            $table->json('prefill_map')->nullable();
            $table->json('allowed_tipo_valor')->nullable();
            $table->json('flags')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'rule_code', 'version', 'valid_from'], 'gnre_rules_unique_version');
            $table->index(['company_id', 'state_id', 'scenario_id', 'source_doc_type', 'is_active'], 'gnre_rules_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gnre_rules');
    }
};
