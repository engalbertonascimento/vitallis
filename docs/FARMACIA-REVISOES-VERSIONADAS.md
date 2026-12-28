# Revisões de medicamentos

## Regra atual

- Cadastro novo: rascunho, envio, validação e publicação.
- Cadastro ativo: alterações no código interno e nos campos fiscais são administrativas, gravadas pelo usuário autorizado e auditadas sem enviar à validação técnica.
- Alterações nas demais informações do catálogo ficam em uma revisão separada. O registro publicado conserva status ativo, identificação, configuração, composição e referências oficiais. A aba Estoque mantém o fluxo existente por unidade.
- A revisão é enviada para Aprovações, devolvida com justificativa ou publicada por usuário com as permissões técnicas e registro CRF local ativo. A publicação revalida os dados e usa transação; falhas não substituem os dados vigentes.
- Reverter todos os campos técnicos aos seus valores vigentes elimina a revisão vazia. A alteração de uma revisão submetida volta a rascunho; precisa de novo envio.
- Inativar por segurança cancela a revisão aberta e conserva os eventos. Medicamento inativo não deve permanecer disponível no catálogo operacional.
- Mudanças na identidade física (nome, nome comercial, código externo, apresentação, conversão, forma, unidade ou composição) não podem alterar um cadastro com vínculo de estoque ou prescrição. Deve ser criado outro item para preservar rastreabilidade. A regra é conservadora: o sistema não pode garantir que uma troca de ortografia não altere o significado clínico.
- As regras de permissão vigentes continuam aplicadas; não há nova tela de configuração de política nesta versão. O CRF consultado é aquele registrado no sistema, não confirmação externa do conselho.

## Teste e implantação

Faça backup consistente da base local com o servidor interrompido. Execute a conferência, instale os arquivos e teste com SQLite em memória antes de executar a migration em ambiente local. Não execute seeders ou restaure dados demo. A migração cria apenas as colunas de revisão e um índice. Não converte automaticamente registros antigos que já estavam desativados ou aguardando aprovação. Revise esses casos individualmente.

Testes de homologação: cadastro inicial, alteração fiscal sem fila, revisão técnica sem modificar a configuração publicada, envio, devolução, publicação, rejeição de CRF inativo, tentativa sem alterações, bloqueio de mudança física em item ligado ao estoque, preservação das opções de prescrição e falha de publicação atômica.
