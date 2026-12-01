# 0002 — Resolução de portal e permissões

O middleware de portal resolve o domínio exato da requisição em uma consulta que exige tenant ativo. Ele mantém o contexto nos atributos da requisição. Rotas globais de bootstrap e saúde continuam independentes de um domínio provisionado.

Os domínios são gravados em minúsculas e sem ponto final. A operação CLI de criação valida o nome e grava o portal e o domínio na mesma transação. A restrição única evita reutilização de domínio mesmo sob concorrência.

Um usuário global pode ter um papel em cada portal em que participa. A chave estrangeira composta garante que o papel do vínculo pertence ao mesmo portal. Os nomes das permissões são globais e cada papel define seu próprio conjunto de permissões. A verificação de acesso consulta o vínculo atual do usuário e exige um portal ativo.
