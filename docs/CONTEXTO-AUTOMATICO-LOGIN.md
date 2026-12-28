# Contexto inicial após login

- A autenticação e a troca obrigatória de senha permanecem anteriores à seleção do contexto.
- O login seleciona um contexto completo entre os vínculos efetivamente autorizados pelo catálogo WorkContext.
- O administrador global mantém seu contexto global. Os demais usuários utilizam a última rede/unidade autorizada gravada em user_contexts, se disponível; caso contrário, utilizam a primeira opção válida na ordem do catálogo.
- A estrutura atual de user_contexts registra somente rede/unidade. Função e setor são escolhidos entre opções autorizadas da unidade, na ordem determinística do catálogo; não se promete restaurar exatamente o último setor.
- O modal só abre por ação explícita. A troca manual continua disponível.
- Sem vínculo válido, o acesso operacional permanece bloqueado. A tela informa que é necessário procurar a administração, sem abrir um modal.
- Não há migrations, seeders ou modificações nas regras de autorização. A resolução a cada requisição continua validando o contexto ativo; a revogação durante a sessão não causa troca automática em operações.
