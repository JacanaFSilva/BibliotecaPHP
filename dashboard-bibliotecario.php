<?php
require __DIR__ . '/inc/base.php';
$usuario = exigir_perfil(['bibliotecario']);

$livros = escalar('SELECT COUNT(*) FROM livros');
$ativos = escalar('SELECT COUNT(*) FROM emprestimos WHERE data_devolucao IS NULL');
$atrasados = escalar('SELECT COUNT(*) FROM emprestimos WHERE data_devolucao IS NULL AND prazo < ?', [hoje()]);

cabecalho('Painel do Bibliotecário');
?>

    <main class="dashboard">
        <?php exibir_flash(); ?>

        <section class="boas-vindas">
            <h2>Olá, <span id="nome-usuario"><?= h(explode(' ', $usuario['nome'])[0]) ?></span>!</h2>
            <p>Gerencie o acervo de livros e controle os empréstimos e devoluções da biblioteca.</p>
        </section>

        <section class="resumo-cards">
            <article class="card-resumo">
                <h3>Livros cadastrados</h3>
                <p class="numero"><?= $livros ?></p>
                <a href="crud.php">Gerenciar acervo</a>
            </article>
            <article class="card-resumo">
                <h3>Empréstimos ativos</h3>
                <p class="numero"><?= $ativos ?></p>
                <a href="emprestimos.php">Ver empréstimos</a>
            </article>
            <article class="card-resumo">
                <h3>Devoluções atrasadas</h3>
                <p class="numero"><?= $atrasados ?></p>
                <a href="emprestimos.php?status=atrasado">Ver detalhes</a>
            </article>
        </section>

        <section class="atalhos">
            <h2>O que você deseja fazer?</h2>
            <ul class="lista-atalhos">
                <li><a class="btn btn-secundario" href="crud.php">Cadastrar novo livro</a></li>
                <li><a class="btn btn-secundario" href="crud.php">Editar / excluir livros</a></li>
                <li><a class="btn btn-secundario" href="emprestimos.php">Registrar devolução</a></li>
            </ul>
        </section>
    </main>

<?php rodape(); ?>
