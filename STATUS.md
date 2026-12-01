# Status do projeto — Publisher

Data de referência: 01/12/2026 (America/Maceio).
Estado: **Fases 1–3 e F4.1 verificadas. Assistente textual F4.2 disponível no GitHub**.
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

- Recursos de leitura com ranking por acessos registrados, relacionadas por classificação, destaque urgente com expiração, compartilhamento e CTA de newsletter por configuração.

- Painel de IA com configuração e teste explícito de OpenAI, Anthropic, Gemini e OpenRouter, modelos por serviço, chave criptografada, prompts versionados e registro de limites e consumo.

- Assistente textual no rascunho, com sugestões persistidas, comparação, aprovação humana, descarte e aplicação de título, resumo e SEO com histórico de revisão.

## Verificação

| Verificação | Resultado |
|---|---|
| Instalação de produção local | Clone limpo do GitHub em `e4e69b5`, `composer install --no-dev`, `npm ci`, build, 15 migrations, caches de configuração/rotas/views, assets, login, `/up` e resposta 404 para `/.env` |
| `composer validate --strict`, `composer check-platform-reqs` | Aprovados |
| `php artisan migrate --no-interaction` | Dezessete migrations verificadas em SQLite e MariaDB 11.4 |
| `composer test` | 34 testes e 443 asserções em SQLite e MariaDB, incluindo credenciais, isolamento, quotas, contratos dos provedores e revisão de sugestões |
| `vendor/bin/pint --test` | Aprovado |
| `npm run typecheck`, `npm run build` | Aprovados |
| `composer audit`, `npm audit` | Zero avisos de segurança reportados na execução |
| Chromium headless com Playwright | Em 390 px, login, alteração do portal, cadastro de 2FA, logout e novo login com código de recuperação. Cadastro de editoria e criação, reabertura e exclusão de rascunho verificados em 390 px. Edição rich text, autosave e prévia também verificados em 390 px. Comentário, comparação, restauração, pauta e calendário aprovados no Chromium. Aprovação, publicação, correção, arquivo e lixeira em lote aprovados no Chromium. Upload, recorte e prévia responsiva de mídia aprovados. Leitura SSR sem JavaScript, página institucional, menu e busca aprovados. Reordenação, fixação, prévia e ativação da home em 1280 px. Redirecionamento, canonical, noindex, breadcrumbs e 404 aprovados. Ranking e compartilhamento após leitura real aprovados sem JavaScript. A fundação F1.1 foi verificada em 1280 px. Configuração offline de IA, versão de prompt e estado sem provedor do assistente verificados no Chromium em 390 px |

A verificação usou PHP 8.4.28, Node.js 24.22.3 e npm 11.19.1. O Composer resolveu o lockfile com PHP 8.3.0 como plataforma mínima. A execução em PHP 8.3 e as migrations no servidor Hostinger ainda precisam de verificação direta. O PHP local extraído de pacotes Debian emitiu um aviso de metadados da biblioteca PCRE sem falha nas verificações.

## Pendências

- **F4.2 em andamento:** a revisão textual foi entregue. Transcrição e geração de imagens identificadas seguem pendentes.
- Os contratos HTTP foram verificados em testes com respostas controladas. Chamadas reais e faturamento do provedor aguardam credenciais autorizadas.
- Entrega real de recuperação de senha depende do transporte SMTP do ambiente de testes.
- **F4.3–F8.4:** automação, monetização, audiência e distribuição, módulos SaaS e preparação para produção. Cada item segue aberto no [ROADMAP.md](ROADMAP.md).

A branch `main` foi publicada no GitHub. O hPanel exige autenticação. O ambiente de testes na Hostinger aguarda a autorização da conta e a inspeção do site de destino. A saída opcional de áudio não está implementada.
