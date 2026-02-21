# Arquitetura GNRE SaaS (MVP -> Completo)

## 1) Fases de Implementacao

### Fase 1 - Fundacao (MVP atual)
- Multiempresa (`companies`, `company_user`, `current_company_id` em `users`).
- Importacao de documentos modelada (`document_import_batches`, `imported_documents`).
- Rule Engine orientado a dados (`gnre_rule_packages`, `gnre_rules` com JSON dinâmico).
- GNRE draft + validacao + export (`gnre_drafts`, `gnre_validation_issues`, `gnre_batches`).
- Dashboard v1 em Livewire com KPIs, filtros e graficos.
- Seeds iniciais: UFs, cenarios, receitas e regras exemplo para alguns estados.

### Fase 2 - Operacao completa
- Upload drag&drop de XML/ZIP com filas Redis e jobs dedicados.
- Dedupe por chave de 44 digitos e trilha de auditoria por evento.
- Wizard de GNRE (passo-a-passo) com campos extras dinamicos por regra.
- Importador JSON de pacotes de regras por UF e vigencia.
- Lotes assíncronos com fila e monitoramento por status.

### Fase 3 - Escala e qualidade
- Permissoes detalhadas por role e por modulo.
- Observabilidade (logs estruturados, métricas, alertas).
- Suite de testes ampliada (parsers, rule engine, lotes, UI flows).
- Storage S3 e hardening de seguranca.

## 2) Diagrama de Modulos

```text
[Livewire UI]
   |-- Dashboard
   |-- Documentos
   |-- GNREs (Lista + Editor)
   |-- Lotes
   |-- Regras/Admin
          |
          v
[Application Services]
   |-- Parsers (NFeParser, CTeParser)
   |-- Plugins (Documento + Cenario)
   |-- RuleEngineService
   |-- GnreDraftBuilder
   |-- GnreXmlBuilder
   |-- BatchExportService
          |
          v
[Persistence]
   |-- MySQL (regras, docs, drafts, lotes, auditoria)
   |-- Storage privado (XML origem + XML GNRE + ZIP)
   |-- Redis Queue (fase 2)
```

## 3) Fluxo principal do usuario

1. Usuario importa XML/ZIP.
2. Parser identifica `NFe`/`CTe` e persiste documento.
3. Plugin sugere cenarios GNRE.
4. Rule Engine resolve regra por `UF + cenario + receita + tipoDoc + vigencia`.
5. `GnreDraftBuilder` cria rascunho com prefill + validacoes.
6. Usuario revisa no editor e marca como pronta.
7. `GnreXmlBuilder` gera XML final com hash/regra versionada.
8. `BatchExportService` monta ZIP (`xml/*.xml + relatorio.csv`).

## 4) Estrutura de pastas (base)

```text
app/
  Livewire/
  Models/
  Services/
    Parsers/
    RuleEngine/
    Gnre/
    Export/
    Plugins/
database/
  migrations/
  seeders/
docs/
  architecture.md
resources/views/
  layouts/
  livewire/
```

## 5) Checklist de bordas e testes automatizados

- Parser NFe/CTe com namespaces diferentes.
- ZIP com arquivos invalidos e XML malformado.
- Duplicidade de chave 44 por empresa.
- Ausencia de regra com fallback controlado.
- Campo extra obrigatorio ausente por dependencia.
- tipoValor fora do permitido por regra.
- Geração de XML com hash consistente.
- Exportacao em lote com falha parcial (item erro sem quebrar lote).
- Garantia de isolamento multiempresa (`company_id` em todas queries criticas).
