# Vitallis • Homologação ambulatorial 02

O pacote inclui a interface da etapa 01. Não exige migração ou seeder. Não altera dados antigos, permissões ou configuração da unidade. Use apenas em ambiente de teste.

## Preparar a unidade

1. A partir da Clínica 03, em Funções e Permissões, selecione rede, unidade e função. Entre em Nesta unidade e use os filtros de módulo, funcionalidade ou busca. Revise somente as tarefas atribuídas à função selecionada.
2. Na base enviada, a recepção padrão não traz appointments.checkin, confirm, no_show e reschedule no conjunto inicial. O médico padrão não traz appointments.start e appointments.complete. Confira as exceções da unidade e do usuário antes de decidir. A recepção registra a chegada. O profissional responsável inicia e encerra a consulta. Teste com usuários vinculados, inclusive um sem acesso clínico.
3. Verifique as exigências de triagem e registro clínico da unidade. A regra de início continua no AppointmentController. A lista de atendimento também verifica o vínculo. Não use o administrador global para simular um profissional.

## Teste com dados fictícios

- Agende duas consultas para o mesmo paciente. Confirme e registre a chegada. Na unidade com triagem obrigatória, confira que o início está bloqueado.
- Entre como enfermagem. Na lista, abra Ações e Acolher. Confira número, data, horário e profissional. Pelo prontuário, Novo acolhimento exige escolher a consulta se houver alguma em espera sem triagem. Sem consultas elegíveis, o cadastro avulso fica disponível e não libera uma consulta futura.
- Tente enviar sem queixa principal. Confira o alerta e a aba sinalizada. Preencha e salve uma vez. Volte à lista e atualize. A primeira consulta deve continuar em espera com acolhimento registrado. A segunda deve continuar pendente. Repita o envio por outra aba e confira a recusa.
- Troque a unidade e teste outro paciente e outro perfil. A lista de opções deve respeitar o contexto. A recepção sem acesso ao prontuário não deve visualizar os dados clínicos.
- Como médico responsável, inicie a primeira consulta. Registre anamnese, evolução e conduta conforme a configuração. Confira pedidos, prescrições, desfecho, retorno e finalização no prontuário. Valide a impressão e o histórico separadamente. Esses fluxos não foram homologados por este pacote.
- Teste também com triagem opcional, janela estreita e conexão local sem internet. O aviso de conexão é indicativo. Confirme o registro no histórico. Não há salvamento automático.

## Manutenção

ClinicTriage filtra a fila por paciente, rede, unidade e situação. NursingAssessmentController usa o contexto ativo e as permissões da rota nursing.store. O serviço verifica o vínculo dentro da transação. A proteção contra duplicação cobre esta gravação, sem criar índice único. O instalador guarda os originais em LOCALAPPDATA/VitallisClinica02. A reversão restaura o código e preserva os registros feitos nos testes. Execute novamente a limpeza de views após reverter.

Antes do uso real, valide os fluxos em ambiente de homologação, permissões efetivas, restauração de backup, rastreabilidade, concorrência e requisitos de documentos e assinatura. Certificado digital, hospital, laboratório e bioimagem ficaram fora desta atualização.
