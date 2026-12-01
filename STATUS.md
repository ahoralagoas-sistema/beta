# Status do projeto — Publisher

Data de referência: 30/11/2026 (America/Maceio).
Estado: **F1.1 e F1.2 concluídas localmente**.
Repositório de destino: https://github.com/ahoralagoas-sistema/beta

## Concluído

- Fundação Laravel 13.44.1 e Inertia Laravel 3.8, com Vue 3, TypeScript, Tailwind 4 e Vite 8. Os lockfiles PHP e JavaScript estão disponíveis no checkout.
- Página inicial em pt-BR integrada ao backend e compilada com Vite. As rotas `/` e `/up` são públicas e não oferecem operações de escrita ou funções administrativas.
- Configuração local SQLite e migrations padrão para usuários, recuperação de senha, sessões, cache e filas. A existência das tabelas de identidade do Laravel não habilita login nem recuperação por si só.
- `.env.example`, `.gitignore`, instruções de instalação, política de segurança e ADR da fundação.

- Migrations de tenants, domínios, papéis, permissões e vínculos. Resolução por domínio e verificação de permissões por portal, com provisionamento via CLI.

## Verificação

| Verificação | Resultado |
|---|---|
| `composer install`, `npm ci` | Executados em uma cópia limpa a partir dos lockfiles |
| `composer validate --strict`, `composer check-platform-reqs` | Aprovados |
| `php artisan migrate --no-interaction` | Migrations de infraestrutura aplicadas em SQLite novo; migrations de tenancy verificadas na suíte |
| `composer test` | 7 testes e 36 asserções aprovados. Cobertura da página Inertia, rota de saúde, infraestrutura de banco, resposta 404, provisionamento e isolamento de portais |
| `vendor/bin/pint --test` | Aprovado |
| `npm run typecheck`, `npm run build` | Aprovados |
| `composer audit`, `npm audit` | Zero avisos de segurança reportados na execução |
| Chromium headless com Playwright | Página Vue renderizada em 390 e 1280 px, sem erros de JavaScript ou rolagem horizontal |

A verificação usou PHP 8.4.28, Node.js 24.22.3 e npm 11.19.1. O Composer resolveu o lockfile com PHP 8.3.0 como plataforma mínima. A execução em PHP 8.3 e as migrations em MySQL/MariaDB ainda precisam de verificação direta. O PHP local extraído de pacotes Debian emitiu um aviso de metadados da biblioteca PCRE sem falha nas verificações.

## Pendências

- **F1.3–F1.5:** autenticação, recuperação de senha, policies, auditoria, 2FA, administração, superadmin e seed demonstrativo explícito.
- **Fases 2–8:** CMS editorial, portal público e SEO, IA e automação, monetização, audiência e distribuição, módulos SaaS e preparação para produção. Cada item segue aberto no [ROADMAP.md](ROADMAP.md).

O ambiente de testes na Hostinger depende da conexão com a conta e da verificação do destino antes de receber tráfego.
