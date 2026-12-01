# Roadmap — Publisher

As fases são sequenciais por dependência, não promessas de prazo. Marcar [x] somente após evidência registrada em STATUS.md.

## Fase 1 — Fundação (P0)
- [x] F1.1 Inicializar Laravel, manifests, lockfiles, Vue/Inertia/Tailwind, configuração local, README, SECURITY e .env.example.
- [x] F1.2 Migrations de tenants, domains, users, memberships, papéis e permissões; resolução segura do tenant.
- [x] F1.3 Login, logout, recuperação de senha, policies, sessão, rate limit e auditoria; 2FA.
- [x] F1.4 Admin responsivo pt-BR, menu, dashboard com métricas reais ou estados vazios, configurações do portal e superadmin.
- [x] F1.5 Seed de desenvolvimento explicitamente demonstrativo; testes de autenticação, isolamento, permissões e migrations.
Aceite: instalação reproduzível, dois tenants isolados, usuário sem permissão impedido pelo backend, testes executados. Depende apenas do ambiente e dependências.

## Fase 2 — CMS editorial (P0; depende F1)
- [x] F2.1 CRUD artigos, autores, editorias, tags e municípios; títulos, linha fina, chapéu, slug, resumo, fontes, créditos, direitos, SEO, campos personalizados e datas.
- [x] F2.2 Editor TipTap com blocos seguros: texto, listas, tabelas, citações, mídia, embeds autorizados, publicidade, links, PDF e boxes; autosave e preview.
- [x] F2.3 Versões, comparação/restauração, bloqueio de edição concorrente, comentários internos, pautas e calendário.
- [x] F2.4 Workflow de aprovação, agendamento idempotente, publicação, arquivo, lixeira, correções e notificações; filtros, busca e edição em massa.
- [x] F2.5 Media Center: upload múltiplo, crédito/licença/alt, pastas/tags, deduplicação, thumbnails, WebP/AVIF conforme suporte, recorte e mídia responsiva.
Aceite: jornalista cria rascunho, editor aprova, scheduler publica; versão restaurável; mídia isolada; conteúdo não publicado inacessível ao público.

## Fase 3 — Portal público e SEO (P0; depende F2)
- [x] F3.1 Home, artigo, editoria, município, autor, busca, menus, páginas institucionais, temas configuráveis e identidade A Hora Alagoas.
- [x] F3.2 Home manager: fixação de notícias, drag/drop, blocos automáticos, deduplicação, preview, versões e agendamento.
- [x] F3.3 SEO: canonical, meta tags, OG, robots, sitemap geral/notícias/imagens, RSS, JSON-LD, breadcrumbs, 301/302, 404 e links internos.
- [x] F3.4 Mais lidas, relacionadas, breaking news, compartilhamento, newsletter CTA, leitura em áudio opcional e acessibilidade.
Aceite: publicação visível na URL correta, SSR, sitemap válido, redirects e cache testados; layout responsivo. Não prometer indexação Google.

## Fase 4 — IA e automação (P1; depende F2/F3)
- [x] F4.1 Adaptadores OpenAI, Gemini, Anthropic, OpenRouter e modelos compatíveis; segredos criptografados, prompts por tarefa, limites e consumo.
- [ ] F4.2 Assistente editorial: títulos, revisão, resumo, SEO, tags, classificação, links, pautas, entrevistas, legendas, transcrição e imagens identificadas; comparação e aprovação humana.
  - Entregue: sugestões textuais, comparação, aprovação manual, descarte e aplicação revisada em campos compatíveis. Pendentes: transcrição e geração de imagens identificadas.
- [ ] F4.3 Fontes RSS/APIs/releases autorizados, regras por editoria, horários, filtros, direitos, frequência, logs e filas.
- [ ] F4.4 Deduplicação URL/hash/ID/similaridade, retentativas, SSRF, rastreabilidade e rascunhos; publicação automática apenas quando autorizada e licenciada.
Aceite: importar fixture autorizada sem duplicar; falhas tratadas; sugestão IA não altera artigo sem aprovação; custos reais ou identificados como estimativa.

## Fase 5 — Monetização (P1; depende F3)
- [ ] F5.1 Anunciantes, agências, contratos, campanhas, peças, espaços, orçamento, datas, metas e segmentação.
- [ ] F5.2 Rotação, prioridade, limites, formatos responsivos/sticky/in-article, AdSense e Ad Manager opcionais; relatórios de impressões/cliques e exportação CSV/PDF.
- [ ] F5.3 Branded content identificado, patrocínio de editoria, landing pages e publicidade legal com anexos e comprovantes.
Aceite: campanha ativa respeita datas/segmentação/limites; relatório consistente; conteúdo patrocinado identificado.

## Fase 6 — Audiência e distribuição (P1; depende F3; IA opcional)
- [ ] F6.1 GA4 e Search Console, métricas próprias opcionais, comparativos e relatórios; cache de APIs.
- [ ] F6.2 Growth: tendências de fontes permitidas, oportunidades, páginas órfãs, baixo CTR, conteúdo a atualizar e pautas com critérios transparentes.
- [ ] F6.3 Social Poster: editor de templates, exportação PNG/JPEG/WebP, formatos 1080x1350, 1080x1080, 1080x1920, 1200x630, 1280x720; calendário, UTMs e APIs oficiais quando disponíveis.
- [ ] F6.4 Newsletter: opt-in, segmentação, templates, agendamento, descadastro e provedores opcionais.
Aceite: arte exportável, envio social autorizado ou exportação manual, métricas não inventadas, descadastro efetivo.

## Fase 7 — Recursos avançados e SaaS (P2; depende F1–F6 conforme módulo)
- [ ] F7.1 Page Builder drag/drop com componentes versionados, preview por dispositivo, temas, agendamento, blocos configuráveis e IA opcional.
- [ ] F7.2 Cobertura ao vivo, timelines, enquetes, quizzes, eventos, receitas, vídeos, podcasts, galerias e web stories opcionais.
- [ ] F7.3 Eleições com dados oficiais do TSE, fonte, horário, apuração, dados demo identificados.
- [ ] F7.4 Feature Store, gestão de planos/limites SaaS, suspensão e reativação, isolamento de credenciais e consumo; faturamento futuro.
- [ ] F7.5 Área do leitor, favoritos, comentários moderados, preferências; arquitetura para assinaturas/paywall próprio.
- [ ] F7.6 API REST OpenAPI, webhooks assinados, importação WordPress WXR/API autorizada/CSV/JSON com simulação e redirects.
Aceite: módulos desativáveis sem perda de dados, builder renderiza no servidor, API autorizada, migração reproduzível e auditada.

## Fase 8 — Produção (P0 antes de disponibilizar publicamente)
- [ ] F8.1 Auditoria OWASP, LGPD, dependências, acessibilidade, teste de carga e métricas reais.
- [ ] F8.2 Backups banco/mídia/configuração, retenção, restauração validada e alertas.
- [ ] F8.3 Instalador web bloqueado após uso, CLI, cron/filas em hospedagem compartilhada, VPS/Docker opcional, health checks.
- [ ] F8.4 Documentação DATABASE, DEPLOYMENT, API, MODULES, TESTING; runbook e checklist de lançamento.
Aceite: instalação limpa e restauração testadas, controles de segurança verificados, configuração de produção revisada e deploy expressamente autorizado.
