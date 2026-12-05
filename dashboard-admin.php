<?php
require __DIR__ . '/inc/base.php';
$usuario = exigir_perfil(['administrador']);

$totalUsuarios = escalar('SELECT COUNT(*) FROM usuarios');
$porPerfil = [];
foreach (PERFIS as $chave => $rotulo) {
    $porPerfil[$chave] = escalar('SELECT COUNT(*) FROM usuarios WHERE perfil = ?', [$chave]);
}
$ultimos30 = escalar('SELECT COUNT(*) FROM emprestimos WHERE data_emprestimo >= ?', [somar_dias(hoje(), -30)]);

cabecalho('Painel do Administrador');
?>

    <main class="dashboard">
        <?php exibir_flash(); ?>

        <section class="boas-vindas">
            <h2>Olá, <span id="nome-usuario"><?= h(explode(' ', $usuario['nome'])[0]) ?></span>!</h2>
            <p>Gerencie os usuários do sistema e acompanhe os indicadores gerais da biblioteca.</p>
        </section>

        <section class="resumo-cards">
            <article class="card-resumo">
                <h3>Usuários cadastrados</h3>
                <p class="numero"><?= $totalUsuarios ?></p>
                <a href="usuarios.php">Gerenciar usuários</a>
            </article>
            <article class="card-resumo">
                <h3>Bibliotecários ativos</h3>
                <p class="numero"><?= escalar("SELECT COUNT(*) FROM usuarios WHERE perfil = 'bibliotecario' AND status = 'ativo'") ?></p>
                <a href="usuarios.php">Ver detalhes</a>
            </article>
            <article class="card-resumo">
                <h3>Empréstimos nos últimos 30 dias</h3>
                <p class="numero"><?= $ultimos30 ?></p>
                <a href="emprestimos.php">Ver relatório</a>
            </article>
        </section>

        <section class="atalhos">
            <h2>O que você deseja fazer?</h2>
            <ul class="lista-atalhos">
                <li><a class="btn btn-secundario" href="usuarios.php">Cadastrar novo usuário</a></li>
                <li><a class="btn btn-secundario" href="usuarios.php">Editar / excluir usuários</a></li>
                <li><a class="btn btn-secundario" href="emprestimos.php">Ver relatório de empréstimos</a></li>
            </ul>
        </section>

        <section class="relatorio">
            <h2>Distribuição de usuários por perfil</h2>
            <div class="tabela-responsiva">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Perfil</th>
                            <th scope="col">Quantidade</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (PERFIS as $chave => $rotulo): ?>
                            <tr>
                                <td><?= h($rotulo) ?></td>
                                <td><?= $porPerfil[$chave] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

<?php rodape(); ?>
