<?php
require __DIR__ . '/inc/base.php';
$usuario = exigir_perfil(['bibliotecario', 'administrador']);
$podeDevolver = $usuario['perfil'] === 'bibliotecario';

// Registrar devolução (somente bibliotecário)
if (e_post()) {
    csrf_validar();
    exigir_perfil(['bibliotecario']);
    $alterados = executar('UPDATE emprestimos SET data_devolucao = ? WHERE id = ? AND data_devolucao IS NULL', [hoje(), (int) ($_POST['id'] ?? 0)]);
    flash($alterados > 0 ? 'sucesso' : 'erro', $alterados > 0 ? 'Devolução registrada com sucesso.' : 'Empréstimo não encontrado ou já devolvido.');
    $retorno = in_array($_POST['status'] ?? '', ['ativo', 'atrasado', 'devolvido'], true) ? '?status=' . $_POST['status'] : '';
    redirecionar('emprestimos.php' . $retorno);
}

$filtro = $_GET['status'] ?? 'todos';
if (!in_array($filtro, ['todos', 'ativo', 'atrasado', 'devolvido'], true)) {
    $filtro = 'todos';
}

$sql = 'SELECT * FROM (
            SELECT e.id, l.titulo AS livro, u.nome AS estudante, e.data_emprestimo, e.prazo, e.data_devolucao, ' . sql_status() . ' AS status
            FROM emprestimos e
            JOIN livros l ON l.id = e.livro_id
            JOIN usuarios u ON u.id = e.usuario_id
        )';
$params = [];
if ($filtro !== 'todos') {
    $sql .= ' WHERE status = ?';
    $params[] = $filtro;
}
$sql .= ' ORDER BY id DESC';
$emprestimos = consulta($sql, $params);

cabecalho('Empréstimos');
?>

    <main class="pagina-lista">
        <section class="cabecalho-lista">
            <h2>Empréstimos da biblioteca</h2>
            <p>Acompanhe os empréstimos ativos<?= $podeDevolver ? ', registre devoluções' : '' ?> e visualize atrasos.</p>

            <form class="form-busca" id="form-filtro-emprestimos" action="emprestimos.php" method="get">
                <label for="filtro-status">Filtrar por status</label>
                <select id="filtro-status" name="status" data-autosubmit>
                    <option value="todos"<?= $filtro === 'todos' ? ' selected' : '' ?>>Todos</option>
                    <option value="ativo"<?= $filtro === 'ativo' ? ' selected' : '' ?>>Ativos</option>
                    <option value="atrasado"<?= $filtro === 'atrasado' ? ' selected' : '' ?>>Atrasados</option>
                    <option value="devolvido"<?= $filtro === 'devolvido' ? ' selected' : '' ?>>Devolvidos</option>
                </select>
                <button type="submit" class="btn btn-secundario">Filtrar</button>
            </form>

            <?php exibir_flash(); ?>
        </section>

        <section class="tabela-responsiva">
            <table>
                <caption>Empréstimos registrados (<?= count($emprestimos) ?>)</caption>
                <thead>
                    <tr>
                        <th scope="col">Livro</th>
                        <th scope="col">Estudante</th>
                        <th scope="col">Data do empréstimo</th>
                        <th scope="col">Prazo de devolução</th>
                        <th scope="col">Status</th>
                        <th scope="col">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($emprestimos)): ?>
                        <tr><td colspan="6">Nenhum empréstimo encontrado.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($emprestimos as $e): ?>
                        <tr>
                            <td><?= h($e['livro']) ?></td>
                            <td><?= h($e['estudante']) ?></td>
                            <td><?= formatar_data($e['data_emprestimo']) ?></td>
                            <td><?= formatar_data($e['prazo']) ?></td>
                            <td class="status-<?= h($e['status']) ?>"><?= h(ROTULO_STATUS[$e['status']]) ?></td>
                            <td class="acoes">
                                <?php if ($podeDevolver && $e['status'] !== 'devolvido'): ?>
                                    <form action="emprestimos.php" method="post" class="form-inline">
                                        <?= csrf_campo() ?>
                                        <input type="hidden" name="id" value="<?= (int) $e['id'] ?>">
                                        <input type="hidden" name="status" value="<?= h($filtro) ?>">
                                        <button type="submit" class="btn-acao">Registrar devolução</button>
                                    </form>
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
