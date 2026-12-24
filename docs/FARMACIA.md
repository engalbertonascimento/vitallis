# Vitallis — Farmácia e melhorias de vínculos de acesso

Atualização da branch `feature/gestao-usuarios`, a partir de `1b92dc7` (24/12/2026). Este documento descreve a implementação entregue pelas Etapas 01–10 e Ajustes01–05. O resultado de homologação automatizada recebido foi **64 testes / 977 assertions, todos aprovados** (PHP 8.4.29, PHPUnit 12.5.44, SQLite em memória; 13,752 s). A conferência visual e a homologação operacional com usuários distintos permanecem pendentes; não é uma declaração de liberação clínica ou regulatória.

## 1. Atualização em outra instalação

Em ambiente de desenvolvimento/homologação, com a aplicação parada, faça backup verificado do banco e da aplicação antes de atualizar. Preserve a configuração local e não copie o SQLite de outra instalação.

```powershell
Set-Location "C:\Projetos\vitallis"
git fetch origin
git status -sb
# Somente com a árvore limpa e a branch correta:
git switch feature/gestao-usuarios
git pull --ff-only origin feature/gestao-usuarios
& "C:\php84\php.exe" artisan migrate --pretend
& "C:\php84\php.exe" artisan migrate
& "C:\php84\php.exe" artisan db:seed --class=PharmacyPermissionSeeder
& "C:\php84\php.exe" artisan db:seed --class=PharmacyCatalogPermissionSeeder
& "C:\php84\php.exe" artisan optimize:clear
& "C:\php84\php.exe" artisan migrate:status
```

Verifique cada comando e interrompa se falhar. Se a branch ainda não existir localmente, use `git switch --track origin/feature/gestao-usuarios` no lugar de `git switch feature/gestao-usuarios`. Se necessário rode `composer install` com a versão PHP compatível e as dependências do projeto; ajuste o caminho do executável se for diferente. Os seeders dedicados exigem a base de permissões existente (inclusive `dashboard.view`). Não executar `migrate:fresh`, não restaurar base de demonstração, não substituir permissões existentes e não ativar unidades automaticamente. Os seeders da Farmácia também foram adicionados ao `PermissionSeeder`; para atualizar uma instalação existente, prefira os dois dedicados, evitando efeitos de outros seeders.

O pacote Git não contém instaladores de Downloads, arquivos de diagnóstico, SQLite, backups, anexos, dados DEMO, vínculos pessoais ou credenciais. Os dados DEMO gerados no banco local (94 cadastros auxiliares e 30 medicamentos) **não acompanham** o commit.

## 2. Configuração e contexto

1. Em Administração, localize a unidade desejada e suas configurações operacionais (`resources/views/units/settings.blade.php`). Ative **Farmácia** (`unit_settings.has_pharmacy`). Para dispensação, também habilite a configuração `has_medication_dispensing` (dispensação de medicamentos). Salve a configuração da unidade. Ative somente nas unidades autorizadas.
2. Na gestão de usuários, edição do usuário, seção de vínculos de acesso, vincule a função à rede/unidade correta; mantenha demais vínculos intactos. O seletor de contexto utiliza a função, rede, unidade e setor válidos. Farmácia desativada ou unidade/rede inativa impede acesso mesmo quando existe vínculo. Reativar a farmácia não exige recriar vínculos.
3. Em **Funções e Permissões**, confira a matriz efetiva; respeite regras por função, unidade e usuário. O layout dessa tela não foi redesenhado.
4. Para operações técnicas que exigem habilitação, o Farmacêutico(a) deve ter registro profissional CRF ativo, número e UF válidos, datas compatíveis e registro não excluído. Um usuário com vários vínculos não soma as permissões das funções enquanto trabalha em um contexto.
5. Selecione o contexto farmacêutico. O Dashboard original permanece para as demais funções; não existe Dashboard próprio da Farmácia. A primeira tela é **Medicamentos** quando autorizada; alternativas são o primeiro cadastro autorizado, depois a primeira operação autorizada e, sem destino, seleção de contexto. Não há painel redundante nem grupo expansível “Gestão farmacêutica”; apenas **Cadastros** é expansível. Operações não autorizadas ficam ocultas; acesso direto também é protegido.

### Funções padrão (nomes e slugs)

- **Farmacêutico(a)** — `pharmacy-pharmacist`: validação técnica do medicamento, cadastros técnicos, fabricante, recebimento, dispensação, validação de kit, proposta de parâmetros de estoque, consulta e operação segundo a matriz.
- **Auxiliar de farmácia** — `pharmacy-assistant`: preparação de rascunho, fabricante pendente, registro de entrada, preparação de dispensação, contagens, solicitações e montagem/entrega de kits operacionais, conforme autorização.
- **Gestor(a) de farmácia** — `pharmacy-manager`: fornecedores, parâmetros de estoque, reposição, solicitação/autorização de compra, aprovação de inventário, ajuste e transferência e relatórios gerenciais. Não recebe automaticamente permissão de dispensação técnica nem cadastro técnico de medicamentos.

A matriz abaixo é a padrão dos seeders na criação. Não representa concessões individuais de uma instalação existente. Overrides, inativação, contexto, permissões de página e ação, estado do objeto e CRF podem restringir ainda mais. Aprovações independentes exigem outro **usuário**, não apenas outra função do mesmo usuário.

| Permissão (slug) | Nome cadastrado | Auxiliar | Farmacêutico(a) | Gestor(a) |
|---|---|:---:|:---:|:---:|
| `pharmacy.view` | Acessar o painel da farmácia | Sim | Sim | Sim |
| `pharmacy.medications.view` | Consultar medicamentos | Sim | Sim | Sim |
| `pharmacy.medications.draft` | Preparar cadastro de medicamentos para validação | Sim | — | — |
| `pharmacy.medications.manage` | Configurar e validar medicamentos | — | Sim | — |
| `pharmacy.catalog.view` | Consultar cadastros auxiliares farmacêuticos | Sim | Sim | Sim |
| `pharmacy.catalog.technical.manage` | Configurar princípios ativos, classes, vias, frequências e unidades de medida | — | Sim | — |
| `pharmacy.manufacturers.manage` | Cadastrar fabricantes | Sim | — | — |
| `pharmacy.manufacturers.validate` | Validar fabricantes tecnicamente | — | Sim | — |
| `pharmacy.prescribing.configure` | Configurar parâmetros de prescrição | — | Sim | — |
| `pharmacy.safety.configure` | Configurar interações, contraindicações e alertas | — | Sim | — |
| `pharmacy.controlled.support` | Apoiar controle de medicamentos especiais sob supervisão | Sim | — | — |
| `pharmacy.controlled.manage` | Gerenciar controle técnico de medicamentos especiais | — | Sim | — |
| `pharmacy.stock.view` | Consultar estoque farmacêutico | Sim | Sim | Sim |
| `pharmacy.stock.parameters.manage` | Definir parâmetros de reposição de estoque | — | — | Sim |
| `pharmacy.stock.parameters.propose` | Propor parâmetros de estoque | — | Sim | — |
| `pharmacy.entries.create` | Registrar entrada de medicamentos | Sim | — | — |
| `pharmacy.entries.validate` | Conferir tecnicamente recebimentos | — | Sim | — |
| `pharmacy.movements.view` | Consultar movimentações farmacêuticas | Sim | Sim | Sim |
| `pharmacy.movements.create` | Registrar movimentações de estoque farmacêutico | Sim | Sim | — |
| `pharmacy.lots.view` | Consultar lotes e validades | Sim | Sim | Sim |
| `pharmacy.lots.manage` | Controlar lotes e validades | Sim | Sim | — |
| `pharmacy.dispensing.view` | Consultar dispensações | Sim | Sim | Sim |
| `pharmacy.dispensing.assist` | Apoiar dispensação sob supervisão | Sim | — | — |
| `pharmacy.dispensing.execute` | Validar e realizar dispensação | — | Sim | — |
| `pharmacy.kits.view` | Consultar kits farmacêuticos | Sim | Sim | Sim |
| `pharmacy.kits.assemble` | Montar kits farmacêuticos | Sim | — | — |
| `pharmacy.kits.validate` | Validar kits farmacêuticos | — | Sim | — |
| `pharmacy.inventory.view` | Consultar inventários farmacêuticos | Sim | Sim | Sim |
| `pharmacy.inventory.count` | Realizar contagem de inventário | Sim | Sim | — |
| `pharmacy.inventory.submit` | Enviar contagem de inventário para aprovação | Sim | Sim | — |
| `pharmacy.inventory.approve` | Aprovar inventários farmacêuticos | — | — | Sim |
| `pharmacy.replenishment.view` | Consultar solicitações de reposição | Sim | Sim | Sim |
| `pharmacy.replenishment.request` | Solicitar reposição farmacêutica | Sim | Sim | — |
| `pharmacy.replenishment.manage` | Gerenciar necessidades de reposição | — | — | Sim |
| `pharmacy.transfers.view` | Consultar transferências farmacêuticas | Sim | Sim | Sim |
| `pharmacy.transfers.request` | Solicitar transferência farmacêutica | Sim | Sim | — |
| `pharmacy.transfers.approve` | Aprovar transferências farmacêuticas | — | — | Sim |
| `pharmacy.adjustments.view` | Consultar ajustes de estoque farmacêutico | Sim | Sim | Sim |
| `pharmacy.adjustments.request` | Solicitar ajuste de estoque farmacêutico | Sim | Sim | — |
| `pharmacy.adjustments.approve` | Aprovar ajustes de estoque farmacêutico | — | — | Sim |
| `pharmacy.purchases.view` | Consultar solicitações de compra de medicamentos | — | — | Sim |
| `pharmacy.purchases.request` | Solicitar compra de medicamentos | — | — | Sim |
| `pharmacy.reports.operational` | Consultar relatórios operacionais da farmácia | Sim | Sim | Sim |
| `pharmacy.reports.management` | Consultar indicadores gerenciais da farmácia | — | Sim | Sim |
| `pharmacy.suppliers.manage` | Gerenciar fornecedores farmacêuticos | — | — | Sim |
| `dashboard.view` | Permissão padrão do painel (oculto nos contextos farmacêuticos) | Sim | Sim | Sim |


## 3. Menu lateral e cadastros auxiliares

A seção **Farmácia** usa o menu lateral original, com setas discretas em Cadastros. As opções são condicionadas pelo acesso efetivo. **Medicamentos** e o grupo **Cadastros** aparecem conforme suas permissões; as dez páginas operacionais aparecem como links independentes. Não há recurso futuro apresentado como botão bloqueado.

Em **Cadastros**, os nove itens são:

| Menu | Identificador | Manutenção |
|---|---|---|
| Princípios ativos | `principios-ativos` | `pharmacy.catalog.technical.manage` |
| Fabricantes | `fabricantes` | `pharmacy.manufacturers.manage / manufacturers.validate` |
| Fornecedores | `fornecedores` | `pharmacy.suppliers.manage` |
| Categorias | `categorias` | `pharmacy.catalog.technical.manage` |
| Classes terapêuticas | `classes-terapeuticas` | `pharmacy.catalog.technical.manage` |
| Unidades de medida | `unidades-de-medida` | `pharmacy.catalog.technical.manage` |
| Formas farmacêuticas | `formas-farmaceuticas` | `pharmacy.catalog.technical.manage` |
| Vias de administração | `vias-de-administracao` | `pharmacy.catalog.technical.manage` |
| Frequências de dosagem | `frequencias` | `pharmacy.catalog.technical.manage` |


Em cada cadastro: **Novo cadastro** abre formulário; informe Nome, Código/sigla (obrigatório para unidade de medida), descrição e, conforme tipo, identificação, e-mail e telefone. Use **Salvar cadastro** ou **Cancelar**. Na lista, **Pesquisar**, **Situação**, **Filtrar**, **Limpar**, **Visualizar** e **Editar** quando permitido. O acesso em leitura mostra dados e **Histórico de alterações**; **Voltar** retorna à lista. As ações de situação são **Validar**, **Inativar**, **Reativar**, conforme o registro e a permissão. Confirme no modal do Vitallis. A lista tem busca e paginação (8 registros); não depende de outra rede. Fabricantes criados pelo auxiliar ficam aguardando validação técnica; somente fabricantes ativos são selecionáveis no medicamento. Fornecedores são mantidos por quem possui `pharmacy.suppliers.manage`; não significam que exista uma compra ou lote efetivamente recebido. Demais catálogos usam `pharmacy.catalog.technical.manage`. Cadastros inativos ficam preservados no histórico.

## 4. Medicamentos

**Medicamentos** → **Novo medicamento** (na parte superior, se autorizado). Na lista: **Pesquisar** (Nome, nome comercial ou código), **Situação**, **Por página** (4, 6, 8, 12 ou 16), **Filtrar**, **Limpar**, **Visualizar**, **Anterior**, **Próxima**. A quantidade inicial adapta-se ao espaço do navegador; há rolagem interna da tabela. Em telas estreitas a página pode rolar.

Todas as seções autorizadas podem ser preenchidas antes do primeiro salvamento; o **Histórico** depende de registro existente. Em consulta/edição, as abas visíveis sem autorização de edição aparecem como **Somente leitura**. Não se salvam informações automaticamente ao mudar de aba; campos modificados são enviados juntos, de forma transacional, e erros indicam a aba correspondente.

| Aba | Campos e objetivo | Permissão de edição (prefixo pharmacy.) |
|---|---|---|
| Identificação | Nome principal, Nome comercial, Código interno, Código externo, Apresentação, Categoria, Classe terapêutica, Forma farmacêutica, Unidade de estoque, Quantidade por apresentação. | medications.draft ou medications.manage + catalog.view |
| Configurações | Padronizado, Habilitar para futura prescrição, Exige prescrição, Controle de lote, Controle de validade, Permite fracionamento, Exige vínculo com paciente, Alta vigilância, Antimicrobiano, Controle especial, Exige fabricante identificado, Permite dispensação por setor; campos condicionais Classificação informada, Fonte técnica vigente e Justificativa de alta vigilância. | medications.manage + controlled.manage |
| Composição | Múltiplos princípios ativos, concentração e unidade; vínculos cadastrados. | medications.draft ou medications.manage + catalog.view |
| Prescrição | Vias permitidas, Frequências permitidas, Unidade dos limites de dose, Limite mínimo/máximo de dose, Intervalo mínimo/máximo (minutos), Posologia de referência, Orientações de administração, Fonte técnica. | medications.manage + prescribing.configure + catalog.view |
| Segurança | Situação da revisão técnica, Avaliação de interações, Avaliação de contraindicações, Nível de alerta interno, Interações registradas, Contraindicações registradas, Alertas técnicos, Fonte técnica. | medications.manage + safety.configure |
| Estoque | Estoque mínimo, Estoque máximo, Ponto de reposição, Prazo de reposição (dias), Conservação, Temperatura mínima/máxima (°C), Referência / orientação de conservação. Parâmetros aprovados e proposta pendente. | stock.parameters.manage ou stock.parameters.propose |
| Fabricantes | Fabricantes validados, registro e código de barras quando informado. | medications.draft ou medications.manage + catalog.view |
| Produtos associados | Vínculos cadastrais com outros medicamentos, não confundir com kits. | medications.manage |
| Fiscal | NCM, CST, CFOP, Observações fiscais. | medications.manage |
| Histórico | Histórico de alterações, responsáveis e versões; somente leitura. | medications.view (escopo da ficha) |

Nas abas de listas repetíveis, os botões literais são **+ Adicionar princípio ativo**, **+ Adicionar fabricante**, **+ Adicionar produto associado** e **Remover**, conforme a aba e o acesso.

O botão **Salvar rascunho** registra o rascunho; **Salvar alterações** é usado em registros editáveis que não estão em rascunho. Para quem pode criar mas não validar: **Enviar para validação**. Para quem tem autorização técnica e CRF válido: **Salvar e validar**. Depois da validação, o medicamento fica **Ativo**. O fluxo contempla **Rascunho**, **Aguardando validação**, **Ativo**, **Inativo**. Um gestor pode aprovar os parâmetros de estoque da unidade sem ganhar edição clínica. Com proposta pendente, **Aprovar proposta pendente**. O farmacêutico autorizado pode usar **Devolver ao rascunho**, **Reabrir para revisão** ou **Inativar**, conforme a situação, informando **Motivo**. **Cancelar** e **Voltar à lista** preservam o padrão de aviso de alterações não salvas.

Para habilitar a prescrição estruturada, o medicamento deve estar ativo, validado, com **Habilitar para futura prescrição** habilitado (texto atual da interface), unidade de estoque ativa e compatível, composição, apresentações e referências conforme a validação. Para a ativação com prescribable, o serviço exige vias/frequências, fonte técnica de prescrição e situação de segurança revisada. Não cadastre informação clínica fictícia em ambiente real. A unidade de estoque identifica a quantidade total da autorização: não calcular quantidade usando a dose automaticamente.

## 5. Operações: menus e botões literais

Todas as operações indicadas abaixo exigem o contexto ativo e as respectivas permissões efetivas. Em cada página operacional, a lista tem **Pesquisar**, **Situação**, **Filtrar**, **Limpar**, **Registros e histórico**; as solicitações aparecem em registros expansíveis com o número, situação e responsável. Formulários têm **Motivo / referência** ou **Justificativa**, botões **Cancelar** e confirmação padrão. Ações de criação têm o mesmo nome no topo e no botão de submissão. Em **Aprovações**, abra o registro pendente e use a ação de aprovação ou **Rejeitar solicitação** quando disponível; após a aprovação o botão deixa de existir para aquele estado. O motivo e o responsável ficam registrados.

| Menu | Botão | Ação técnica | Permissão de operação |
|---|---|---|---|
| Estoque e lotes | Vincular ao estoque | `link` | `pharmacy.stock.parameters.manage` |
| Estoque e lotes | Identificar saldo anterior por lote | `reconcile` | `pharmacy.stock.parameters.manage` |
| Recebimentos | Registrar entrada para conferência | `receipt` | `pharmacy.entries.create` |
| Recebimentos | Conferir e efetivar entrada | `receipt_approve` | `pharmacy.entries.validate` |
| Reposição | Solicitar reposição | `replenish` | `pharmacy.replenishment.request` |
| Reposição | Aprovar reposição | `replenish_approve` | `pharmacy.replenishment.manage` |
| Compras | Solicitar compra | `purchase` | `pharmacy.purchases.request` |
| Compras | Autorizar pedido de compra | `purchase_approve` | `pharmacy.purchases.request` |
| Transferências | Solicitar transferência | `transfer` | `pharmacy.transfers.request` |
| Transferências | Autorizar e expedir | `transfer_approve` | `pharmacy.transfers.approve` |
| Transferências | Conferir recebimento da transferência | `transfer_receive` | `pharmacy.entries.validate` |
| Dispensação e devoluções | Preparar dispensação | `dispense` | `pharmacy.dispensing.assist` |
| Dispensação e devoluções | Validar e dispensar | `dispense_direct` | `pharmacy.dispensing.execute` |
| Dispensação e devoluções | Validar e efetivar dispensação | `dispense_approve` | `pharmacy.dispensing.execute` |
| Dispensação e devoluções | Registrar devolução em quarentena | `return` | `pharmacy.dispensing.execute` |
| Inventário e ajustes | Registrar contagem por lote | `inventory` | `pharmacy.inventory.count` |
| Inventário e ajustes | Enviar contagem | `inventory_submit` | `pharmacy.inventory.submit` |
| Inventário e ajustes | Aprovar e ajustar saldo | `inventory_approve` | `pharmacy.inventory.approve` |
| Inventário e ajustes | Solicitar ajuste por lote | `adjust` | `pharmacy.adjustments.request` |
| Inventário e ajustes | Aprovar ajuste | `adjust_approve` | `pharmacy.adjustments.approve` |
| Kits | Cadastrar composição de kit | `kit` | `pharmacy.kits.assemble` |
| Kits | Validar composição | `kit_approve` | `pharmacy.kits.validate` |
| Kits | Montar e entregar kit | `kit_issue` | `pharmacy.kits.assemble` |
| Estoque e lotes | Saída não assistencial | `issue` | `pharmacy.movements.create` |
| Aprovações | Rejeitar solicitação | `reject` | Permissão de aprovação do tipo; ver seção 5.7 |

Permissões de página (uma das listadas, além de `pharmacy.view`):

- **Estoque e lotes** (`estoque`): `pharmacy.stock.view`, `pharmacy.lots.view`, `pharmacy.movements.view`.
- **Recebimentos** (`recebimentos`): `pharmacy.stock.view`, `pharmacy.entries.create`, `pharmacy.entries.validate`.
- **Reposição** (`reposicao`): `pharmacy.replenishment.view`.
- **Compras** (`compras`): `pharmacy.purchases.view`.
- **Transferências** (`transferencias`): `pharmacy.transfers.view`.
- **Dispensação e devoluções** (`dispensacao`): `pharmacy.dispensing.view`.
- **Inventário e ajustes** (`inventario`): `pharmacy.inventory.view`, `pharmacy.adjustments.view`.
- **Kits** (`kits`): `pharmacy.kits.view`.
- **Aprovações** (`aprovacoes`): `pharmacy.entries.validate`, `pharmacy.inventory.approve`, `pharmacy.adjustments.approve`, `pharmacy.transfers.approve`, `pharmacy.replenishment.manage`, `pharmacy.purchases.request`, `pharmacy.kits.validate`, `pharmacy.dispensing.execute`.
- **Relatórios** (`relatorios`): `pharmacy.reports.operational`, `pharmacy.reports.management`.


### 5.1 Estoque e lotes / Recebimentos

1. Cadastre e valide o medicamento e a unidade de estoque. Gestor abre **Estoque e lotes** → **Vincular ao estoque**. Se há material correspondente no almoxarifado, indique **ID do material existente (opcional)** após conferência; se não há correspondência, deixar vazio cria um material exclusivo. O vínculo é único e não admite material com estoque ou movimentos em outras redes nem unidade incompatível. O saldo oficial continua `warehouse_stocks`; o detalhamento por lote é complementar. Itens vinculados deixam de ter movimentação direta pelo almoxarifado.
2. Havendo saldo anterior, use **Identificar saldo anterior por lote**; informe **Medicamento vinculado**, **Quantidade**, **Lote**, **Validade**, **Motivo / referência**. Não aumenta o saldo total. Saldo ausente de conciliação bloqueia movimentação. Confira os cartões **Saldo oficial por medicamento**, **Lotes e validades** e coluna **Disponível válido**.
3. Auxiliar abre **Recebimentos** → **Registrar entrada para conferência**. Informe medicamento vinculado, quantidade, lote, validade e, opcionalmente, **Pedido de compra (opcional)**. O registro fica pendente; ainda não houve entrada de estoque.
4. Outro usuário habilitado como Farmacêutico(a) abre **Recebimentos** ou **Aprovações** → registro → **Conferir e efetivar entrada**. Após confirmação técnica, baixa/entrada no saldo e lote é única e auditada. Validade expirada ou divergência impede entrada comum. Uma compra autorizada não pode receber quantidade acima do pedido.
5. **Saída não assistencial**, em **Estoque e lotes**, exige lote, quantidade e motivo/destino. Não serve para dispensar ao paciente ou contornar prescrição; itens com exigência de prescrição, vínculo com paciente ou controle especial são bloqueados nessa ação. Lotes vencidos não são disponíveis para uso assistencial, e os próximos do vencimento (30 dias) são destacados.

### 5.2 Reposição / Compras

1. Configure **Estoque mínimo**, **Estoque máximo**, **Ponto de reposição**, **Prazo de reposição (dias)** na aba Estoque do medicamento, aprovada por unidade.
2. Em **Reposição**, consulte **Reposição sugerida pelos parâmetros aprovados**. Auxiliar/farmacêutico usa **Solicitar reposição** (medicamento, quantidade e motivo). O gestor abre registro e usa **Aprovar reposição**.
3. Em **Compras**, gestor abre **Solicitar compra**: medicamento vinculado, quantidade, **Fornecedor**, **Reposição aprovada (opcional)**, motivo. Um segundo gestor autorizado usa **Autorizar pedido de compra**. A compra autorizada aparece como referência em Recebimentos; entrada só ocorre após a conferência técnica. Pode receber parcialmente, limitada ao total autorizado.
4. Trata-se de solicitação e autorização interna de compra, não de cotação, pedido enviado ao fornecedor, integração fiscal, nota fiscal, financeiro ou pagamento. Não há geração automática de estoque/compra ao cadastrar medicamento ou fornecedor.

### 5.3 Transferências

1. Abra **Transferências** → **Solicitar transferência**, escolha **Lote**, **Quantidade**, **Unidade de destino** da mesma rede com Farmácia ativa, motivo.
2. Outro usuário com autorização de gestão usa **Autorizar e expedir**. O saldo da origem é reduzido e o registro fica **Em trânsito**.
3. Farmacêutico habilitado seleciona contexto da unidade de destino, abre **Transferências** e usa **Conferir recebimento da transferência**. Somente após isso o lote é incorporado ao estoque do destino. A validade é preservada; lote vencido não fica disponível para dispensar.

### 5.4 Prescrição / Dispensação e devoluções

1. Na lista de atendimento, profissional responsável abre o prontuário do paciente durante atendimento em andamento, aba **Prescrições** → **Nova Prescrição**. Se a unidade tiver farmácia e dispensação habilitadas, e houver medicamento ativo/validado habilitado para prescrição, aparecem **Medicamento do catálogo (dispensação)** e **Quantidade total autorizada**.
2. Escolha o medicamento estruturado, informe explicitamente a quantidade total na unidade exibida e complete a orientação clínica existente (dose, via, frequência, duração, instruções). A opção **Prescrição externa / texto livre** mantém o fluxo anterior, sem autorização automática de dispensação. Para mais itens use **+ Adicionar medicamento**; ao finalizar use **Registrar Prescrição**. A quantidade e a unidade autorizadas aparecem no histórico e impressão. A seleção vincula o ID e o servidor grava o nome/apresentação oficiais; não é uma calculadora de dose, não substitui o juízo do prescritor e não aplica automaticamente as configurações de dose e via do catálogo.
3. Farmácia → **Dispensação e devoluções** → leia **Prescrições autorizadas na unidade** (paciente, item, orientação, quantidade autorizada e restante); pesquise se necessário. Registros antigos sem vínculo estruturado não permitem baixa automática.
4. Auxiliar autorizado usa **Preparar dispensação**, seleciona **Item da prescrição**, **Lote**, **Quantidade** e motivo; o farmacêutico autorizado abre a pendência e usa **Validar e efetivar dispensação**. Alternativamente, farmacêutico com CRF válido usa **Validar e dispensar** diretamente.
5. Marque a confirmação literal “Conferi identificação, prescrição, quantidade e alertas clínicos.” apenas após conferência profissional. O serviço confere a correspondência do lote/medicamento/unidade, validade, saldo e total já entregue. Admite entregas parciais por lote, sem superar o total explicitamente autorizado, inclusive com repetição de requisição.
6. Em devoluções, farmacêutico usa **Registrar devolução em quarentena**, escolhe **Entrega anterior**, informa quantidade e motivo e confirma a separação física em quarentena. Não retorna automaticamente ao saldo disponível e não reabre o limite autorizado. Não existe fluxo de reintegração, descarte sanitário ou exceção clínica de alergia nesta entrega.
7. Não foi implementado bloqueio automático por princípio ativo/alergia, substituição clínica, prescrição de controlados com requisitos específicos ou autorização para exceções. A conferência clínica permanece obrigatória; não liberar uso clínico real antes de avaliar esses requisitos com os responsáveis.

### 5.5 Inventário e ajustes

- **Inventário e ajustes** → **Registrar contagem por lote**: selecione lote e **Quantidade física final** (zero é permitido), motivo. A contagem não muda o saldo.
- Autor da contagem abre registro e escolhe **Enviar contagem**. Gestor autorizado distinto usa **Aprovar e ajustar saldo**. Se o lote mudou desde a contagem, o sistema exige nova contagem.
- **Solicitar ajuste por lote**: lote, quantidade física final, motivo. Outro gestor usa **Aprovar ajuste**; somente a diferença é aplicada, sem saldo negativo. Os registros são versionados. Não é inventário em massa com reconciliação automática de toda a unidade.

### 5.6 Kits

- **Kits** → **Cadastrar composição de kit**: **Nome do kit**, até 8 medicamentos vinculados como **Componente** e **Quantidade por kit**; informar motivo. Farmacêutico habilitado distinto usa **Validar composição**.
- Auxiliar autorizado abre composição aprovada e usa **Montar e entregar kit**: **Número de kits** inteiros (1–100) e justificativa/destino. O saldo dos componentes muda atomicamente, priorizando lotes válidos de menor validade (FEFO); se faltar componente, nada é baixado.
- A montagem e entrega são uma operação única; não existe saldo autônomo de kit acabado. Kits operacionais não substituem dispensação vinculada ao paciente, e medicamentos que exigem prescrição/vínculo/controle especial são bloqueados nessa saída.

### 5.7 Aprovações / Relatórios

**Aprovações** agrupa registros pendentes de acordo com a permissão efetiva do usuário: recebimento, reposição, compra, transferência, dispensação, inventário/ajuste e kit. Ações de aprovação dependem do estado, da unidade, do usuário e (quando aplicável) CRF. **Rejeitar solicitação** requer a permissão de aprovação correspondente ao tipo e justificativa; não exclui o histórico. Transferências em trânsito são recebidas no contexto de destino.

**Relatórios** exibe consultas paginadas de saldos/lotes (permissões próprias), sugestões de reposição, operações e auditoria de acordo com o escopo. **Auditoria de operações** registra data, ação, usuário e registro. Relatórios são consultas internas; não há exportação fiscal/regulatória nem painel redundante.

## 6. Melhorias de interface e vínculos de acesso

- No cadastro/edição de usuários, os **Vínculos de acesso** passaram a ter pesquisa/filtros por função, rede e unidade, e paginação de cinco vínculos por página. Os vínculos permanecem no formulário original, sem alterar permissões ou dados na navegação; revisar os vínculos e salvar pelo fluxo existente.
- Ajustes do contexto: seleção de função/rede/unidade/setor, bloqueio de contexto de Farmácia inativa, retorno a tela autorizada sem ciclo de redirecionamento. Dashboard original preservado para outros perfis.
- Menu de Administração refinado com setas discretas em grupos expansíveis, em vez de símbolos de emoji. Farmácia apenas com **Cadastros** expansível.
- Listagens compactas, pesquisa, paginação, placeholders e indicações de campo/estado; ações sem acesso ficam ocultas, visualização somente leitura quando cabível. Modais e alertas Vitallis em vez de diálogos nativos; confirmação, feedback de erro/sucesso, aviso de descarte e manutenção dos dados nas abas de cadastro. Alvo visual 1366 × 768; ainda falta inspeção prática de cada tela nessa resolução.
- Não alteramos a matriz personalizada existente durante a instalação operacional, nem o prontuário além da integração de prescrição necessária. Não houve alteração no fluxo de desfecho, exames ou alergias nesta entrega.

## 7. Arquitetura, migrations e serviços

| Migration | Tabelas |
|---|---|
| `2026_12_24_190000_create_catalog_reference_tables.php` | `catalog_reference_entries`, `catalog_reference_events` |
| `2026_12_24_200000_create_pharmacy_medication_tables.php` | `pharmacy_medications`, `pharmacy_medication_references`, `pharmacy_medication_associations`, `pharmacy_medication_unit_parameters`, `pharmacy_medication_events` |
| `2026_12_24_220000_create_pharmacy_operations_tables.php` | `pharmacy_operational_lock`, `pharmacy_warehouse_links`, `pharmacy_lots`, `pharmacy_operations`, `pharmacy_operation_events`, `pharmacy_dispensation_items`; adiciona `pharmacy_medication_id`, `authorized_quantity`, `authorized_unit` a `medical_prescription_items` |

Reuso: `unit_settings`, `roles`, `permissions`, `permission_role`, `role_user`, overrides, `professional_registrations`, rede/unidade, prescrições atuais, `warehouse_items`, `warehouse_stocks`, `warehouse_movements`. Os cadastros são por rede, parâmetros e lotes por unidade e operações pelo escopo de trabalho. `PharmacyAccess` e `RequirePharmacyAccess` controlam RBAC e módulo ativo; `PharmacyNavigation` direciona o contexto; `PharmacyCatalog` e `PharmacyMedication` validam referências, versões e conjunto de abas; `PharmacyOperations` processa as operações e auditagens. Controladores da família `Pharmacy*` e views em `resources/views/pharmacy/`. `MedicalPrescriptionController` e `MedicalPrescriptionItem` gravam o vínculo/quantidade; as views de prontuário e impressão apresentam os valores. `WarehouseController` e `WarehouseInventoryController` impedem a duplicação da movimentação de materiais vinculados ao módulo.

Operações de escrita usam transações, versões e uma atualização da linha única de `pharmacy_operational_lock` antes das leituras relevantes; no SQLite isso serializa escritores. Quantidades de lote são inteiros em milésimos; o saldo oficial usa decimal. UUID de requisição em `pharmacy_operation_events` protege contra repetição. Links de materiais, lotes, registros, entrega e devolução são auditados; não há exclusão física no fluxo. Não há garantia de concorrência contra scripts externos que escrevam diretamente nas tabelas sem observar a trava. A migration operacional recusa rollback destrutivo quando há eventos ou itens de prescrição vinculados; rollback de dados exige avaliação e backup consistente, não apagar registros de produção.

### Rotas

- `pharmacy.index`: entrada redireciona à primeira tela autorizada.
- `pharmacy.catalog.index/create/store/edit/update/status/history`, prefixo `/farmacia/cadastros/{kind}`.
- `pharmacy.medications.index/create/store/show/update/transition/stock`, prefixo `/farmacia/medicamentos`; edição conjunta pela aba técnica `conjunto`.
- `pharmacy.operations.index`: GET `/farmacia/operacoes/{section}`.
- `pharmacy.operations.store`: POST `/farmacia/operacoes/{section}/{action}`.
- `medical-prescriptions.store`: rota anterior da prescrição, preservada. A nova autorização é incorporada ao item, sem gerar estoque automaticamente.

As rotas farmacêuticas exigem autenticação, contexto ativo e `pharmacy.view`, além das permissões efetivas de seção/ação. `ResolveWorkContext` está registrado globalmente no grupo web.

## 8. Testes e homologação

```powershell
& { Set-Location "C:\Projetos\vitallis"; $env:APP_ENV="testing"; $env:DB_CONNECTION="sqlite"; $env:DB_DATABASE=":memory:"; $env:DB_URL=""; try { & "C:\php84\php.exe" vendor/bin/phpunit --testdox } finally { Remove-Item Env:APP_ENV,Env:DB_CONNECTION,Env:DB_DATABASE,Env:DB_URL -ErrorAction SilentlyContinue } }
```

Resultado local observado antes do commit: **64 testes, 977 assertions**. As 5 classes farmacêuticas somaram 26 testes e 770 assertions, incluindo matriz, overrides, unidade inativa, navegação, catálogo, validações técnicas, salvamento conjunto, contexto, permissão negada, recebimento/compra/inventário, idempotência, prescrição/dispensação/devolução, kits e transferência, concorrência SQLite. Outros testes cobriram prontuário, documentos, jornada, desfecho, condições, evolução e gestão de usuários. Não é garantia de cobertura de todos os caminhos.

Checklist de homologação prática pendente antes de uso real:

- [ ] Tela em 1366 × 768; filtros, paginação, placeholders, estados vazios, mensagens, modais, cancelamento e leitura apenas.
- [ ] Testar cada função individualmente, overrides negativos e tentativa direta de URL; alternância de contexto e unidade desativada.
- [ ] Dados fictícios: validar catálogos/medicamento, aprovar parâmetros, vincular estoque, conciliar saldo anterior, receber lote, transferir, testar lote vencido.
- [ ] Reposição → compra → recebimento parcial e integral, impedir excesso e aprovação própria.
- [ ] Prescrição de teste com quantidade explícita → dispensações parciais; tentar exceder e repetir; devolver em quarentena.
- [ ] Inventário e ajuste desatualizados, montagem de kit sem saldo e auditorias.
- [ ] Avaliar requisitos assistenciais (alergias, controlados, prescrição, rastreabilidade/regulação e regras locais) com responsáveis técnicos.

## 9. Inventário de arquivos desta atualização

O script de Git gera abaixo a lista real de caminhos selecionados no repositório local a partir do commit base, antes de indexar. O conteúdo de SQLite, backups, credenciais, arquivos de testes temporários, anexos ou diagnósticos não é incluído.

- `app/Http/Controllers/MedicalPrescriptionController.php`
- `app/Http/Controllers/PharmacyCatalogController.php`
- `app/Http/Controllers/PharmacyController.php`
- `app/Http/Controllers/PharmacyMedicationController.php`
- `app/Http/Controllers/PharmacyOperationsController.php`
- `app/Http/Controllers/RolePermissionController.php`
- `app/Http/Controllers/UserContextController.php`
- `app/Http/Controllers/UserController.php`
- `app/Http/Controllers/WarehouseController.php`
- `app/Http/Controllers/WarehouseInventoryController.php`
- `app/Http/Middleware/RequirePharmacyAccess.php`
- `app/Http/Middleware/ResolveWorkContext.php`
- `app/Models/MedicalPrescriptionItem.php`
- `app/Models/User.php`
- `app/Services/PharmacyAccess.php`
- `app/Services/PharmacyCatalog.php`
- `app/Services/PharmacyDashboard.php`
- `app/Services/PharmacyMedication.php`
- `app/Services/PharmacyNavigation.php`
- `app/Services/PharmacyOperations.php`
- `app/Services/WorkContext.php`
- `database/migrations/2026_12_24_190000_create_catalog_reference_tables.php`
- `database/migrations/2026_12_24_200000_create_pharmacy_medication_tables.php`
- `database/migrations/2026_12_24_220000_create_pharmacy_operations_tables.php`
- `database/seeders/PermissionSeeder.php`
- `database/seeders/PharmacyCatalogPermissionSeeder.php`
- `database/seeders/PharmacyPermissionSeeder.php`
- `docs/FARMACIA.md`
- `resources/views/dashboard.blade.php`
- `resources/views/partials/sidebar.blade.php`
- `resources/views/patients/record/prescriptions.blade.php`
- `resources/views/pharmacy/catalog/form.blade.php`
- `resources/views/pharmacy/catalog/history.blade.php`
- `resources/views/pharmacy/catalog/index.blade.php`
- `resources/views/pharmacy/interaction.blade.php`
- `resources/views/pharmacy/medications/field.blade.php`
- `resources/views/pharmacy/medications/fields.blade.php`
- `resources/views/pharmacy/medications/form.blade.php`
- `resources/views/pharmacy/medications/history.blade.php`
- `resources/views/pharmacy/medications/index.blade.php`
- `resources/views/pharmacy/medications/repeat.blade.php`
- `resources/views/pharmacy/medications/row.blade.php`
- `resources/views/pharmacy/medications/scripts.blade.php`
- `resources/views/pharmacy/operations/fields.blade.php`
- `resources/views/pharmacy/operations/hidden.blade.php`
- `resources/views/pharmacy/operations/index.blade.php`
- `resources/views/pharmacy/sidebar.blade.php`
- `resources/views/pharmacy/ui.blade.php`
- `resources/views/prescriptions/print.blade.php`
- `resources/views/users/_form.blade.php`
- `routes/pharmacy.php`
- `routes/web.php`
- `tests/Feature/PharmacyAdjustmentsTest.php`
- `tests/Feature/PharmacyCatalogTest.php`
- `tests/Feature/PharmacyFoundationTest.php`
- `tests/Feature/PharmacyMedicationTest.php`
- `tests/Feature/PharmacyOperationsTest.php`
