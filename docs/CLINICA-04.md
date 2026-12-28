# Vitallis • Clínica 04

Pacote de homologação ambulatorial para Laravel com PHP 8.4.1+ e SQLite local. Inclui Clínica 02 e 03. Não reinstale os pacotes anteriores por cima deste. Faça os testes com dados fictícios e contas de trabalho com unidade ativa.

## Instalação e recuperação

1. Feche as telas abertas e interrompa o servidor local e os processos que gravam no banco antes da instalação. Use a pasta do projeto. Mantenha vendor instalado com PHPUnit, SQLite e os recursos do frontend compilados. O instalador reconhece os arquivos do ZIP de 28/12 e das etapas 01, 02 e 03. Não substitui versões desconhecidas.
2. No PowerShell, em C:\Projetos\vitallis, execute o comando abaixo. Para apenas conferir, troque --aplicar por --conferir. É possível indicar o caminho completo do php.exe como argumento final.

```powershell
node "$env:USERPROFILE\Downloads\Vitallis-Clinica-04.cjs" --aplicar
```

3. O instalador detecta o PHP, verifica o banco, salva arquivos e uma cópia SQLite em %LOCALAPPDATA%\VitallisClinica04, limpa caches de rotas e views, testa a atualização com SQLite em memória e executa apenas a migração 2026_12_28_230400_clinic_operations. A cópia do banco inclui os dados locais. Proteja o diretório de backup. A suíte completa pode ser executada separadamente em ambiente de testes isolado. Não use migrate:fresh ou seeders globais sobre a clínica.
4. Reinicie o servidor e atualize o navegador. --testar repete os testes direcionados. --auditar mostra somente o resumo no terminal. --reverter recupera o código anterior usando o último backup, preservando as tabelas, registros e permissões novas. Não substitua o banco pelo arquivo de backup com usuários trabalhando. Se houve lançamentos desde o backup, restaurá-lo descartaria essas movimentações.
5. O fuso anterior era UTC. Agora o aplicativo aceita APP_TIMEZONE no .env, mantendo UTC como padrão. Confirme o fuso dos horários existentes antes de mudar. Para uma instalação nova em Salvador com horário local, a opção é APP_TIMEZONE=America/Bahia. Limpe o cache de configuração com o PHP correto após ajustar o ambiente. O pacote não converte horários gravados nem edita .env.

## Ativação por unidade

Mantenha a central de configurações e a matriz de permissões atuais. Em Funções e Permissões escolha a rede, a unidade e a função, entre em Nesta unidade e filtre pela permissão. Salve apenas as atribuições aprovadas para aquela função. O painel de conferência automática foi retirado. Os perfis DEMO ficam indisponíveis fora de local e testing. Crie ou vincule contas reais de teste com funções operacionais antes de validar. O administrador global sem unidade não substitui esses testes.

| Área | Acesso a revisar |
| --- | --- |
| Recepção | patients.view, patients.registration.view, appointments.view, create, confirm, checkin, no_show, reschedule e cancel conforme as atribuições |
| Retornos | patients.view, appointments.view, appointments.create e appointments.returns |
| Enfermagem | patients.view, appointments.view, medical_records.view, medical_records.create, medical_records.nursing.view, medical_records.nursing.create e medical_records.allergies.view |
| Consulta | appointments.view, appointments.start, appointments.complete, patients.view, medical_records.view e as abas autorizadas |
| Documentos | patients.view, medical_records.view, medical_records.documents.view e para emissão medical_records.documents.create. As permissões de anexos permanecem separadas |
| Evoluções | patients.view, medical_records.view, medical_records.create, medical_records.evolutions.view e uma única categoria medical_records.evolutions.medical, nursing, nutrition, psychology ou physiotherapy na função ativa |
| Caixa | patients.view, appointments.view e clinic_cash.view. Conceda clinic_cash.receive, clinic_cash.reverse e clinic_cash.close separadamente. As permissões de caixa ficam sob administração global pela política anterior de prefixos. Selecione a unidade ao conceder |

## Roteiro de aceitação

1. **Horários.** Confira as sete linhas da semana em Configurações da unidade. Em dia aberto com expediente regular a abertura deve preceder o fechamento. A opção 24 horas dispensa a comparação. Gravar uma grade, consulta ou remarcação fora do horário pede confirmação da exceção. Sem grade semanal configurada, o sistema mantém a disponibilidade da grade profissional. Não há calendário automático de feriados. Para desativar a farmácia, desligue também a dispensação.
2. **Recepção.** Na Agenda, teste consulta comum e Demanda espontânea. Essa opção usa vaga disponível do dia e respeita capacidade e grade. Não cria encaixe excedente. Após salvar, registre a chegada. Confira que a agenda e a lista recusam chegada de outro dia. Verifique cancelamento, ausência, confirmação e tentativa de duplicar horário ao remarcar.
3. **Enfermagem.** Em unidade com triagem, abra Lista de atendimento, Ações, Acolher. Salve a queixa e os sinais. Confira se só a consulta escolhida foi liberada. Em outra unidade repita com a triagem opcional. Registros avulsos não liberam consultas futuras.
4. **Prontuário.** Inicie como profissional responsável. Em caso de múltiplos episódios elegíveis, escolha a consulta antes de editar. Teste anamnese, diagnósticos, alergias, evoluções e desfecho. A evolução continua manual, com rascunho e conclusão. Nutrição, psicologia e fisioterapia usam a mesma estrutura SOAP com orientações próprias. Os registros seguem o acesso compartilhado da aba, sem compartimento sigiloso específico por profissão. Não habilite categorias que precisem de outro modelo de acesso antes de validar essa necessidade.
5. **Receita, exames e estoque.** Troque de contexto e confirme acesso na unidade correta e recusa fora dela. Teste prescrição livre e catálogo interno, impressão, dispensação e estoque com o módulo ligado e desligado. A atualização mantém os controles prévios da farmácia e do almoxarifado.
6. **Documentos.** Em consulta própria aberta, acesse Documentos. Selecione um registro profissional ativo e dentro da validade cadastrada. Redija a declaração de comparecimento, atestado ou encaminhamento e confira antes de gravar. O texto fica no histórico sem edição. Imprima para assinatura manual. Não há consulta externa ao conselho, assinatura digital, cancelamento de documento ou validação legal de modelos. Configure a emissão somente para profissionais autorizados.
7. **Encerramento.** O sistema mantém a regra de registro clínico da unidade. Um rascunho de desfecho ou evolução gera aviso para revisão. Fechar mesmo assim preserva o rascunho, que pode ficar sem edição. Finalizar o desfecho não encerra a consulta por si só.
8. **Retorno.** Conclua o desfecho com prazo definido e encerre o atendimento. Em Agenda, Retornos, escolha Agendar retorno. Confira data, profissional, paciente e vaga. O prazo é calculado da consulta original. O vínculo é criado quando se usa essa ação. Cancelamento ou falta devolve o item à lista. Agendamentos antigos ou manuais não são conciliados automaticamente. A recepção não recebe o texto da conduta nessa lista.
9. **Caixa.** Na Agenda, Caixa, selecione a data do atendimento, registre um valor já recebido e confira o extrato de hoje. Um atendimento admite um único recebimento líquido. Para corrigir, estorne com motivo e registre novamente. Fechar bloqueia o movimento do dia para a unidade. Correções posteriores entram no dia aberto. A função registra pagamentos internos, inclusive valores de convênios já recebidos. Não processa transações bancárias, contas a receber, guias de operadoras, impostos ou emissão fiscal.
10. **Antes de dados reais.** Revise contas e permissões efetivas, datas e fuso, concorrência em duas estações, restauração de backup, rastreabilidade, privacidade das telas e dos documentos, regras de assinatura e validação da clínica. Confira especialmente horários excepcionais e usuários com vínculo somente DEMO. A atualização não cobre certificado digital, laboratório interno, bioimagem ou hospital.

## Estrutura técnica

- ClinicAgenda e AppointmentController integram horários, chegadas, retornos e alertas. O vínculo de retorno e as exceções de marcação são gravados em clinic_bookings.
- ClinicOperationsController expõe /clinica/retornos, /clinica/caixa e rotas de documentos com autenticação e permissões. clinic_documents preserva os dados de identificação e texto da emissão.
- ClinicCash usa centavos inteiros, transação, identificação do autor, proteção contra repetição e estorno vinculado ao original em clinic_cash_entries.
- ClinicOperationsTest usa SQLite em memória com migrações reais. O teste de catálogo acompanha a nova aba Documentos. O instalador inclui o teste de ausência do painel de conferência na matriz.
