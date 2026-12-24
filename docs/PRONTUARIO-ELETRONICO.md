# Vitallis — Evolução do prontuário eletrônico

## Objetivo
Aprimorar o prontuário ambulatorial com navegação compacta, histórico clínico, segurança por contexto e padronização da experiência assistencial.

## Funcionalidades
- **Panorama:** substitui a apresentação do Resumo, mantendo a chave interna `summary`. Consolida problemas, alergias, sinais vitais, atendimento atual, consultas, evoluções e movimentações recentes. Exames e prescrições permanecem em abas próprias.
- **Acolhimento:** histórico lateral, avaliação inicial, sinais vitais e observações. Registros anteriores somente para leitura, sem duplicação da estrutura existente.
- **Anamnese:** formulário compacto com queixa principal, história clínica, exame físico, avaliação e plano; histórico e referência ao acolhimento.
- **Evoluções:** preservação de rascunhos, histórico, adendos e registros concluídos; padronização de confirmações e rótulos profissionais.
- **Problemas e alergias:** sub-abas, histórico lateral, detalhes somente para leitura e alerta compacto compartilhado no prontuário, respeitando permissões.
- **Exames:** histórico lateral sem duplicação visual, impressão preservada e exemplos nos campos. Configurações específicas adiadas.
- **Prescrições:** feedbacks, validações e rótulos padronizados; configurações específicas adiadas.
- **Jornada:** preservação das movimentações existentes e padronização dos avisos; integração futura com fluxos.
- **Cadastro e anexos:** dados pessoais, documentação, contatos e endereço organizados em sub-abas; consulta e anexação de arquivos com classificação administrativa ou clínica, armazenamento privado, metadados e auditoria. Contagem de anexos conforme acesso.
- **Cadastro de pacientes:** consulta ViaCEP, preenchimento de endereço com alternativa manual e preservação de número/complemento; coluna Ações oculta quando não há ações disponíveis.
- **Lista de atendimento:** acesso da recepção ao cadastro conforme permissões, sem concessão automática de acesso clínico.
- **Desfecho:** registro clínico vinculado ao atendimento, histórico e consulta de registros concluídos. A conclusão do desfecho não encerra automaticamente a consulta; a finalização operacional permanece no fluxo existente.

## Interface
Cabeçalho e navegação compactos; histórico lateral; modais compartilhados; feedback de sucesso, erro e validação; placeholders explicativos; registros concluídos somente para leitura; rótulos como Médico(a) e Enfermeiro(a). Validação visual adicional recomendada.

## Banco e segurança
Novas tabelas: `patient_documents`, `patient_document_events`, `appointment_outcomes`. Migrations versionadas. Documentos vinculados ao paciente, rede, unidade e autor; metadados de nome original, MIME, tamanho, caminho privado e checksum SHA-256. Eventos registram operações e autoria. Permissões de visualização e anexação independentes.

Permissões de documentos:
- `patient_documents.administrative.view`
- `patient_documents.administrative.create`
- `patient_documents.clinical.view`
- `patient_documents.clinical.create`

Permissões de desfecho:
- `medical_records.discharge.view`
- `medical_records.discharge.create`

As atribuições DEMO de Itaigara não são transferidas pelo Git. Configurar os perfis e unidades no ambiente de destino. A recepção DEMO foi configurada para consultar e anexar documentos administrativos; o médico DEMO para consultar documentos administrativos e clínicos e acessar o desfecho.

## Atualização
Realizar backup antes de executar:

```sh
php artisan migrate
php artisan db:seed --class=PatientDocumentPermissionSeeder
php artisan optimize:clear
```

Conferir cadastro e atribuição das permissões de desfecho. Verificar limites de upload do PHP: a aplicação prevê até 10 MB, sujeitos aos limites do servidor (no ambiente de desenvolvimento foi identificado upload_max_filesize de 2 MB).

## Testes
Em 24/12/2026: PHP 8.4.29, PHPUnit 12.5.44, SQLite em memória. **33 testes aprovados, 179 verificações, nenhuma falha** nas classes PatientConditionsTest, PatientJourneyTest, ClinicalEvolutionWorkflowTest, AppointmentOutcomeTest e PatientDocumentTest. O teste do antigo Resumo foi adaptado para validar o Panorama, isolamento de exames por unidade e restrição de acesso à aba Exames. Não representa execução da suíte completa nem validação visual integral.

## Pendências
Definir fluxo assistencial por unidade, integrar desfecho à finalização e jornada, definir checkout administrativo, configurar prescrições e exames, desenvolver documentos clínicos produzidos pelo profissional e procedimentos. Revisar integração e interface em homologação.

## Escopo do envio
Código, migrations, testes e documentação. Excluir bancos locais, dados DEMO, backups, credenciais e ferramentas temporárias de diagnóstico.
