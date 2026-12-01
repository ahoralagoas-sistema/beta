# Status do projeto — Publisher

Data de referência: 30/11/2026 (America/Maceio).
Estado: **Fase 1 concluída e validada para testes**.
Repositório de destino: https://github.com/ahoralagoas-sistema/beta

## Concluído

- Fundação Laravel 13.44.1 e Inertia Laravel 3.8, com Vue 3, TypeScript, Tailwind 4 e Vite 8. Os lockfiles PHP e JavaScript estão disponíveis no checkout.
- Página inicial em pt-BR integrada ao backend e compilada com Vite. As rotas `/` e `/up` são públicas e não oferecem operações de escrita ou funções administrativas.
- Configuração local SQLite e migrations padrão para usuários, recuperação de senha, sessões, cache e filas. A existência das tabelas de identidade do Laravel não habilita login nem recuperação por si só.
- `.env.example`, `.gitignore`, instruções de instalação, política de segurança e ADR da fundação.

- Migrations de tenants, domínios, papéis, permissões e vínculos. Resolução por domínio e verificação de permissões por portal, com provisionamento via CLI.

- Identidade com login e logout, sessão por domínio, recuperação de senha com envio opt-in, 2FA via Fortify, auditoria e limitação de tentativas.
- Painel Vue em pt-BR, contagem real de vínculos, configuração do portal e administração da plataforma segregada. Seed de dois portais marcados como demonstração.

## Verificação

| Verificação | Resultado |
|---|---|
| `composer install`, `npm ci` | Executados em uma cópia limpa a partir dos lockfiles |
| `composer validate --strict`, `composer check-platform-reqs` | Aprovados |
| `php artisan migrate --no-interaction` | Seis migrations verificadas em SQLite e MariaDB 11.4 |
| `composer test` | 16 testes e 121 asserções em SQLite e MariaDB, cobrindo autenticação, 2FA, recuperação, isolamento, permissões e administração |
| `vendor/bin/pint --test` | Aprovado |
| `npm run typecheck`, `npm run build` | Aprovados |
| `composer audit`, `npm audit` | Zero avisos de segurança reportados na execução |
| Chromium headless com Playwright | Em 390 px, login, alteração do portal, cadastro de 2FA, logout e novo login com código de recuperação. A fundação F1.1 também foi verificada em 1280 px |

A verificação usou PHP 8.4.28, Node.js 24.22.3 e npm 11.19.1. O Composer resolveu o lockfile com PHP 8.3.0 como plataforma mínima. A execução em PHP 8.3 e as migrations no servidor Hostinger ainda precisam de verificação direta. O PHP local extraído de pacotes Debian emitiu um aviso de metadados da biblioteca PCRE sem falha nas verificações.

## Pendências

- **Próxima etapa, F2.1:** CRUD editorial e taxonomias.
- Entrega real de recuperação de senha depende do transporte SMTP do ambiente de testes.
- **Fases 2–8:** CMS editorial, portal público e SEO, IA e automação, monetização, audiência e distribuição, módulos SaaS e preparação para produção. Cada item segue aberto no [ROADMAP.md](ROADMAP.md).

O ambiente de testes na Hostinger depende da conexão com a conta e da verificação do destino antes de receber tráfego.
