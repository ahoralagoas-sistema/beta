# Publisher

Base de um CMS jornalístico independente. A instalação inicial oferece uma página em português integrada a Laravel, Inertia e Vue. O [roadmap](ROADMAP.md) acompanha o desenvolvimento da fundação multiportal e dos módulos editoriais.

## Desenvolvimento local

Use PHP 8.3 ou superior dentro da série 8.x, Composer 2, Node.js 22.12+ ou Node.js 24 LTS, e npm. Habilite as extensões exigidas por `composer check-platform-reqs`, incluindo PDO SQLite para o banco local e os testes. O PHP de produção deve ter o driver PDO MySQL para MySQL 8 ou MariaDB compatível.

Em uma instalação nova, na raiz do checkout:

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm ci
npm run build
php artisan serve --host=127.0.0.1 --port=3000
```

Abra `http://127.0.0.1:3000`. Para atualizar os assets durante a edição, rode `npm run dev` em outro terminal. Execute `npm run build` para gerar os assets de produção. A rota `/up` verifica se a aplicação Laravel consegue inicializar.

Para configurar MySQL ou MariaDB, crie um banco vazio e configure `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD` no seu `.env`. Rode `php artisan migrate` após configurar a conexão. Consulte [STATUS.md](STATUS.md) para as plataformas efetivamente testadas.

## Verificação

```sh
composer validate --strict
composer check-platform-reqs
composer test
vendor/bin/pint --test
npm run typecheck
npm run build
composer audit
npm audit
```

A suíte PHP usa SQLite em memória. Gere a chave local antes dos testes. Os testes de resposta Inertia podem rodar sem os assets compilados.

## Documentação

- [Arquitetura](ARCHITECTURE.md)
- [Decisão da fundação](docs/adr/0001-fundacao.md)
- [Estado verificado](STATUS.md)
- [Histórico](CHANGELOG.md)
- [Segurança](SECURITY.md)

## Provisionar um portal

Use `php artisan publisher:tenant-create "Nome do portal" portal.example.test` com o hostname que receberá o tráfego do portal. A resolução usa o host HTTP e exige o cadastro ativo. Os requisitos de banco estão em [docs/DATABASE.md](docs/DATABASE.md).
