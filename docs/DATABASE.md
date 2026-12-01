# Banco de dados

```mermaid
erDiagram
    TENANTS ||--o{ DOMAINS : possui
    TENANTS ||--o{ ROLES : define
    TENANTS ||--o{ MEMBERSHIPS : delimita
    USERS ||--o{ MEMBERSHIPS : integra
    ROLES ||--o{ MEMBERSHIPS : concede
    ROLES ||--o{ PERMISSION_ROLE : associa
    PERMISSIONS ||--o{ PERMISSION_ROLE : associa
```

Cada domínio é único. Cada par de usuário e tenant tem um vínculo. A FK `memberships(tenant_id, role_id)` referencia `roles(tenant_id, id)`. As migrations do Laravel também mantêm sessões, cache, filas e tokens de recuperação.

`audit_logs` registra eventos de identidade e mudanças administrativas com IDs de referência e timestamp UTC. `platform_admins` concede acesso à administração da plataforma de forma independente dos papéis por tenant. A configuração básica de nome e descrição fica em `tenants`.

`articles` guarda o rascunho, metadados editoriais e data prevista em UTC. `editorial_terms` representa autores, editorias, tags e municípios. `article_terms` exige o mesmo tenant nos dois lados da associação por FKs compostas. Um item em uso só pode ser excluído depois de desvinculado dos artigos.

O documento TipTap é gravado em `articles.content` após validação da árvore e das URLs. `articles.revision` é incrementado em cada atualização e comparado antes de aceitar autosave. Rascunhos anteriores mantêm a coluna de texto e são convertidos para o formato estruturado ao editar.

`article_versions` guarda a versão anterior antes de cada edição, inclusive autosave. A restauração exige revisão atual e cria uma nova revisão. `editorial_comments` pertence a um artigo do mesmo portal. `editorial_tasks` guarda pautas, prazos em UTC, status e responsáveis elegíveis por portal.

`articles.publish_at` e `published_at` registram a programação e a publicação em UTC. `article_transitions` guarda mudanças e notas de correção. `editorial_notifications` é restrita ao destinatário no tenant. As transições, auditoria e notificações são gravadas na mesma transação.

`media` mantém metadados, hash SHA-256 único por portal, dimensões e variantes. Caminhos privados têm namespace por tenant. `article_media` é sincronizada com os blocos de biblioteca e exige o mesmo tenant dos dois lados por FKs compostas. Os originais ficam em armazenamento privado.

`pages` guarda páginas institucionais com slug e visibilidade por tenant. A configuração de tema e menu fica em `tenants`; destinos de menu são resolvidos dentro do próprio portal e páginas em rascunho são omitidas.

`home_layout_versions` guarda versões imutáveis dos blocos e o agendamento. `tenants.home_layout_id` aponta para a versão ativa; a leitura exige que a versão pertença ao próprio tenant. O agendador e a ativação manual serializam a troca pela linha do portal.

`redirects` guarda origens únicas e destinos públicos internos por portal. O fallback usa redirecionamentos apenas para URLs que responderiam com 404.

`article_daily_reads` agrega leituras por artigo, tenant e data em America/Maceio, sem gravar IP ou identidade na tabela. A sessão reduz recargas repetidas. `articles.breaking_until` guarda a expiração do destaque em UTC. `tenants.newsletter_url` guarda o destino HTTPS de inscrição quando configurado.

`ai_providers` guarda modelo, estado, limites e chave API criptografada por serviço e tenant. `ai_prompts` mantém versões por tarefa. `ai_usage` reserva quota por dia no início da chamada e registra estado, tokens e custo informado, sem gravar o corpo da solicitação ou resposta.

`ai_suggestions` vincula a sugestão, a solicitação registrada e o rascunho no mesmo tenant. Mantém o texto de referência, a revisão de origem, a decisão e a pessoa que revisou. A aplicação só ocorre mediante aprovação e grava uma revisão anterior do artigo na mesma transação.
