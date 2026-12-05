<?php
/*
 * CRUD de livros (PHP + SQLite) — Create, Read, Update e Delete em uma única tela.
 * Acesso: bibliotecário.
 */
require __DIR__ . '/inc/base.php';
$usuario = exigir_perfil(['bibliotecario']);

function validar_livro(array $post): array
{
    $dados = [
        'titulo'     => trim($post['titulo'] ?? ''),
        'autor'      => trim($post['autor'] ?? ''),
        'isbn'       => trim($post['isbn'] ?? ''),
        'categoria'  => (string) ($post['categoria'] ?? ''),
        'exemplares' => trim((string) ($post['exemplares'] ?? '')),
        'descricao'  => trim($post['descricao'] ?? ''),
    ];
    $erros = [];

    if (tamanho($dados['titulo']) < 2) {
        $erros['titulo'] = 'Informe o título do livro.';
    }
    if (tamanho($dados['autor']) < 3) {
        $erros['autor'] = 'Informe o autor (mínimo 3 caracteres).';
    }
    if ($dados['isbn'] !== '' && !preg_match('/^[0-9-]{10,17}$/', $dados['isbn'])) {
        $erros['isbn'] = 'ISBN inválido: use de 10 a 17 números/hífens.';
    }
    if (!array_key_exists($dados['categoria'], CATEGORIAS)) {
        $erros['categoria'] = 'Escolha uma categoria válida.';
    }
    if (filter_var($dados['exemplares'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
        $erros['exemplares'] = 'Informe uma quantidade inteira maior que zero.';
    } else {
        $dados['exemplares'] = (int) $dados['exemplares'];
    }

    return [$dados, $erros];
}

$erros = [];
$form = ['titulo' => '', 'autor' => '', 'isbn' => '', 'categoria' => 'literatura', 'exemplares' => 1, 'descricao' => '', 'capa' => null];
$editandoId = 0;

/* ---------- Create / Update / Delete ---------- */
if (e_post()) {
    csrf_validar();
    $acao = $_POST['acao'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($acao === 'criar' || $acao === 'atualizar') {
        [$dados, $erros] = validar_livro($_POST);
        $capaAtual = null;

        if (($erroCapa = validar_capa($_FILES['capa'] ?? null)) !== null) {
            $erros['capa'] = $erroCapa;
        }

        if ($acao === 'atualizar') {
            $existente = linha('SELECT id, capa FROM livros WHERE id = ?', [$id]);
            if (!$existente) {
                flash('erro', 'Livro não encontrado.');
                redirecionar('crud.php');
            }
            $capaAtual = $existente['capa'];
            $ativos = emprestimos_ativos_do_livro($id);
            if (!isset($erros['exemplares']) && $dados['exemplares'] < $ativos) {
                $erros['exemplares'] = 'Há ' . $ativos . ' empréstimo(s) ativo(s) deste livro.';
            }
        }

        if (empty($erros)) {
            // Capa: mantém a atual, troca por uma nova ou remove (se marcado)
            $capa = $capaAtual;
            $enviou = isset($_FILES['capa']) && $_FILES['capa']['error'] === UPLOAD_ERR_OK;
            if ($enviou) {
                $capa = salvar_capa($_FILES['capa']);
            } elseif (!empty($_POST['remover_capa'])) {
                $capa = null;
            }

            if ($acao === 'criar') {
                executar(
                    'INSERT INTO livros (titulo, autor, isbn, categoria, exemplares, descricao, capa) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$dados['titulo'], $dados['autor'], $dados['isbn'], $dados['categoria'], $dados['exemplares'], $dados['descricao'], $capa]
                );
                flash('sucesso', 'Livro cadastrado com sucesso.');
            } else {
                executar(
                    'UPDATE livros SET titulo = ?, autor = ?, isbn = ?, categoria = ?, exemplares = ?, descricao = ?, capa = ? WHERE id = ?',
                    [$dados['titulo'], $dados['autor'], $dados['isbn'], $dados['categoria'], $dados['exemplares'], $dados['descricao'], $capa, $id]
                );
                if ($capa !== $capaAtual) {
                    apagar_capa($capaAtual); // remove do disco a imagem que deixou de ser usada
                }
                flash('sucesso', 'Livro atualizado com sucesso.');
            }
            redirecionar('crud.php');
        }

        // Com erros: reexibe o formulário com o que foi digitado (a capa escolhida precisa ser selecionada de novo)
        $form = $dados;
        $form['capa'] = $capaAtual;
        $editandoId = $acao === 'atualizar' ? $id : 0;
    } elseif ($acao === 'excluir') {
        $livro = linha('SELECT titulo, capa FROM livros WHERE id = ?', [$id]);
        if (!$livro) {
            flash('erro', 'Livro não encontrado.');
        } elseif (emprestimos_ativos_do_livro($id) > 0) {
            flash('erro', 'Não é possível excluir "' . $livro['titulo'] . '": há empréstimos ativos.');
        } else {
            executar('DELETE FROM livros WHERE id = ?', [$id]);
            apagar_capa($livro['capa']);
            flash('sucesso', 'Livro excluído com sucesso.');
        }
        redirecionar('crud.php');
    }
}

/* ---------- Read: livro a editar e listagem ---------- */
if (!e_post() && isset($_GET['editar'])) {
    $livro = linha('SELECT * FROM livros WHERE id = ?', [(int) $_GET['editar']]);
    if ($livro) {
        $form = $livro;
        $editandoId = (int) $livro['id'];
    }
}

$busca = trim($_GET['busca'] ?? '');
$sql = 'SELECT l.*, l.exemplares - (SELECT COUNT(*) FROM emprestimos e WHERE e.livro_id = l.id AND e.data_devolucao IS NULL) AS disponiveis
        FROM livros l';
$params = [];
if ($busca !== '') {
    $sql .= ' WHERE l.titulo LIKE :b OR l.autor LIKE :b OR l.isbn LIKE :b';
    $params[':b'] = '%' . $busca . '%';
}
$sql .= ' ORDER BY l.titulo';
$livros = consulta($sql, $params);

cabecalho('Gerenciar Acervo');
?>

    <main class="pagina-lista">
        <section class="cabecalho-lista">
            <h2>Gerenciar acervo</h2>
            <p>Cadastre, consulte, edite e exclua livros em uma única tela.</p>
            <?php exibir_flash(); ?>
        </section>

        <!-- Create / Update -->
        <section class="pagina-form">
            <div class="form-box">
                <h2><?= $editandoId ? 'Editar livro' : 'Cadastrar livro' ?></h2>
                <form id="form-livro" action="crud.php" method="post" enctype="multipart/form-data">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="acao" value="<?= $editandoId ? 'atualizar' : 'criar' ?>">
                    <input type="hidden" name="id" value="<?= $editandoId ?>">

                    <fieldset>
                        <legend>Dados do livro</legend>

                        <div class="campo">
                            <label for="titulo">Título</label>
                            <input type="text" id="titulo" name="titulo" value="<?= h($form['titulo']) ?>" required>
                            <?php erro_campo($erros, 'titulo'); ?>
                        </div>

                        <div class="campo">
                            <label for="autor">Autor</label>
                            <input type="text" id="autor" name="autor" value="<?= h($form['autor']) ?>" required>
                            <?php erro_campo($erros, 'autor'); ?>
                        </div>

                        <div class="campo">
                            <label for="isbn">ISBN</label>
                            <input type="text" id="isbn" name="isbn" value="<?= h($form['isbn']) ?>" placeholder="Ex.: 978-85-333-0227-3">
                            <?php erro_campo($erros, 'isbn'); ?>
                        </div>

                        <div class="campo">
                            <label for="categoria">Categoria</label>
                            <select id="categoria" name="categoria">
                                <?php foreach (CATEGORIAS as $valor => $rotulo): ?>
                                    <option value="<?= h($valor) ?>"<?= $form['categoria'] === $valor ? ' selected' : '' ?>><?= h($rotulo) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php erro_campo($erros, 'categoria'); ?>
                        </div>

                        <div class="campo">
                            <label for="exemplares">Quantidade de exemplares</label>
                            <input type="number" id="exemplares" name="exemplares" min="1" value="<?= h($form['exemplares']) ?>">
                            <?php erro_campo($erros, 'exemplares'); ?>
                        </div>

                        <div class="campo">
                            <label for="descricao">Descrição / sinopse</label>
                            <textarea id="descricao" name="descricao" rows="4"><?= h($form['descricao']) ?></textarea>
                        </div>

                        <div class="campo">
                            <label for="capa">Capa do livro</label>
                            <?php if ($editandoId && !empty($form['capa'])): ?>
                                <img class="capa-preview" src="<?= h(url_capa($form['capa'])) ?>" alt="Capa atual do livro">
                                <div class="campo-checkbox">
                                    <input type="checkbox" id="remover_capa" name="remover_capa" value="1">
                                    <label for="remover_capa">Remover a capa atual</label>
                                </div>
                            <?php endif; ?>
                            <input type="file" id="capa" name="capa" accept="image/jpeg,image/png,image/webp,image/gif">
                            <?php erro_campo($erros, 'capa'); ?>
                            <p class="hint">JPG, PNG, WEBP ou GIF, até 2 MB.<?= $editandoId ? ' Enviar uma nova imagem substitui a atual.' : '' ?></p>
                        </div>
                    </fieldset>

                    <div class="acoes-form">
                        <button type="submit" class="btn btn-primary"><?= $editandoId ? 'Salvar alterações' : 'Cadastrar livro' ?></button>
                        <?php if ($editandoId): ?>
                            <a class="btn btn-secundario" href="crud.php">Cancelar edição</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </section>

        <!-- Read -->
        <section class="cabecalho-lista">
            <form class="form-busca" action="crud.php" method="get">
                <label for="busca">Buscar livro</label>
                <input type="search" id="busca" name="busca" value="<?= h($busca) ?>" placeholder="Título, autor ou ISBN" data-filtro="tbody-livros">
                <button type="submit" class="btn btn-secundario">Buscar</button>
            </form>
        </section>

        <section class="tabela-responsiva">
            <table>
                <caption>Livros cadastrados (<?= count($livros) ?>)</caption>
                <thead>
                    <tr>
                        <th scope="col">Capa</th>
                        <th scope="col">Título</th>
                        <th scope="col">Autor</th>
                        <th scope="col">Categoria</th>
                        <th scope="col">Exemplares</th>
                        <th scope="col">Disponíveis</th>
                        <th scope="col">Ações</th>
                    </tr>
                </thead>
                <tbody id="tbody-livros">
                    <?php if (empty($livros)): ?>
                        <tr class="sem-dados"><td colspan="7">Nenhum livro cadastrado ainda. Use o formulário acima para cadastrar o primeiro.</td></tr>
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
                            <td><?= (int) $l['exemplares'] ?></td>
                            <td><?= (int) $l['disponiveis'] ?></td>
                            <td class="acoes">
                                <a href="crud.php?editar=<?= (int) $l['id'] ?>#form-livro">Editar</a>
                                <form action="crud.php" method="post" class="form-inline" data-confirmar="Excluir o livro &quot;<?= h($l['titulo']) ?>&quot;?">
                                    <?= csrf_campo() ?>
                                    <input type="hidden" name="acao" value="excluir">
                                    <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
                                    <button type="submit" class="btn-excluir">Excluir</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>

<?php rodape(); ?>
