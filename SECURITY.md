# Segurança

A Publisher está em desenvolvimento. A autenticação e o isolamento por portal dependem das próximas tarefas da Fase 1.

## Relato privado

Relate suspeitas de vulnerabilidade diretamente aos mantenedores pelo canal privado acordado com a equipe. Use o relato privado do GitHub quando estiver habilitado no repositório. Inclua a revisão afetada e o impacto observado. Remova credenciais e dados pessoais de exemplos e logs.

## Configuração

Mantenha `.env`, chaves de aplicação e dumps de banco fora do controle de versão. Preserve a chave da aplicação entre instalações e atualizações do mesmo ambiente. Em produção, use `APP_DEBUG=false`, HTTPS, cookies de sessão seguros e a pasta `public/` como raiz do servidor web. Execute as auditorias do Composer e do npm após mudanças de dependências.
