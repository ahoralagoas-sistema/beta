# 0003 — Configuração de provedores de IA

Cada tenant escolhe modelo, credencial, limite diário de solicitações e limite de tokens na resposta. As APIs HTTPS são definidas no código. O painel permite escolher modelos compatíveis disponíveis nos serviços cadastrados. As chamadas não seguem redirecionamentos.

A chave é criptografada via Laravel e fica ausente das respostas do painel e dos dados flash de validação. Preserve a chave da aplicação na implantação. A configuração e a revisão de prompts são auditadas sem gravar seus valores no log.

A quota é reservada em transação antes da chamada. Solicitações com falha ou interrompidas consomem quota porque o provedor pode ter recebido a chamada. Os números de tokens são mantidos quando fornecidos. Custo em USD é registrado quando o serviço retorna o valor no protocolo de consumo previsto. A integração usa timeout e não repete automaticamente chamadas potencialmente cobradas.
