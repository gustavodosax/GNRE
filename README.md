# GNRE

Aplicacao Laravel para gerar, validar e organizar lotes de GNRE a partir de dados de CT-e e cenarios fiscais.

## Recursos

- Cadastro e configuracao de cenarios GNRE
- Geracao de rascunhos e lotes de GNRE
- Validacao de dados fiscais
- Importacao de XML de CT-e via interface ou comando Artisan
- Exportacao de lotes XML
- Interface administrativa com Livewire

## Requisitos

- PHP 8.2 ou superior
- Composer
- Node.js e npm
- SQLite, MySQL ou PostgreSQL

## Instalacao

```bash
git clone https://github.com/gustavodosax/GNRE.git
cd GNRE
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm run build
php artisan serve
```

O aplicativo ficara disponivel em `http://127.0.0.1:8000`.

Edite o arquivo `.env` com as configuracoes locais do banco de dados e demais integracoes. Nunca versione o arquivo `.env`.

## Importacao pelo terminal

```bash
php artisan gnre:from-cte \
  --receita=100102 \
  --value=0 \
  --output=gnre/lotes/lote.xml
```

Consulte `php artisan help gnre:from-cte` para ver todas as opcoes.

## Testes

```bash
php artisan test
```

## Contribuicao

Contribuicoes sao bem-vindas. Para contribuir:

1. Crie um fork do projeto.
2. Crie uma branch para sua alteracao.
3. Execute os testes antes de abrir um pull request.
4. Use uma descricao clara da motivacao e do comportamento alterado.

## Seguranca

Nao publique chaves, certificados ou arquivos `.env`. Caso descubra uma vulnerabilidade, abra uma issue privada ou entre em contato com o mantenedor antes da divulgacao publica.

## Licenca

Este projeto esta licenciado sob a [Licenca MIT](LICENSE).
