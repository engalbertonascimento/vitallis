# Vitallis — Funções e Permissões

## Operação

1. Abra **Funções e Permissões** no menu. Selecione **Rede → Unidade**. A tabela de funções aparece na mesma tela, com pesquisa, ordenação alfabética, número de permissões padrão e páginas de oito funções. Clique em **Configurar permissões** na linha da função desejada. Cada escolha atualiza a tela por uma consulta GET, sem salvar permissões. As unidades são limitadas ao vínculo administrativo e à rede; as funções vêm da tabela `roles` e são ativas, não excluídas e compatíveis com a unidade (globais, da rede ou da unidade). A função reservada `vitallis-admin` não é configurável. Funções novas aparecem automaticamente.
2. Os três seletores continuam disponíveis na matriz. Trocar a rede limpa a unidade e a função; trocar a unidade limpa a função; escolher outra função carrega suas próprias permissões no modo **Nesta unidade**. Alterações não salvas continuam protegidas pelo aviso de saída do navegador. O botão **Voltar para funções** retorna à central integrada, mantendo a rede, a unidade, a página e a pesquisa. O seletor de função permanece somente na tela de configuração individual.
3. Na matriz, selecione o módulo e, se desejar, a funcionalidade nos dois seletores. “Todas” exibe a lista completa do filtro; quando existe uma única funcionalidade, ela é selecionada automaticamente e o campo fica desabilitado. A pesquisa localiza permissões em todos os módulos; limpar a pesquisa volta ao filtro anterior. Trocar filtros não salva nem descarta os valores do formulário. A lista tem rolagem própria e as ações permanecem fora dela.
4. Em **Nesta unidade**, Herdar remove a exceção; Permitir/Negar registra uma exceção explícita. O resultado apresentado é da função na unidade, não do usuário individual, nem de todas as regras técnicas do módulo. O salvamento é manual e confirmado no modal padrão Vitallis.
5. **Padrão da função** é um modo separado e explicitamente identificado. Um padrão global pode afetar todas as unidades que herdam a função. Gestão local não altera padrão global; escopos de rede/unidade precisam corresponder ao vínculo ativo de administração, e permissões reservadas são preservadas.
6. **Nova função** mantém os escopos original (global, rede, unidade), com validação de acesso no servidor e permissões iniciais organizadas pela mesma matriz.
7. **Usar função como modelo** carrega uma cópia revisável no formulário. Em modo de unidade copia o resultado das permissões da função de origem na mesma unidade; nos padrões e na criação, copia as permissões padrão de funções com escopo compatível (origem global, ou rede/unidade compatível com destino). Não copia exceções individuais, vínculos de usuários, requisitos técnicos nem permissões reservadas. Aplicar o modelo não grava; confira as alterações e salve no modal padrão. Não há vínculo permanente nem propagação de futuras mudanças da função de origem. Na unidade, uma regra já equivalente permanece intacta e uma regra alterada pode usar Herdar quando o padrão da própria função já produz o resultado desejado.
8. O registro de alterações fica em `role_permission_events` (responsável, função, escopo, operação e alterações). Não há rota de edição ou exclusão desse registro.

## Novas funcionalidades

A matriz lê a tabela `permissions` integralmente. Os primeiros segmentos do slug definem módulo e seção; chaves desconhecidas aparecem automaticamente como novas categorias em vez de serem descartadas. `FunctionalPermissionCatalog` fornece somente nomes amigáveis e agrupamento. Não existe concessão automática de acesso a novas funções por renderizar uma aba.

Planeje uma permissão de consulta e uma para cada ação que realmente exista. Registre os slugs no seeder/migration do módulo, de modo idempotente, e use a permissão tanto na interface quanto no servidor (rota, controlador ou serviço). Verifique escopo e pré-requisitos técnicos; nunca trate ocultação de botão como autorização.

As abas do medicamento usam `PharmacyMedication::TABS` e `EDITABLE_TABS`. O seeder `FunctionalPermissionSeeder` registra sua consulta/edição e a matriz passa a mostrá-las sem manutenção manual da view. Uma aba nova também precisa implementar a autorização e a operação no serviço; o seeder não inventa um fluxo de gravação. Execute o seeder no deploy da alteração. As permissões novas de Patrimônio são `assets.view` e `assets.create` (já utilizadas no controlador).

Para as dez abas de medicamento **já existentes**, as 19 permissões adicionais espelham a autorização de consulta de medicamentos uma única vez, inclusive overrides de unidade e usuário, para não bloquear acessos que já funcionavam. São condições adicionais, nunca substituem a autorização técnica, de rede, unidade, situação do registro, CRF ou acesso à Farmácia. Histórico filtra eventos de abas ocultadas e estoque da unidade atual. Futura aba não recebe essa compatibilidade legada. O seeder não altera registros/permissões preexistentes e não restaura concessões removidas.

### Abas internas do prontuário

`PatientRecordTabs::TABS` é o registro compartilhado pelo menu do prontuário e pelo catálogo de permissões. As dez abas ativas aparecem com a nomenclatura do prontuário. Problemas e alergias agrupam seus dois controles independentes, sem alterar a regra de visibilidade (ao menos um dos dois acessos); Cadastro e anexos agrupa a ficha e os dois tipos de documento. Os anexos continuam exigindo seus próprios controles e contexto. Os controles gerais de prontuário e as permissões de ação já existentes continuam válidos. Permissões reservadas não ganham acesso local.

Para acrescentar aba clínica, declare chave, título, permissões de consulta, ações reais e, se for necessário, prefixos no registro; implemente o respectivo Blade e suas guardas no servidor. O seeder funcional registra somente slugs ausentes, sem conceder acesso por padrão; a matriz e o menu passam a reconhecer a nova aba sem alteração das views de configuração. Slugs adicionais no namespace da aba entram no seletor automaticamente; a ausência de uma guarda na rota/serviço jamais deve ser tratada como acesso autorizado. Nova função cadastrada aparece automaticamente na listagem do contexto compatível, sem configuração manual do catálogo.

As opções clínicas planejadas continuam cadastradas e sinalizadas como planejadas; não se implementam fluxos clínicos ainda inexistentes nesta atualização. A ampliação da Jornada para outras unidades/redes permanece sinalizada como planejada, pois o serviço atual limita a consulta à unidade ativa. Funções de administração local mantêm a lista anterior de prefixos editáveis, sem ampliar permissões administrativas.

## Implantação

A reorganização dos seletores não exige novas migrations nem seeders e não modifica os dados existentes. Execute os testes da Central e limpe o cache das views. Os comandos abaixo são necessários apenas para instalações que ainda não receberam a migration e o catálogo funcional anteriores.

Execute os testes isolados antes do banco local. Depois:
```powershell
php artisan migrate --path=database/migrations/2026_12_25_180000_create_role_permission_events_table.php
php artisan db:seed --class=FunctionalPermissionSeeder
php artisan optimize:clear
```

Em instalações novas, `DatabaseSeeder` inclui o catálogo funcional; não execute o seeder completo em uma base existente apenas para atualizar este catálogo (ele pode alterar outras permissões/padrões). Não remova a migration com eventos existentes.

Esta alteração não modifica as telas de configuração operacional das unidades. Os testes de autorização não devem ser executados na base de demonstração; use SQLite `:memory:`.
