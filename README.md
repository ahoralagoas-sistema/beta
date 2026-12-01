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

## Acesso à administração

Após provisionar o portal, crie a primeira conta com `php artisan publisher:member-create portal.example.test editor@example.test gestor`. Para conta nova, o comando pede nome e senha pelo terminal. Um e-mail já cadastrado preserva a senha. Use o papel `membro` para acessar o painel e a segurança da própria conta, ou `gestor` para também editar as configurações do portal.

Entre pelo endereço do portal em `/admin/login`. A verificação em duas etapas é gerenciada em `/admin/seguranca`. A recuperação de senha fica disponível com `PUBLISHER_PASSWORD_RESET=true` e transporte de e-mail ativo. Use cookies restritos ao host.

Para administrar a plataforma, provisione um domínio dedicado, configure `PUBLISHER_PLATFORM_HOST` e conceda o acesso via `publisher:member-create ... --platform-admin`. O acesso exige entrar nesse domínio e concluir o segundo fator na sessão. O papel de gestor do portal não concede acesso à plataforma.

Para criar dois portais demonstrativos apenas no ambiente local, rode `php artisan db:seed --class=DemoPortalSeeder`, configure os hostnames `norte.publisher.test` e `sul.publisher.test` para o servidor local e crie contas com o comando acima. O seed não cria senhas compartilhadas.

Consulte o [guia de implantação](docs/DEPLOYMENT.md) para o ambiente de testes.

## Redação de rascunhos

No painel, abra **Artigos** para criar ou editar um rascunho e **Classificação** para cadastrar autores, editorias, tags e municípios. O conteúdo de rascunhos já criados é salvo automaticamente quando editado. A prévia exige acesso à matéria. Salve manualmente para persistir alterações de título, metadados e classificação.

O editor aceita links HTTPS, vídeos via ID do YouTube e blocos de imagem, PDF e publicidade com URLs no host do portal ou nos hosts HTTPS configurados em `PUBLISHER_MEDIA_HOSTS` (separados por vírgula). O vídeo é carregado pelo navegador na prévia. Para imagem e PDF use endereços de conteúdo autorizado. Os blocos de publicidade são manuais e identificados. Campanhas gerenciadas seguem no roadmap.

Abra **Histórico e comentários** em um rascunho para comparar versões, restaurar e registrar comentários internos. Use **Pautas** para distribuir tarefas e **Calendário** para consultar prazos e datas previstas de artigos no horário de Maceió.

Em **Fluxo editorial**, envie um artigo com conteúdo para revisão. Gestores podem aprovar, solicitar alterações, publicar, agendar, arquivar e registrar correções de título com nota. A lista de artigos tem busca, filtro por estado e ações de arquivo, lixeira e restauração em lote. Consulte o [guia de implantação](docs/DEPLOYMENT.md) para ligar o cron. A renderização pública segue na Fase 3.

Em **Mídia**, envie JPEG, PNG ou WebP, preencha crédito, licença e texto alternativo, e organize em pastas e tags. O editor usa **Adicionar mídia ou box → Imagem da biblioteca** para inserir uma imagem real de seu portal. O processamento gera WebP e, quando disponível no GD, AVIF.

## Portal de leitura

Cadastre o nome do veículo, como **A Hora Alagoas**, e escolha o tema em **Configurações**. Em **Portal**, gerencie páginas institucionais e o menu. O portal Blade exibe notícias publicadas, busca, autorias, editorias e municípios do domínio atual. Ative `PUBLISHER_PUBLIC_PORTAL=true` no ambiente de testes para habilitar leitura. As páginas de leitura usam noindex por padrão.

Em **Home**, combine notícias recentes, blocos por editoria e notícias fixadas. Reordene por arraste ou pelos botões de posição, salve uma versão, confira a prévia e ative imediatamente ou agende no horário de Maceió. A home omite notícias indisponíveis e evita repetir itens entre blocos.

O portal oferece `/robots.txt`, `/sitemap.xml`, `/sitemap-noticias.xml`, `/sitemap-imagens.xml` e `/rss.xml`. Os metadados usam o primeiro domínio cadastrado como canonical. Em **Portal → Gerenciar redirecionamentos**, cadastre caminhos antigos para destinos públicos internos. Mantenha `PUBLISHER_ALLOW_INDEXING=false` em testes.

O fluxo editorial permite destacar uma notícia publicada como **Última hora** por até 24 horas. O portal oferece compartilhamento por WhatsApp ou e-mail e notícias relacionadas por classificação. A contagem agregada de leituras e o ranking de sete dias ficam disponíveis com `PUBLISHER_COUNT_READS=true`, respeitando DNT e GPC. A inscrição de newsletter aparece somente quando houver um endereço HTTPS configurado.

## Provedores de IA

Gestores podem abrir **IA** para registrar OpenAI, Anthropic, Gemini ou OpenRouter, escolher um modelo compatível com a API do provedor e configurar limites. Uma chave salva fica criptografada. O teste de conexão envia uma frase curta para o serviço selecionado e pode ser cobrado pelo provedor. Cadastre chaves somente pela administração HTTPS.

O painel guarda versões de prompts por tarefa. O consumo reflete tokens e custo somente quando retornados pela API. O limite diário conta solicitações iniciadas, inclusive falhas, no horário de Maceió. Não há reenvio automático ao provedor.

Nos rascunhos, use **Assistente de IA** para gerar uma sugestão de texto com o provedor e o prompt cadastrados. O resultado fica disponível para comparação e revisão. Título, resumo e SEO podem ser aplicados pelo editor enquanto a revisão de origem estiver atual. Os demais resultados textuais podem ser aprovados para uso manual. Use somente material autorizado ao solicitar sugestões.
