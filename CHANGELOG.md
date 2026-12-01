# Changelog — Publisher

Este arquivo registra alterações efetivamente realizadas. Adotar versionamento semântico para releases futuras. A seção Não lançado não representa uma versão operacional.

## [Não lançado] — F4.2 parcial — 2026-12-01

- Assistente textual por rascunho com sugestões persistidas, comparação, aprovação humana e descarte.
- Aplicação explícita em título, resumo ou SEO, com histórico e proteção contra revisão desatualizada.

## [Não lançado] — F4.1 — 2026-12-01

- Provedores OpenAI, Anthropic, Gemini e OpenRouter com modelos configuráveis, chave criptografada e teste explícito de conexão.
- Prompts versionados por tarefa, limites diários por serviço e tokens/custos reportados pela API.

## [Não lançado] — F3.4 — 2026-11-30

- Mais lidas com contagem real agregada, deduplicação por sessão e respeito a DNT/GPC.
- Relacionadas por classificação, destaque urgente com expiração, compartilhamento e link configurável de inscrição na newsletter.

## [Não lançado] — F3.3 — 2026-11-30

- Canonical, Open Graph, JSON-LD, breadcrumbs, RSS e sitemaps geral, de notícias e de imagens.
- Robots por configuração de ambiente, redirecionamentos internos 301/302 por portal e 404 com navegação de leitura.

## [Não lançado] — F3.2 — 2026-11-30

- Gestão da home com blocos de notícias recentes, editorias e itens fixados. Reordenação, versões, ativação atômica, prévia, agendamento e deduplicação entre seções.

## [Não lançado] — F3.1 — 2026-11-30

- Portal Blade SSR com home, artigo, autoria, editoria, município, busca e páginas institucionais.
- Menus e temas por portal, renderização de mídia vinculada a notícias publicadas e proteção de rascunhos no domínio público.

## [Não lançado] — F2.5 — 2026-11-30

- Biblioteca de mídia isolada por portal, com uploads múltiplos, deduplicação, crédito, licença, alt, pastas, tags e recorte.
- Miniaturas e variantes responsivas WebP e AVIF quando suportado, com vínculo validado no editor e na prévia.

## [Não lançado] — F2.4 — 2026-11-30

- Fluxo de revisão, aprovação, agendamento idempotente, publicação, arquivo, lixeira e correção de título com nota.
- Busca e filtro de artigos, operações em lote e notificações por portal. Passos de cron documentados.

## [Não lançado] — F2.3 — 2026-11-30

- Histórico de revisões de artigos, comparação, restauração com controle de concorrência e comentários internos.
- Pautas atribuídas a usuários do portal e calendário mensal com prazos e datas previstas.

## [Não lançado] — F2.2 — 2026-11-30

- Editor TipTap com textos, listas, citações, tabelas, links, mídia, publicidade manual, documentos PDF e boxes. Validação de blocos, hosts de mídia e URLs no backend.
- Autosave com detecção de conflitos e prévia HTML privada sem indexação, com testes de autorização e sanitização.

## [Não lançado] — F2.1 — 2026-11-30

- Cadastro de rascunhos e das quatro classificações editoriais via painel. Campos de texto, metadados, SEO, data prevista e atributos personalizados persistidos.
- Validação por tenant, permissões de rascunhos próprios e de gestão editorial, unicidade de slug e integridade referencial das classificações.

## [Não lançado] — F1.3–F1.5 — 2026-11-30

- Identidade por portal com sessão vinculada ao tenant, rate limiting, recuperação de senha, 2FA e auditoria.
- Painel Vue, configuração do portal, administração segregada da plataforma e provisionamento de contas por CLI.
- Seed local de portais demonstrativos, testes de integração em SQLite e MariaDB e guia de implantação de teste.

## [Não lançado] — F1.2 — 2026-11-30

- Provisionamento transacional de portais por CLI, resolução de tenant por domínio e verificação de permissões por vínculo.
- Restrições no banco e testes de normalização, domínio inválido, portal inativo e papel de outro tenant.

## [Não lançado] — F1.1 — 2026-11-30

### Adicionado

- Base Laravel 13 com integração Vue 3/Inertia, TypeScript, Tailwind e build Vite.
- Página inicial em português, rota de saúde e testes da fundação.
- Configuração local, migrations padrão do Laravel, lockfiles, README, política de segurança e ADR.

### Verificação

- Instalação limpa com SQLite, 4 testes aprovados, compilação de assets e verificação da página em Chromium. Os comandos e pendências estão no STATUS.md.

## Registro inicial — 2026-11-30
### Adicionado
- AGENTS.md: instruções permanentes de implementação e critérios de pronto.
- ARCHITECTURE.md: arquitetura proposta para CMS independente, multiportal e modular.
- ROADMAP.md: plano de implementação em oito fases, com dependências e critérios de aceite.
- STATUS.md: estado inicial, pendências e instruções de bootstrap.
- CHANGELOG.md: registro inicial de alterações.

### Limitações
- Entrega exclusivamente documental. Nenhum código de aplicação ou release funcional foi produzido.
- Não foram executados testes, migrations, instalação de dependências, commits ou deploy.

## Convenção para próximas entradas
Registrar Adicionado, Alterado, Corrigido, Segurança e Removido conforme aplicável; vincular tarefas do ROADMAP e evidências do STATUS. Não registrar funcionalidades planejadas como implementadas.
