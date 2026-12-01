# 0001 — Base técnica da Publisher

Data: 30/11/2026. Estado: aceito para F1.1.

Usamos o esqueleto oficial do Laravel 13 e Inertia 3 para integrar Vue 3 e TypeScript ao monólito. Vite compila os assets e Tailwind 4 fornece os estilos. Os lockfiles controlam as versões. Laravel, Inertia, Vue, Vite e Tailwind usam MIT. TypeScript usa Apache-2.0.

O Composer resolve dependências para PHP 8.3. A execução local desta entrega usa PHP 8.4. SQLite reduz a preparação do desenvolvimento e dos testes. A configuração mantém PDO MySQL disponível para validar MySQL 8 ou MariaDB antes de produção.

A aplicação usa pt-BR e mantém o relógio de persistência em UTC. A exibição de datas em America/Maceio será aplicada às interfaces que exibirem datas editoriais. As páginas Vue ficam em `resources/js/pages/`, o diretório padrão do adaptador Inertia. O portal editorial usará Blade SSR quando chegar à Fase 3.
