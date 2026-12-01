# Arquitetura — Publisher

Estado: fundação F1.1–F1.5 e fluxo editorial e mídia F2.1–F2.5 e portal SSR e gestão da home e leitura F3.1–F3.4 e configuração de IA F4.1 implementados.

## Objetivos e decisões
CMS editorial independente, modular, econômico, com portal SSR, administração SPA via Inertia e futuro SaaS multiportal. Adotar monólito modular antes de considerar microsserviços. Não utilizar WordPress como dependência.

| Camada | Tecnologia proposta |
|---|---|
| Backend | Laravel estável suportado / PHP 8.3+ compatível |
| Admin | Vue 3, TypeScript, Inertia, Tailwind, Vite |
| Portal público | Blade SSR, HTML semântico |
| Banco | MySQL 8 ou MariaDB compatível |
| Editor | TipTap Core ou equivalente |
| Estúdio social | Fabric.js ou equivalente |
| Filas/cache | Banco/arquivo inicialmente; Redis opcional |
| Mídia | Disco local privado/público controlado, S3 opcional |
| Busca | SQL inicialmente, Meilisearch opcional |
| Testes | Pest/PHPUnit, Vitest, Playwright |

Versões exatas serão escolhidas após verificar compatibilidade e ambiente; registrar lockfiles e ADRs.

## Organização proposta
```text
app/Modules/{Tenancy,Identity,Editorial,Media,Publishing,SEO,Automation,AI,Advertising,Analytics,Social,Newsletter,Community,Features}/
app/Http/
resources/js/pages/
resources/views/portal/
database/migrations/
database/seeders/
routes/
tests/{Feature,Unit}/
docs/adr/
```
Cada módulo contém serviços de aplicação, modelos, policies, validações e contratos conforme necessidade; usar eventos internos para desacoplar módulos. Evitar abstrações prematuras. Rotas admin e API autenticadas; rotas públicas somente para conteúdo publicado.

## Tenancy e identidade
Banco compartilhado com tenant_id em entidades de negócio; domínio validado resolve o tenant. Domínios normalizados e únicos. Usuários globais com memberships e papéis por tenant; superadmin segregado, ações auditadas. Índices e unicidade compostos por tenant, chaves estrangeiras compostas quando necessário. Escopos de consulta e policies obrigatórios; jobs carregam tenant explicitamente; caches e arquivos usam namespace por tenant. Não confiar em tenant_id recebido do cliente. Testar acesso cruzado por ID, domínio, API, mídia, filas e cache. Tenant ausente deve falhar de modo seguro.

## Entidades principais
- Fundação: tenants, domains, users, memberships, roles, permissions, settings, audit_logs, features, tenant_features.
- Editorial: articles, article_versions, article_authors, categories, tags, locations, editorial_tasks, editorial_comments, media, article_media.
- Publicação: pages, page_versions, menus, redirects, seo_metadata, liveblogs, liveblog_entries.
- Automação/IA: automation_sources, automation_rules, automation_runs, imported_items, ai_providers, ai_prompts, ai_usage.
- Comercial: advertisers, ad_campaigns, ad_creatives, ad_placements, ad_events.
- Distribuição: social_accounts, social_templates, social_posts, subscribers, newsletters, analytics_snapshots, notifications, integrations.
- Comunidade e operação: polls, quizzes, events, consent_records, backups.

Artigos possuem versões, status, autor(es), editoria, tags, município, slug único por tenant, datas de publicação/atualização/agendamento, créditos e direitos, SEO e conteúdo em JSON validado. Renderizar blocos por whitelist. Migrations evolutivos; transações nas mudanças de status; integridade referencial e índices de busca/publicação. Criar diagrama ER em docs/DATABASE.md durante a implementação.

## Fluxos críticos
Editorial: pauta → produção → revisão → aprovação → agendamento/publicação → atualização/arquivo. Publicação valida permissões, datas e conteúdo, persiste estado, emite evento pós-commit e invalida cache. Scheduler idempotente publica artigos vencidos com travas contra concorrência.
Importação: fonte autorizada → fetch limitado e protegido contra SSRF → deduplicação → verificação de licença → rascunho → revisão humana. IA: provedor configurado → prompt versionado → sugestão → aprovação humana → aplicação e auditoria de custo.
Home/Page Builder: blocos JSON versionados, preview autenticado, publicação atômica e fallback sem notícias repetidas. Social: template → arte → aprovação → fila/API oficial ou exportação manual.

## Segurança e privacidade
Policies server-side, sessões seguras, 2FA, rate limit, CSRF, sanitização, CSP, validação de uploads, criptografia de segredos, logs sem informações sensíveis. Validação de URL externa, bloqueio de IPs privados/reservados, revalidação de redirects/DNS. LGPD: consentimento, retenção, exportação/exclusão controlada, newsletter com opt-in e opt-out. Verificar dependências e testar restauração de backups. Dados de demonstração identificados.

## Implantação
Compartilhada: document root public/, PHP e extensões compatíveis, HTTPS, banco, assets compilados fora do servidor se necessário, cron a cada minuto para schedule:run; jobs de duração limitada e sem worker permanente, conforme capacidades do provedor. Nunca expor .env, storage privado ou raiz da aplicação. VPS: workers supervisionados, Redis opcional, cron, CDN, backups externos. Docker Compose para desenvolvimento opcional. Instalação por CLI primeiro; instalador web seguro posteriormente.

## Performance e observabilidade
SSR, cache por tenant/rota e invalidação seletiva, paginação, índices, eager loading, imagens responsivas, anúncios com espaço reservado, lazy loading. Medir Lighthouse e Core Web Vitals; metas LCP ≤2,5s, CLS ≤0,1, INP ≤200ms em condições documentadas. Logs estruturados, health checks, falhas de jobs e integrações. Não alegar resultados sem medição.

## API e extensibilidade
REST /api/v1 com OpenAPI, autenticação, escopos, paginação e rate limit; webhooks assinados e idempotentes. Feature Store com dependências, configuração e ativação por tenant sem apagar dados. Integrações opcionais via contratos de provedores, desabilitadas sem credenciais.
