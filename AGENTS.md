# AGENTS.md — Instruções permanentes para o Codex

## Missão
Construir a Publisher, um CMS jornalístico independente do WordPress, inspirado nas funcionalidades públicas da Seox Publishers, sem copiar código, marcas ou interfaces proprietárias. Primeiro cliente: A Hora Alagoas (ahoralagoas.com). Repositório de destino: ahoralagoas-sistema/beta.

## Procedimento de trabalho
1. Leia AGENTS.md, ARCHITECTURE.md, ROADMAP.md, STATUS.md e CHANGELOG.md antes de alterar código.
2. Inspecione o repositório e confirme o estado real. Se contiver apenas estes documentos, inicialize a Fase 1. Não procure um projeto inexistente nem exija um ZIP adicional.
3. Escolha a próxima tarefa pendente por dependências; implemente uma fatia funcional completa, com testes.
4. Execute verificações disponíveis; registre comandos, resultados e limitações reais.
5. Atualize STATUS.md, ROADMAP.md e CHANGELOG.md. Registre decisões arquiteturais em docs/adr/.
6. Não declare conclusão sem implementação e evidência. Não substitua recursos reais por interfaces estáticas ou métricas inventadas.
7. Trabalhe na branch disponível ou crie main se o repositório estiver vazio e a operação for autorizada. Não faça deploy, push ou alterações destrutivas sem autorização e credenciais apropriadas.

## Regras técnicas
- Laravel estável suportado, PHP 8.3+ compatível, MySQL 8/MariaDB compatível; Vue 3, TypeScript, Inertia, Tailwind no admin; Blade SSR no portal público.
- Monólito modular com isolamento de tenants desde o primeiro migration. Hospedagem compartilhada deve funcionar com cron, filas de banco e assets compilados; Redis, S3 e CDN opcionais.
- Verifique versões e licenças nos manifests e documentação oficial antes de instalar. Use lockfiles. Não introduza serviços pagos obrigatórios.
- Idioma pt-BR, fuso America/Maceio, BRL; datas armazenadas em UTC, exibidas no fuso configurado.
- Use migrations, policies, validação server-side, transações, índices e testes de integração. Toda consulta, cache, job, arquivo e integração deve respeitar o tenant.
- Não exponha credenciais; .env.example apenas com placeholders; ignore .env e segredos. Use criptografia de credenciais, proteção CSRF/XSS/SSRF, limites de requisição, sanitização de HTML, validação de uploads e auditoria.
- Nunca copie matérias protegidas sem autorização, contorne paywalls ou invente fatos, fontes ou citações. IA e importações devem produzir rascunhos revisáveis por padrão. Respeite licenças, APIs oficiais e privacidade.
- Interfaces acessíveis, responsivas, com estados de erro, vazio e carregamento. Toda ação visível deve funcionar ou indicar dependência indisponível.

## Definição de pronto
Frontend e backend integrados, persistência, autorização, validação, tratamento de erros, testes pertinentes executados, documentação e critérios de aceite verificados. Integrações sem credenciais ficam desativadas e explicitamente pendentes. Não invente resultados de testes.

## Comando inicial
Inicialize o projeto Laravel neste repositório preservando os cinco documentos. Crie README.md, SECURITY.md, .env.example, .gitignore e documentação de instalação. Se faltar uma dependência, registre o bloqueio e faça as etapas independentes possíveis. Comece pela Fase 1 do ROADMAP.md.
