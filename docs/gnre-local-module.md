# Modulo Local CT-e -> GNRE (offline)

## O que este modulo faz
- Le XML de CT-e/CT-e OS localmente.
- Aplica regra local JSON por UF + receita + scenario.
- Valida campos obrigatorios e regras (regex/tamanho/min/max).
- Gera XML de lote GNRE v2.00 (TLote_GNRE/TDadosGNRE).
- Salva auditoria JSON por lote gerado.

## Regra inicial embarcada
Arquivo: `resources/gnre/rules/local-rules.json`

Regra default:
- `UF=BA`
- `receita=100102`
- `scenario=cte`
- `document_origin_type=23` (CHAVE CT-e/CT-e OS)
- `document_origin_key`: regex `^\\d{44}$`, tamanho 44
- `value`: numerico, minimo `0.01`

## Como gerar XML GNRE localmente
Use o comando artisan:

```bash
php artisan gnre:from-cte \
  --xml="C:\\xml\\cte1.xml" \
  --xml="C:\\xml\\cte2.xml" \
  --uf=BA \
  --receita=100102 \
  --scenario=cte \
  --value=150.00 \
  --vencimento=2026-02-28
```

O XML sera salvo no disco `private` (`storage/app/private/gnre/lotes/...`).

## Como adicionar novas UFs/receitas
Edite `resources/gnre/rules/local-rules.json` e adicione um bloco em `rules`:

```json
{
  "uf": "PE",
  "receita": 100099,
  "scenario": "cte",
  "document_origin_type": 23,
  "required_fields": ["document_origin_key", "value"],
  "validation": {
    "document_origin_key": { "type": "string", "regex": "^\\\\d{44}$", "len": 44 },
    "value": { "type": "numeric", "min": 0.01 }
  },
  "prefill_map": { "document_origin_type": 23 },
  "extra_fields_schema": []
}
```

## Arquivos principais do modulo
- `app/Services/Gnre/CTeParserService.php`
- `app/Services/Gnre/GnreRulesService.php`
- `app/Services/Gnre/GnreXmlBuilderService.php`
- `app/Services/Gnre/CteToGnreBatchService.php`
- `app/DTOs/Gnre/CTeDataDTO.php`
- `app/DTOs/Gnre/GnreGuideDTO.php`
- `app/DTOs/Gnre/GnreBatchDTO.php`

## Exemplo de XML gerado
- `resources/gnre/examples/lote-ba-100102-cte.xml`
