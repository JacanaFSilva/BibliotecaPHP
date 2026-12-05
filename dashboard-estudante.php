<?php
require __DIR__ . '/inc/base.php';
$usuario = exigir_perfil(['estudante']);

$ativos = escalar('SELECT COUNT(*) FROM emprestimos WHERE usuario_id = ? AND data_devolucao IS NULL', [$usuario['id']]);
$atrasados = escalar('SELECT COUNT(*) FROM emprestimos WHERE usuario_id = ? AND data_devolucao IS NULL AND prazo < ?', [$usuario['id'], hoje()]);
$livros = escalar('SELECT COUNT(*) FROM livros');

cabecalho('Painel do Estudante');
?>

    <main class="dashboard">
        <?php exibir_flash(); ?>

        <section class="boas-vindas">
            <h2>Olá, <span id="nome-usuario"><?= h(explode(' ', $usuario['nome'])[0]) ?></span>!</h2>
            <p>Aqui você pode buscar livros no acervo, solicitar empréstimos e acompanhar suas devoluções.</p>
        </section>

        <section class="resumo-cards">
            <article class="card-resumo">
                <h3>Empréstimos ativos</h3>
                <p class="numero"><?= $ativos ?></p>
                <a href="meus-emprestimos.php">Ver detalhes</a>
            </article>
            <article class="card-resumo">
                <h3>Devoluções pendentes</h3>
                <p class="numero"><?= $atrasados ?></p>
                <a href="meus-emprestimos.php">Ver detalhes</a>
            </article>
            <article class="card-resumo">
                <h3>Livros no acervo</h3>
                <p class="numero"><?= $livros ?></p>
                <a href="livros.php">Ver acervo</a>
            </article>
        </section>

        <section class="atalhos">
            <h2>O que você deseja fazer?</h2>
            <ul class="lista-atalhos">
                <li><a class="btn btn-secundario" href="livros.php">Buscar livros e solicitar empréstimo</a></li>
                <li><a class="btn btn-secundario" href="meus-emprestimos.php">Ver meus empréstimos</a></li>
            </ul>
        </section>
    </main>

<?php rodape(); ?>
