# Ambiente de testes na Hostinger

Use um site novo ou subdomínio isolado com PHP 8.3+, Composer 2, PDO MySQL, GD com WebP, HTTPS e banco separado. Para um site existente, confira o conteúdo, o backup e a raiz web antes de trocar o deploy. Proteja o ambiente de teste no servidor e use dados de teste.

## Preparar o release

1. Identifique o commit no GitHub. Em uma cópia limpa, execute `composer install`, `composer test`, `npm ci`, `npm run typecheck` e `npm run build`.
2. No servidor, clone ou copie o release para um diretório privado. Inclua `public/build` compilado e copie apenas os artefatos públicos ao configurar a raiz web. A raiz HTTP deve apontar para a pasta `public/` do release. Se o plano restringir a raiz a `public_html`, mantenha a aplicação em diretório separado e revise o ponto de entrada antes de apontar tráfego para ele.
3. Execute `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction` com o PHP selecionado para o site. Garanta escrita em `storage/` e `bootstrap/cache/`.
4. Configure `.env` no diretório privado, com `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` no endereço HTTPS, `SESSION_SECURE_COOKIE=true`, `SESSION_DOMAIN=null` e a conexão do banco de teste. Na primeira instalação, gere `APP_KEY` com `php artisan key:generate`. Preserve a chave nos próximos releases.
5. Após confirmar o banco de destino, execute `php artisan migrate --force`. Provisione o domínio e a primeira conta conforme o [README](../README.md). Mantenha `PUBLISHER_PASSWORD_RESET=false` até configurar e testar a entrega SMTP. Mantenha o domínio de administração da plataforma vazio até provisionar um host dedicado.
6. Rode `php artisan config:cache` e `php artisan view:cache`. Valide HTTPS, `/up`, assets compilados, login, logout, sessão, banco e o bloqueio de rotas em host desconhecido. Mantenha o release anterior para voltar o código em caso de falha.

Alterações posteriores de banco exigem backup verificado e revisão das migrations. Credenciais e arquivos de ambiente ficam no servidor. A mera sincronização do Git para a raiz do site não executa Composer, migrations ou build dos assets.

## Processar o agendamento

No cron da hospedagem, agende `cd /caminho/privado/do/release && /caminho/do/php artisan schedule:run` a cada minuto, usando o PHP e o diretório do release ativo. Confirme `php artisan schedule:list` e programe uma matéria de teste. A tarefa verifica o status, o tenant ativo e o horário em transação antes de publicar.

Para a biblioteca, confira o GD em `composer check-platform-reqs` e WebP em `php -r 'var_export(gd_info());'`. AVIF é gerado automaticamente quando o GD o oferece. Ajuste os limites PHP de upload, POST e memória conforme o uso. O envio aceita até oito imagens com até 5 MB cada e limita dimensões e total de pixels no servidor.

Para o teste da redação junto com a leitura SSR, habilite `PUBLISHER_PUBLIC_PORTAL=true` em um endereço isolado com controle de acesso do servidor. Refaça `php artisan config:cache` após alterar a configuração e confirme que uma conta anônima vê artigos publicados e recebe 404 para rascunhos, mídia inédita e domínios desconhecidos.

Mantenha `PUBLISHER_ALLOW_INDEXING=false` no ambiente de testes. O robots bloqueia rastreadores nesse modo e as páginas incluem noindex. A restrição de acesso do servidor continua necessária para um ambiente privado.
