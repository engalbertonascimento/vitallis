# Tela inicial e salvamento de permissões

Na Central de Funções e Permissões, escolha rede e unidade, depois a função. O botão Tela inicial abre a configuração exclusiva da combinação função/unidade. A lista apresenta páginas reais de entrada autorizadas pelo padrão e pelas exceções da função; não aceita URLs livres. A configuração não concede novas permissões.

No login, na troca manual de contexto e na entrada pelo endereço raiz, o sistema aplica a preferência se o usuário continuar autorizado. O endereço Dashboard também redireciona em navegação HTML quando não está autorizado, escolhendo uma alternativa válida. A prioridade automática é Dashboard, páginas assistenciais e demais páginas disponíveis; os papéis de Farmácia priorizam suas páginas e não usam Dashboard. Exceções individuais, guardas técnicas e módulos habilitados continuam valendo. Quando não há página disponível, exibe-se a tela de contexto sem modal. Demais acessos proibidos e requisições JSON/escrita continuam protegidos.

O salvamento da matriz existente utiliza uma requisição assíncrona após a confirmação. Filtros e rolagem permanecem no mesmo lugar; o servidor devolve a revisão nova e as permissões gravadas. Conflitos e falhas são apresentados sem descartar a edição. Sem JavaScript, o formulário mantém o fluxo normal de envio.

A migration cria apenas a tabela role_unit_home_pages. Nenhuma preferência é criada automaticamente e nenhuma permissão existente é modificada pela migration.
