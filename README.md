# Biblioteca Central

Sistema web para gerenciamento de uma biblioteca, desenvolvido em PHP e SQLite. O projeto organiza o acesso por perfil e oferece ferramentas para consultar o acervo, controlar empréstimos e administrar usuários.

## Funcionalidades

- **Estudante:** cria a própria conta, pesquisa livros, solicita empréstimos e acompanha suas devoluções.
- **Bibliotecário:** cadastra, edita e remove livros e controla empréstimos e devoluções.
- **Administrador:** gerencia contas de estudantes, bibliotecários e administradores e acompanha indicadores gerais.
- O login identifica o perfil da conta e encaminha o usuário automaticamente ao painel correspondente.

O cadastro público cria somente contas de estudante. Contas de bibliotecário e administrador são criadas por um administrador na área de usuários.

## Requisitos

- PHP 8.0 ou superior, com as extensões `PDO` e `pdo_sqlite` habilitadas.
- Navegador web moderno.

O projeto não usa Composer nem requer dependências externas.

## Executar localmente (Windows)

Depois de extrair o ZIP, abra a pasta do projeto e execute `iniciar.bat`.

O script localiza o PHP incluído em `.tools/php` (se estiver presente) ou utiliza o PHP instalado no PATH, inicia o servidor e abre o navegador.

Também é possível executar pelo PowerShell:

```powershell
.\iniciar.ps1
```

Se o Windows bloquear a execução de scripts PowerShell, utilize `iniciar.bat`.

## Executar manualmente

Na pasta raiz do projeto, inicie o servidor embutido do PHP.

### PowerShell

Se o PHP estiver configurado no PATH:

```powershell
php -S 127.0.0.1:8000 -t .
```

Se estiver utilizando o PHP incluído no projeto:

```powershell
.\.tools\php\php.exe -S 127.0.0.1:8000 -t .
```

### Git Bash

Se o PHP estiver configurado no PATH:

```bash
php -S 127.0.0.1:8000 -t .
```

Se estiver utilizando o PHP incluído no projeto:

```bash
./.tools/php/php.exe -S 127.0.0.1:8000 -t .
```

Após iniciar o servidor, acesse:

[http://127.0.0.1:8000](http://127.0.0.1:8000)

**Importante:** os comandos de PowerShell e Git Bash utilizam separadores de diretório diferentes. No PowerShell, utilize `\`; no Git Bash, utilize `/`.

O banco SQLite é criado automaticamente em `data/biblioteca.sqlite` no primeiro acesso. O PHP precisa ter permissão de escrita nas pastas `data/` e `uploads/`.

## Primeiro acesso

Quando o banco ainda não contém usuários, o sistema cria a conta inicial de administrador:

- **E-mail:** `admin@biblioteca.com`
- **Senha:** `admin123`

Entre e crie ou ajuste as contas pela área **Usuários**. Altere a senha inicial após o primeiro acesso.

## Solução de problemas

- **PHP não foi encontrado:** instale o PHP 8.0 ou superior e habilite `PDO` e `pdo_sqlite`, ou mantenha a pasta `.tools/php` junto do projeto ao criar o ZIP.
- **Erro ao abrir o banco:** confirme que o usuário do servidor tem permissão de escrita em `data/` e `uploads/`. O banco é resolvido em relação à pasta do projeto, sem caminhos absolutos.
- **Página sem estilo ou imagens:** acesse `http://127.0.0.1:8000/` e não abra o arquivo `index.php` diretamente pelo Explorador de Arquivos.
- **Porta 8000 ocupada:** utilize outra porta, como `8001`, alterando o comando para `127.0.0.1:8001`.

## Estrutura do projeto

```text
.
├── css/                  Estilos da aplicação
├── data/                 Banco SQLite e configuração de acesso
├── img/                  Imagens e logotipo
├── inc/                  Banco, autenticação, funções e layout comuns
├── js/                   JavaScript do navegador
├── uploads/              Capas enviadas para os livros
├── cadastro.php          Cadastro público de estudantes
├── login.php             Autenticação e encaminhamento por perfil
├── livros.php            Consulta do acervo
├── crud.php              Gerenciamento de livros
├── emprestimos.php       Gerenciamento de empréstimos e devoluções
├── meus-emprestimos.php  Empréstimos do estudante autenticado
├── usuarios.php          Gerenciamento administrativo de usuários
└── dashboard-*.php       Painéis dos perfis
```

## Segurança e dados

As senhas são armazenadas usando `password_hash`; operações de formulários usam token CSRF e as consultas ao banco são parametrizadas.

O arquivo do banco e as imagens enviadas ficam localmente no servidor. Faça cópias de segurança de `data/biblioteca.sqlite` e dos arquivos necessários em `uploads/`.