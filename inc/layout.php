<?php
/* Cabeçalho (com menu por perfil) e rodapé compartilhados. */
declare(strict_types=1);

function menu_do_perfil(string $perfil): array
{
    $menus = [
        'visitante' => [
            ['index.php', 'Início'], ['livros.php', 'Acervo'],
            ['login.php', 'Entrar'], ['cadastro.php', 'Cadastre-se'],
        ],
        'estudante' => [
            ['dashboard-estudante.php', 'Painel'], ['livros.php', 'Acervo'],
            ['meus-emprestimos.php', 'Meus empréstimos'], ['logout.php', 'Sair'],
        ],
        'bibliotecario' => [
            ['dashboard-bibliotecario.php', 'Painel'], ['crud.php', 'Acervo'],
            ['emprestimos.php', 'Empréstimos'], ['logout.php', 'Sair'],
        ],
        'administrador' => [
            ['dashboard-admin.php', 'Painel'], ['usuarios.php', 'Usuários'],
            ['livros.php', 'Acervo'], ['emprestimos.php', 'Empréstimos'], ['logout.php', 'Sair'],
        ],
    ];
    return $menus[$perfil] ?? $menus['visitante'];
}

function cabecalho(string $titulo): void
{
    $u = usuario_logado();
    $menu = menu_do_perfil($u['perfil'] ?? 'visitante');
    $atual = basename($_SERVER['SCRIPT_NAME']);
    ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($titulo) ?> — Biblioteca Central</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="logo">
            <img src="img/logo.png" alt="Logo Biblioteca Central">
            <h1>Biblioteca Central</h1>
        </div>
        <nav class="main-nav">
            <ul>
                <?php foreach ($menu as [$href, $rotulo]): ?>
                    <li><a href="<?= h($href) ?>"<?= $href === $atual ? ' aria-current="page"' : '' ?>><?= h($rotulo) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </header>
<?php
}

function rodape(): void
{
    ?>
    <footer class="site-footer">
        <p>&copy; 2026 Biblioteca Central — Projeto Integrador de código aberto.</p>
    </footer>

    <script src="js/script.js"></script>
</body>
</html>
<?php
}
