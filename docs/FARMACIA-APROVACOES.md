# Aprovações da Farmácia

- Pendentes: medicamentos realmente em status submitted, além da fila operacional.
- Devolvidos: rascunhos cuja última transição foi submitted → draft; rascunhos novos não entram.
- Histórico: eventos de validação ou devolução registrados, inclusive após novo envio. Histórico operacional lista registros em estados decididos, não substitui a auditoria.
- A fila de medicamentos é da rede; o contexto ativo da unidade continua obrigatório. A unidade exibida é a que registrou a transição.
- Medicamentos exigem as permissões efetivas originais de validação e CRF ativo. O histórico também exige acesso à aba Histórico.
- Quem pode cadastrar e validar pode escolher entre enviar para análise e salvar e validar diretamente. O botão Analisar abre o formulário existente, preservando permissões de cada aba, validação técnica, concorrência e auditoria. Quem tem permissão pode validar o próprio cadastro; as regras de independência das outras operações não mudam.
- Não cria tabela, migration ou permissão. Não modifica saldos ou dados por instalar.
- Testar com PharmacyOperationsTest e PharmacyMedicationTest (SQLite em memória).
