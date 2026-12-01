# Status do projeto — Publisher

Data de referência: 30/11/2026 (America/Maceio).
Estado: **F1.1 concluída localmente**.
Repositório de destino: https://github.com/ahoralagoas-sistema/beta

## Concluído

- Fundação Laravel 13.44.1 e Inertia Laravel 3.8, com Vue 3, TypeScript, Tailwind 4 e Vite 8. Os lockfiles PHP e JavaScript estão disponíveis no checkout.
- Página inicial em pt-BR integrada ao backend e compilada com Vite. As rotas `/` e `/up` são públicas e não oferecem operações de escrita ou funções administrativas.
- Configuração local SQLite e migrations padrão para usuários, recuperação de senha, sessões, cache e filas. A existência das tabelas de identidade do Laravel não habilita login nem recuperação por si só.
- `.env.example`, `.gitignore`, instruções de instalação, política de segurança e ADR da fundação.

## Verificação

| Verificação | Resultado |
|---|---|
| `composer install`, `npm ci` | Executados em uma cópia limpa a partir dos lockfiles |
| `composer validate --strict`, `composer check-platform-reqs` | Aprovados |
| `php artisan migrate --no-interaction` | Três migrations aplicadas em SQLite novo |
| `composer test` | 4 testes e 21 asserções aprovados. Cobertura da página Inertia, rota de saúde, infraestrutura de banco e resposta 404 |
| `vendor/bin/pint --test` | Aprovado |
| `npm run typecheck`, `npm run build` | Aprovados |
| `composer audit`, `npm audit` | Zero avisos de segurança reportados na execução |
| Chromium headless com Playwright | Página Vue renderizada em 390 e 1280 px, sem erros de JavaScript ou rolagem horizontal |

A verificação usou PHP 8.4.28, Node.js 24.22.3 e npm 11.19.1. O Composer resolveu o lockfile com PHP 8.3.0 como plataforma mínima. A execução em PHP 8.3 e as migrations em MySQL/MariaDB ainda precisam de verificação direta. O PHP local extraído de pacotes Debian emitiu um aviso de metadados da biblioteca PCRE sem falha nas verificações.

## Pendências

- **Próxima etapa, F1.2:** criar tenants, domínios, vínculos, papéis e permissões. Implementar e testar resolução segura do portal, incluindo isolamento por domínio e ID.
- **F1.3–F1.5:** autenticação, recuperação de senha, policies, auditoria, 2FA, administração, superadmin e seed demonstrativo explícito.
- **Fases 2–8:** CMS editorial, portal público e SEO, IA e automação, monetização, audiência e distribuição, módulos SaaS e preparação para produção. Cada item segue aberto no [ROADMAP.md](ROADMAP.md).

O remoto estava vazio na inspeção. A implementação ficou no checkout local, sem push ou implantação.
