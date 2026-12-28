# Agenda — administrador global

Ao acessar a Agenda sem unidade operacional, o Administrador Vitallis seleciona a rede e a unidade na própria página. Somente redes e unidades ativas entram na seleção, e o servidor confere se a unidade pertence à rede indicada. Antes de selecionar a unidade nenhum agendamento é consultado.

A consulta não grava contexto em sessão ou user_contexts, não altera o papel de administração global e não habilita ações de atendimento ou criação. As datas e filtros preservam rede e unidade da consulta. Os demais perfis continuam utilizando a unidade do vínculo de trabalho resolvido pelo middleware; parâmetros de consulta não podem ampliar o escopo. Ações operacionais exigem um vínculo de trabalho válido.

Não há migração nem seeder. Testes utilizam SQLite em memória.
