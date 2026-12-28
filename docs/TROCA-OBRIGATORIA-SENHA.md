# Vitallis — troca obrigatória de senha

O login e a troca obrigatória compartilham o layout de autenticação. Depois de autenticar-se com uma senha temporária válida, o usuário visualiza apenas Nova senha e Confirmar nova senha. A alteração é confirmada no servidor em sessão autenticada, vinculada à credencial atual. O bloqueio de acesso a módulos durante a troca obrigatória, a expiração da senha temporária, o histórico das cinco últimas senhas, e a proteção contra reutilização permanecem válidos. A troca obrigatória exige no mínimo 8 caracteres; a troca voluntária mantém o mínimo anterior de 12. A rejeição de senha reutilizada na troca obrigatória informa que a senha já foi utilizada, sem exibir a quantidade de senhas guardadas. A senha anterior não precisa ser digitada novamente nesse fluxo.

Ao concluir a alteração, a sessão é encerrada e o usuário retorna ao login com uma confirmação em português. A troca voluntária de senha continua com a interface e exigência da senha atual existentes.

As mensagens de validação do login e da alteração de senha foram traduzidas nesse fluxo. Não há migração nem seeder.

Teste isolado:
```powershell
php vendor/phpunit/phpunit/phpunit --filter "ForcedPasswordChangeTest|UserManagementTest" --testdox
```
