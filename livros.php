<?php
require __DIR__ . '/inc/base.php';
$usuario = usuario_logado();
$perfil = $usuario['perfil'] ?? 'visitante';
$busca = trim($_GET['busca'] ?? '');

// Estudante solicita empréstimo direto do acervo
if (e_post()) {
    csrf_validar();
    $u = exigir_perfil(['estudante']);
    [$ok, $mensagem] = registrar_emprestimo((int) ($_POST['livro_id'] ?? 0), $u['id']);
    flash($ok ? 'sucesso' : 'erro', $mensagem);
    redirecionar('livros.php' . ($busca !== '' ? '?busca=' . urlencode($busca) : ''));
}

$sql = 'SELECT l.*, l.exemplares - (SELECT COUNT(*) FROM emprestimos e WHERE e.livro_id = l.id AND e.data_devolucao IS NULL) AS disponiveis
        FROM livros l';
$params = [];
if ($busca !== '') {
    $sql .= ' WHERE l.titulo LIKE :b OR l.autor LIKE :b OR l.isbn LIKE :b';
    $params[':b'] = '%' . $busca . '%';
}
$sql .= ' ORDER BY l.titulo';
$livros = consulta($sql, $params);

cabecalho('Acervo de Livros');
?>

    <main class="pagina-lista">
        <section class="cabecalho-lista">
            <h2>Acervo de livros</h2>
            <p>Consulte os livros disponíveis.<?= $perfil === 'estudante' ? ' Você pode solicitar empréstimos diretamente da lista.' : '' ?></p>

            <form class="form-busca" id="form-busca-livros" action="livros.php" method="get">
                <label for="busca">Buscar livro</label>
                <input type="search" id="busca" name="busca" value="<?= h($busca) ?>" placeholder="Título, autor ou ISBN" data-filtro="tbody-livros">
                <button type="submit" class="btn btn-secundario">Buscar</button>
            </form>

            <?php if ($perfil === 'bibliotecario'): ?>
                <a class="btn btn-primary" href="crud.php">Gerenciar acervo (cadastrar, editar, excluir)</a>
            <?php endif; ?>

            <?php exibir_flash(); ?>
        </section>

        <section class="tabela-responsiva">
            <table>
                <caption>Livros cadastrados no sistema (<?= count($livros) ?>)</caption>
                <thead>
                    <tr>
                        <th scope="col">Capa</th>
                        <th scope="col">Título</th>
                        <th scope="col">Autor</th>
                        <th scope="col">Categoria</th>
                        <th scope="col">Status</th>
                        <th scope="col">Ações</th>
                    </tr>
                </thead>
                <tbody id="tbody-livros">
                    <?php if (empty($livros)): ?>
                        <tr class="sem-dados"><td colspan="6">Nenhum livro cadastrado.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($livros as $l): ?>
                        <tr>
                            <td>
                                <?php if (!empty($l['capa'])): ?>
                                    <img class="capa-mini" src="<?= h(url_capa($l['capa'])) ?>" alt="Capa de <?= h($l['titulo']) ?>">
                                <?php else: ?>
                                    <span class="sem-capa">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?= h($l['titulo']) ?></td>
                            <td><?= h($l['autor']) ?></td>
                            <td><?= h(CATEGORIAS[$l['categoria']] ?? $l['categoria']) ?></td>
                            <?php if ((int) $l['disponiveis'] > 0): ?>
                                <td class="status-ativo">Disponível (<?= (int) $l['disponiveis'] ?>)</td>
                            <?php else: ?>
                                <td class="status-atrasado">Indisponível</td>
                            <?php endif; ?>
                            <td class="acoes">
                                <?php if ($perfil === 'estudante' && (int) $l['disponiveis'] > 0): ?>
                                    <form action="livros.php<?= $busca !== '' ? '?busca=' . h(urlencode($busca)) : '' ?>" method="post" class="form-inline">
                                        <?= csrf_campo() ?>
                                        <input type="hidden" name="livro_id" value="<?= (int) $l['id'] ?>">
                                        <button type="submit" class="btn-acao">Solicitar</button>
                                    </form>
                                <?php elseif ($perfil === 'visitante'): ?>
                                    <a href="login.php">Entrar para solicitar</a>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>

<?php rodape(); ?>
