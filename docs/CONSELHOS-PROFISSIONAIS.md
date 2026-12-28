# Conselhos profissionais

Em Usuários > Dados profissionais > Registro profissional, selecione a sigla do conselho. O seletor distingue as áreas profissionais e mantém os códigos usados pelas regras existentes (CRM, COREN, CRF etc.). O número, UF, categoria, emissão, validade e situação precisam refletir o registro efetivo da pessoa. Não preencha número fictício nem declare ativo um registro desconhecido.

O botão "+ Registro profissional" sugere CRF para a função Farmacêutico(a), se aplicável, sem gravar qualquer registro automaticamente. A exigência de CRF ativo e dentro da validade para validar medicamentos permanece inalterada. A existência de registro local não significa conferência externa no conselho.

A lista é centralizada em App\Services\ProfessionalCouncil. O servidor aceita apenas códigos listados para registros novos; um código legado fora da lista permanece disponível para o mesmo registro da pessoa, sem autorizar códigos arbitrários novos. Nenhuma migration ou seeder. Nenhum registro é criado ou corrigido automaticamente.

Testes: ProfessionalCouncilTest e UserManagementTest (SQLite :memory: em testing). Na interface, confira criação, edição, seleção de CRF, manutenção de registro legado, e preservação de vínculos e contratos.
