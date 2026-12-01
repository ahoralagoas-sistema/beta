# Status do projeto — Publisher

Data de referência: 30/11/2026 (America/Maceio).
Estado: **Fases 1 e 2 e etapas F3.1–F3.3 concluídas e validadas para testes**.
Repositório de destino: https://github.com/ahoralagoas-sistema/beta

## Concluído

- Fundação Laravel 13.44.1 e Inertia Laravel 3.8, com Vue 3, TypeScript, Tailwind 4 e Vite 8. Os lockfiles PHP e JavaScript estão disponíveis no checkout.
- Página inicial em pt-BR integrada ao backend e compilada com Vite. As rotas `/` e `/up` são públicas e não oferecem operações de escrita ou funções administrativas.
- Configuração local SQLite e migrations padrão para usuários, recuperação de senha, sessões, cache e filas. A existência das tabelas de identidade do Laravel não habilita login nem recuperação por si só.
- `.env.example`, `.gitignore`, instruções de instalação, política de segurança e ADR da fundação.

- Migrations de tenants, domínios, papéis, permissões e vínculos. Resolução por domínio e verificação de permissões por portal, com provisionamento via CLI.

- Identidade com login e logout, sessão por domínio, recuperação de senha com envio opt-in, 2FA via Fortify, auditoria e limitação de tentativas.
- Painel Vue em pt-BR, contagem real de vínculos, configuração do portal e administração da plataforma segregada. Seed de dois portais marcados como demonstração.

- Cadastro editorial de rascunhos, autores, editorias, tags e municípios. Metadados, datas, classificação e campos personalizados com validação e isolamento por portal.

- Editor TipTap com blocos validados, imagens e PDFs por URL autorizada, incorporação de vídeos do YouTube, publicidade manual, autosave com revisão e prévia privada.

- Histórico de revisões com comparação e restauração, comentários internos, pautas com responsáveis e calendário mensal.

- Fluxo editorial com revisão, aprovação, publicação imediata ou agendada, arquivo, lixeira, correção de título com nota, notificações internas, busca e ações de estado em lote. A rota pública de leitura depende da ativação do portal.

- Biblioteca de mídia privada com envio múltiplo, crédito, licença, texto alternativo, classificação, recorte, WebP/AVIF e uso de mídias do próprio portal em artigos.

- Portal Blade SSR com notícias publicadas, páginas por autor, editoria e município, busca, páginas institucionais, menu e dois temas. Ativação explícita por ambiente e noindex no portal de testes.

- Home com blocos versionados, reordenação, últimas notícias, editorias, fixação, deduplicação, prévia privada e agendamento.

- SEO técnico com canonical, OG, JSON-LD, breadcrumbs, RSS, robots dinâmico, sitemaps, redirecionamentos e 404 do portal.

## Verificação

| Verificação | Resultado |
|---|---|
| `composer install`, `npm ci` | Executados em uma cópia limpa a partir dos lockfiles |
| `composer validate --strict`, `composer check-platform-reqs` | Aprovados |
| `php artisan migrate --no-interaction` | Quatorze migrations verificadas em SQLite e MariaDB 11.4 |
| `composer test` | 28 testes e 332 asserções em SQLite e MariaDB, cobrindo autenticação, 2FA, recuperação, isolamento, permissões e administração |
| `vendor/bin/pint --test` | Aprovado |
| `npm run typecheck`, `npm run build` | Aprovados |
| `composer audit`, `npm audit` | Zero avisos de segurança reportados na execução |
| Chromium headless com Playwright | Em 390 px, login, alteração do portal, cadastro de 2FA, logout e novo login com código de recuperação. Cadastro de editoria e criação, reabertura e exclusão de rascunho verificados em 390 px. Edição rich text, autosave e prévia também verificados em 390 px. Comentário, comparação, restauração, pauta e calendário aprovados no Chromium. Aprovação, publicação, correção, arquivo e lixeira em lote aprovados no Chromium. Upload, recorte e prévia responsiva de mídia aprovados. Leitura SSR sem JavaScript, página institucional, menu e busca aprovados. Reordenação, fixação, prévia e ativação da home em 1280 px. Redirecionamento, canonical, noindex, breadcrumbs e 404 aprovados. A fundação F1.1 foi verificada em 1280 px |

A verificação usou PHP 8.4.28, Node.js 24.22.3 e npm 11.19.1. O Composer resolveu o lockfile com PHP 8.3.0 como plataforma mínima. A execução em PHP 8.3 e as migrations no servidor Hostinger ainda precisam de verificação direta. O PHP local extraído de pacotes Debian emitiu um aviso de metadados da biblioteca PCRE sem falha nas verificações.

## Pendências

- **Próxima etapa, F3.4:** leitura, relacionadas, destaque urgente e distribuição do conteúdo.
- Entrega real de recuperação de senha depende do transporte SMTP do ambiente de testes.
- **F3.4–F8.4:** recursos de audiência, IA e automação, monetização, audiência e distribuição, módulos SaaS e preparação para produção. Cada item segue aberto no [ROADMAP.md](ROADMAP.md).

A branch `main` foi publicada no GitHub. O ambiente de testes na Hostinger aguarda autorização da conta e verificação do destino antes de receber tráfego.
