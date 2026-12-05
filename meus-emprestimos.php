<?php
require __DIR__ . '/inc/base.php';
$usuario = exigir_perfil(['estudante']);

if (e_post()) {
    csrf_validar();
    [$ok, $mensagem] = registrar_emprestimo((int) ($_POST['livro'] ?? 0), $usuario['id']);
    flash($ok ? 'sucesso' : 'erro', $mensagem);
    redirecionar('meus-emprestimos.php');
}

$meus = consulta(
    'SELECT l.titulo AS livro, e.data_emprestimo, e.prazo, ' . sql_status() . ' AS status
     FROM emprestimos e JOIN livros l ON l.id = e.livro_id
     WHERE e.usuario_id = ? ORDER BY e.id DESC',
    [$usuario['id']]
);

// Livros que o estudante pode solicitar: com exemplar livre e sem empréstimo ativo dele
$opcoes = consulta(
    'SELECT l.id, l.titulo FROM livros l
     WHERE l.exemplares > (SELECT COUNT(*) FROM emprestimos e WHERE e.livro_id = l.id AND e.data_devolucao IS NULL)
       AND NOT EXISTS (SELECT 1 FROM emprestimos e2 WHERE e2.livro_id = l.id AND e2.usuario_id = ? AND e2.data_devolucao IS NULL)
     ORDER BY l.titulo',
    [$usuario['id']]
);

cabecalho('Meus Empréstimos');
?>

    <main class="pagina-lista">
        <section class="cabecalho-lista">
            <h2>Meus empréstimos</h2>
            <p>Acompanhe os livros que você pegou emprestado e os prazos de devolução.</p>
            <?php exibir_flash(); ?>
        </section>

        <section class="tabela-responsiva">
            <table>
                <caption>Histórico de empréstimos</caption>
                <thead>
                    <tr>
                        <th scope="col">Livro</th>
                        <th scope="col">Data do empréstimo</th>
                        <th scope="col">Prazo de devolução</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody id="tbody-meus-emprestimos">
                    <?php if (empty($meus)): ?>
                        <tr><td colspan="4">Você ainda não possui empréstimos.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($meus as $e): ?>
                        <tr>
                            <td><?= h($e['livro']) ?></td>
                            <td><?= formatar_data($e['data_emprestimo']) ?></td>
                            <td><?= formatar_data($e['prazo']) ?></td>
                            <td class="status-<?= h($e['status']) ?>"><?= h(ROTULO_STATUS[$e['status']]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section class="novo-emprestimo">
            <h2>Solicitar novo empréstimo</h2>
            <form id="form-solicitar" action="meus-emprestimos.php" method="post">
                <?= csrf_campo() ?>
                <div class="campo">
                    <label for="livro">Livro desejado</label>
                    <select id="livro" name="livro">
                        <?php if (empty($opcoes)): ?>
                            <option value="">Nenhum livro disponível</option>
                        <?php endif; ?>
                        <?php foreach ($opcoes as $o): ?>
                            <option value="<?= (int) $o['id'] ?>"><?= h($o['titulo']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary"<?= empty($opcoes) ? ' disabled' : '' ?>>Solicitar empréstimo</button>
            </form>
        </section>
    </main>

<?php rodape(); ?>
