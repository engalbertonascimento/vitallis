# Central de Ajuda — acervo persistido no banco

A partir da v3, metadados e bytes dos vídeos aprovados ficam em duas tabelas SQLite: help_lessons e help_video_chunks. Cada bloco contém até 1 MiB. Um backup consistente do SQLite inclui todo o acervo, permissões vinculadas, versões, duração e hashes. Nenhum vídeo antigo é importado. A interface permanece igual à v2.

## Controle de acesso e reprodução
A sessão e a função ativa são resolvidas pelo WorkContext. Cada aula exige todas as permissões efetivas declaradas, inclusive overrides e regras de contexto. scope=global restringe a função global; scope=unit exige unidade; any permite contextos habilitados. O servidor consulta novamente as autorizações inclusive em cada Range. Uma URL de uma versão anterior ou não publicada é negada. A reprodução consulta os blocos por intervalo e não carrega o vídeo inteiro em memória. O conteúdo já recebido pelo navegador não pode ser revogado retroativamente.

## Publicação local pelos futuros robôs
Somente após aprovação e revisão visual dos recortes, gerar catalog.json (lista JSON) ao lado dos vídeos aprovados. Exemplo (os arquivos ainda não existem):

```json
[{
  "id":"pacientes-cadastrar",
  "title":"Cadastrar paciente",
  "description":"Como preencher um cadastro",
  "category":"Assistencial",
  "approved":true,
  "scope":"any",
  "permissions":["patients.view","patients.create"],
  "file":"pacientes-cadastrar.webm",
  "duration_ms":45000,
  "sha256":"<SHA-256 real em hexadecimal, 64 caracteres minúsculos>",
  "order":10
}]
```

O publicador local é a operação Artisan:
`php artisan help:publish "C:\caminho\catalog.json" --expected-db="C:\Projetos\Vitallis-Homologacao\app\database\database.sqlite" --confirm-approved`

Para o principal, use o caminho do manifest e da base principal, a partir da pasta principal. A tarefa futura de publicação deve conferir novamente o ambiente, aprovação e hash antes de executar. Não há endpoint de upload por HTTP. A publicação é uma transação única; falha de arquivo/metadata/hash reverte tudo. O comando aceita WebM e MP4, valida cabeçalhos e hash dos bytes, não substitui validação audiovisual pelo robô. Limites: 512 MiB por vídeo, 1 GiB por lote, até 100 aulas. Não gravar dados reais ou credenciais. Nenhum arquivo antigo é lido automaticamente.

Nova publicação do mesmo identificador cria nova versão e despublica a anterior, preservando seus blocos. Isso consome espaço; política de retenção/exportação deverá ser definida separadamente, sem apagar conteúdo automaticamente. As aulas completas, se publicadas, precisam de todas as permissões demonstradas; cortes individuais devem exigir somente permissões adequadas à ação real. Guardas específicas de uma rota também precisam ser consideradas antes de publicar.

## Instalação e backup
Fechar servidores. O instalador v3 faz backup dos arquivos e uma cópia byte a byte do SQLite alvo sem sidecars ativos, migra uma cópia de trabalho e verifica que todas as tabelas existentes (incluindo seus dados e schema) foram preservadas. A tabela migrations deve ganhar somente a nova migration. Só promove o SQLite migrado após PHP lint, Blade, testes em memória e conferência dos bancos. Não executa seeders, migrate:fresh, importação de vídeos nem commit/push. Se falhar antes da promoção, o original não é substituído. Não restaurar backup cegamente após novas gravações ou alterações de dados. Para backups futuros, usar snapshot SQLite consistente; fechar servidores antes de copiar o .sqlite e verificar que não há WAL/journal ativos, ou usar backup online apropriado do SQLite. Nunca enviar banco com dados clínicos ou vídeos ao Git.

Homologação primeiro; principal só após recibo do pacote exato aprovado na homologação. O teste de streaming usa bytes fictícios, e a primeira reprodução audiovisual real será validada com a primeira aula recortada.

## Instalacao do acervo distribuido com o repositorio

O diretorio training contem 53 aulas aprovadas, distribuidas
em seis modulos, com seus catalogos e hashes originais.

Feche os servidores, faca um backup consistente do SQLite
e confira a configuracao local antes de instalar.

Execute as migrations pendentes, sem utilizar migrate:fresh.

Simule a instalacao:

    php scripts/Instalar-Aulas.php "database/database.sqlite"

Para instalar efetivamente:

    php scripts/Instalar-Aulas.php "database/database.sqlite" --confirm-approved

O instalador exige ambiente local com SQLite, valida os hashes,
preserva os metadados e evita duplicar aulas identicas.
Versoes conflitantes interrompem a instalacao.

Nunca versionar bancos de dados, credenciais, gravacoes brutas
ou videos com dados sensiveis. O acesso ao repositorio permite
acessar os arquivos de treinamento independentemente das
permissoes internas da Central de Ajuda.
