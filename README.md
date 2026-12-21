# Vitallis
## Plataforma Integrada de Gestão em Saúde

O **Vitallis** é uma plataforma web destinada à gestão assistencial, administrativa e operacional de unidades de saúde.

Seu objetivo é centralizar processos, integrar setores, organizar informações e oferecer controle de acesso conforme as responsabilidades de cada profissional.

---

## Visão Geral

O Vitallis foi concebido para atender múltiplas redes e unidades de saúde.

Sua estrutura contempla:

- Redes de saúde;
- Unidades de saúde;
- Usuários e funções;
- Controle de permissões (RBAC);
- Gestão assistencial;
- Gestão administrativa;
- Segregação de dados entre unidades.

## Tecnologias

| Tecnologia | Versão |
|------------|--------|
| PHP | 8.4.27 |
| Laravel | 13.42.0 |
| PHPUnit | 12 |
| Composer | Gerenciamento de dependências |
| Git | Controle de versões |
| GitHub | Repositório de código |

Requisito mínimo: PHP 8.3.

## Arquitetura Organizacional

O Vitallis organiza suas informações por redes e unidades.

Cada unidade possui usuários, funções, permissões e módulos operacionais.

O acesso é controlado por RBAC e deve respeitar a vinculação organizacional do usuário.

### Perfis

- Administrador geral;
- Administrador de rede;
- Gerente de unidade;
- Profissionais assistenciais;
- Funcionários administrativos.

## Módulos Assistenciais

O desenvolvimento contempla:

- Cadastro de pacientes;
- Recepção;
- Acolhimento de enfermagem;
- Atendimento clínico;
- Evolução clínica;
- Prescrições médicas;
- Solicitação de exames.

As funcionalidades estão em evolução contínua.

## Módulos Administrativos

Os seguintes módulos estão planejados:

### Recursos Humanos
- Cadastro de funcionários;
- Vínculos e lotações;
- Escalas;
- Afastamentos.

### Almoxarifado
- Cadastro de produtos;
- Entradas e saídas;
- Controle de estoque;
- Requisições.

### Contas Médicas
- Procedimentos;
- Conferência de contas;
- Faturamento;
- Glosas.

### Farmácia
- Cadastro de medicamentos;
- Estoque;
- Validades;
- Dispensação.

### Patrimônio
- Cadastro de bens;
- Movimentações;
- Inventário.

## Segurança e RBAC

O Vitallis utiliza controle de acesso baseado em funções.

As permissões devem ser aplicadas:

1. Na interface;
2. Nas rotas;
3. Nos controllers;
4. Nas consultas ao banco de dados.

Funcionários administrativos não devem possuir acesso automático aos prontuários dos pacientes.

Os registros assistenciais devem respeitar o isolamento entre unidades, com acesso excepcional mediante autorização administrativa.

## Instalação

Requisitos:

- PHP 8.3 ou superior;
- Composer;
- Node.js e npm;
- Banco de dados configurado.

Clonar o projeto:

    git clone https://github.com/engalbertonascimento/vitallis.git
    cd vitallis
    git switch develop

Instalar dependências:

    composer install
    npm install

Configurar ambiente:

    cp .env.example .env
    php artisan key:generate

Configurar o banco de dados no arquivo .env.

Executar migrations em ambiente apropriado:

    php artisan migrate

Compilar recursos:

    npm run build

Iniciar aplicação local:

    php artisan serve

## Fluxo de Desenvolvimento

### main

Branch estável, destinada à produção.

### develop

Branch destinada à integração de novas funcionalidades.

### Branches de funcionalidades

Novas funcionalidades devem ser desenvolvidas preferencialmente em branches criadas a partir da develop.

Exemplos:

- feature/modulo-rh
- feature/almoxarifado
- feature/ficha-paciente
- fix/correcao-atendimento

As alterações devem ser integradas por Pull Request.

## Padrões de Desenvolvimento

- Seguir a arquitetura MVC do Laravel;
- Utilizar migrations;
- Validar entradas;
- Aplicar autorização por RBAC;
- Restringir consultas conforme rede e unidade;
- Não versionar arquivos .env;
- Não modificar diretamente a main;
- Realizar testes antes da integração.

## Testes

Executar testes automatizados:

    php artisan test

Verificar sintaxe PHP:

    php -l caminho/do/arquivo.php

## Equipe de Desenvolvimento

### Alberto Freitas Alves do Nascimento

Arquitetura do projeto, infraestrutura, segurança, RBAC e desenvolvimento dos módulos administrativos.

### Renato Lucas

Desenvolvimento de funcionalidades assistenciais, incluindo a ficha do paciente.

## Situação do Projeto

O Vitallis encontra-se em desenvolvimento contínuo.

Os módulos serão disponibilizados progressivamente conforme implementação e validação.

## Licenciamento

As condições de licenciamento e distribuição do código específico do Vitallis ainda serão definidas.

---

**Vitallis | Plataforma Integrada de Gestão em Saúde**
