<?php
require __DIR__ . '/inc/base.php';
cabecalho('Início');
?>
    <main>
        <section class="hero">
            <h2>Bem-vindo à Biblioteca Central</h2>
            <p>
                O sistema que conecta estudantes, bibliotecários e administradores para
                gerenciar o acervo, os empréstimos e os usuários da biblioteca de forma simples e rápida.
            </p>
            <a class="btn btn-primary" href="login.php">Acessar minha conta</a>
        </section>
        
        <section class="perfis">
            <div class="perfis-grid">
                <article class="perfil-card">
                    <h3>Estudante</h3>
                    <p>Busque livros no acervo, solicite empréstimos e acompanhe suas devoluções.</p>
                </article>
                <article class="perfil-card">
                    <h3>Bibliotecário</h3>
                    <p>Cadastre livros, gerencie o acervo e controle os empréstimos ativos.</p>
                </article>
                <article class="perfil-card">
                    <h3>Administrador</h3>
                    <p>Gerencie usuários do sistema e acompanhe relatórios gerais da biblioteca.</p>
                </article>
            </div>
        </section>
    </main>
<?php rodape(); ?>