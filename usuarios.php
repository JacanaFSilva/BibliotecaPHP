<?php
/*
 * CRUD de usuários (PHP + SQLite) — Create, Read, Update e Delete em uma única tela.
 * Acesso: administrador.
 */
require __DIR__ . '/inc/base.php';
$usuario = exigir_perfil(['administrador']);

function validar_usuario(array $post, int $idAtual): array
{
    $dados = [
        'nome'      => trim($post['nome'] ?? ''),
        'email'     => strtolower(trim($post['email'] ?? '')),
        'matricula' => trim($post['matricula'] ?? ''),
        'perfil'    => (string) ($post['perfil'] ?? ''),
        'status'    => (string) ($post['status'] ?? ''),
    ];
    $senha = (string) ($post['senha'] ?? '');
    $erros = [];

    if (tamanho($dados['nome']) < 3) {
        $erros['nome'] = 'Informe o nome completo (mínimo 3 caracteres).';
    }
    if (!email_valido($dados['email'])) {
        $erros['email'] = 'Informe um e-mail válido.';
    } elseif (escalar('SELECT COUNT(*) FROM usuarios WHERE email = ? AND id <> ?', [$dados['email'], $idAtual]) > 0) {
        $erros['email'] = 'Este e-mail já está cadastrado.';
    }
    if (!matricula_valida($dados['matricula'])) {
        $erros['matricula'] = 'Use de 4 a 20 letras, números ou hífen.';
    }
    if (($idAtual === 0 || $senha !== '') && strlen($senha) < 6) {
        $erros['senha'] = 'A senha deve ter no mínimo 6 caracteres.';
    }
    if (!array_key_exists($dados['perfil'], PERFIS)) {
        $erros['perfil'] = 'Escolha um perfil válido.';
    }
    if (!in_array($dados['status'], ['ativo', 'inativo'], true)) {
        $erros['status'] = 'Escolha um status válido.';
    }

    return [$dados, $senha, $erros];
}

$erros = [];
$form = ['nome' => '', 'email' => '', 'matricula' => '', 'perfil' => 'estudante', 'status' => 'ativo'];
$editandoId = 0;

/* ---------- Create / Update / Delete ---------- */
if (e_post()) {
    csrf_validar();
    $acao = $_POST['acao'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($acao === 'criar' || $acao === 'atualizar') {
        $idAtual = $acao === 'atualizar' ? $id : 0;
        [$dados, $senha, $erros] = validar_usuario($_POST, $idAtual);

        if ($acao === 'atualizar') {
            if (!linha('SELECT id FROM usuarios WHERE id = ?', [$id])) {
                flash('erro', 'Usuário não encontrado.');
                redirecionar('usuarios.php');
            }
            if ($id === $usuario['id']) {
                if (!isset($erros['status']) && $dados['status'] === 'inativo') {
                    $erros['status'] = 'Você não pode inativar o próprio usuário.';
                }
                if (!isset($erros['perfil']) && $dados['perfil'] !== 'administrador') {
                    $erros['perfil'] = 'Você não pode alterar o próprio perfil de administrador.';
                }
            }
        }

        if (empty($erros)) {
            if ($acao === 'criar') {
                executar(
                    'INSERT INTO usuarios (nome, email, matricula, senha_hash, perfil, status) VALUES (?, ?, ?, ?, ?, ?)',
                    [$dados['nome'], $dados['email'], $dados['matricula'], password_hash($senha, PASSWORD_DEFAULT), $dados['perfil'], $dados['status']]
                );
                flash('sucesso', 'Usuário cadastrado com sucesso.');
            } else {
                executar(
                    'UPDATE usuarios SET nome = ?, email = ?, matricula = ?, perfil = ?, status = ? WHERE id = ?',
                    [$dados['nome'], $dados['email'], $dados['matricula'], $dados['perfil'], $dados['status'], $id]
                );
                if ($senha !== '') {
                    executar('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash($senha, PASSWORD_DEFAULT), $id]);
                }
                if ($id === $usuario['id']) {
                    $_SESSION['usuario']['nome'] = $dados['nome'];
                }
                flash('sucesso', 'Usuário atualizado com sucesso.');
            }
            redirecionar('usuarios.php');
        }

        $form = $dados;
        $editandoId = $idAtual;
    } elseif ($acao === 'excluir') {
        $alvo = linha('SELECT nome FROM usuarios WHERE id = ?', [$id]);
        if (!$alvo) {
            flash('erro', 'Usuário não encontrado.');
        } elseif ($id === $usuario['id']) {
            flash('erro', 'Você não pode excluir o próprio usuário.');
        } elseif (escalar('SELECT COUNT(*) FROM emprestimos WHERE usuario_id = ? AND data_devolucao IS NULL', [$id]) > 0) {
            flash('erro', 'Não é possível excluir "' . $alvo['nome'] . '": há empréstimos ativos.');
        } else {
            executar('DELETE FROM usuarios WHERE id = ?', [$id]);
            flash('sucesso', 'Usuário excluído com sucesso.');
        }
        redirecionar('usuarios.php');
    }
}

/* ---------- Read ---------- */
if (!e_post() && isset($_GET['editar'])) {
    $alvo = linha('SELECT * FROM usuarios WHERE id = ?', [(int) $_GET['editar']]);
    if ($alvo) {
        $form = $alvo;
        $editandoId = (int) $alvo['id'];
    }
}

$busca = trim($_GET['busca'] ?? '');
$sql = 'SELECT id, nome, email, perfil, status FROM usuarios';
$params = [];
if ($busca !== '') {
    $sql .= ' WHERE nome LIKE :b OR email LIKE :b';
    $params[':b'] = '%' . $busca . '%';
}
$sql .= ' ORDER BY nome';
$usuarios = consulta($sql, $params);

cabecalho('Usuários');
?>

    <main class="pagina-lista">
        <section class="cabecalho-lista">
            <h2>Usuários do sistema</h2>
            <p>Gerencie estudantes, bibliotecários e administradores cadastrados.</p>
            <?php exibir_flash(); ?>
        </section>

        <!-- Create / Update -->
        <section class="pagina-form">
            <div class="form-box">
                <h2><?= $editandoId ? 'Editar usuário' : 'Cadastrar usuário' ?></h2>
                <form id="form-usuario" action="usuarios.php" method="post">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="acao" value="<?= $editandoId ? 'atualizar' : 'criar' ?>">
                    <input type="hidden" name="id" value="<?= $editandoId ?>">

                    <fieldset>
                        <legend>Dados do usuário</legend>

                        <div class="campo">
                            <label for="nome">Nome completo</label>
                            <input type="text" id="nome" name="nome" value="<?= h($form['nome']) ?>" required>
                            <?php erro_campo($erros, 'nome'); ?>
                        </div>

                        <div class="campo">
                            <label for="email">E-mail</label>
                            <input type="email" id="email" name="email" value="<?= h($form['email']) ?>" required>
                            <?php erro_campo($erros, 'email'); ?>
                        </div>

                        <div class="campo">
                            <label for="matricula">Matrícula / registro</label>
                            <input type="text" id="matricula" name="matricula" value="<?= h($form['matricula']) ?>">
                            <?php erro_campo($erros, 'matricula'); ?>
                        </div>

                        <div class="campo">
                            <label for="senha">Senha</label>
                            <input type="password" id="senha" name="senha" autocomplete="new-password">
                            <?php erro_campo($erros, 'senha'); ?>
                            <p class="hint"><?= $editandoId ? 'Deixe em branco para manter a senha atual.' : 'Mínimo de 6 caracteres.' ?></p>
                        </div>

                        <div class="campo">
                            <label for="perfil">Perfil</label>
                            <select id="perfil" name="perfil">
                                <?php foreach (PERFIS as $valor => $rotulo): ?>
                                    <option value="<?= h($valor) ?>"<?= $form['perfil'] === $valor ? ' selected' : '' ?>><?= h($rotulo) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php erro_campo($erros, 'perfil'); ?>
                        </div>

                        <div class="campo">
                            <label for="status">Status</label>
                            <select id="status" name="status">
                                <option value="ativo"<?= $form['status'] === 'ativo' ? ' selected' : '' ?>>Ativo</option>
                                <option value="inativo"<?= $form['status'] === 'inativo' ? ' selected' : '' ?>>Inativo</option>
                            </select>
                            <?php erro_campo($erros, 'status'); ?>
                        </div>
                    </fieldset>

                    <div class="acoes-form">
                        <button type="submit" class="btn btn-primary"><?= $editandoId ? 'Salvar alterações' : 'Cadastrar usuário' ?></button>
                        <?php if ($editandoId): ?>
                            <a class="btn btn-secundario" href="usuarios.php">Cancelar edição</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </section>

        <!-- Read -->
        <section class="cabecalho-lista">
            <form class="form-busca" id="form-busca-usuarios" action="usuarios.php" method="get">
                <label for="busca">Buscar usuário</label>
                <input type="search" id="busca" name="busca" value="<?= h($busca) ?>" placeholder="Nome ou e-mail" data-filtro="tbody-usuarios">
                <button type="submit" class="btn btn-secundario">Buscar</button>
            </form>
        </section>

        <section class="tabela-responsiva">
            <table>
                <caption>Usuários cadastrados (<?= count($usuarios) ?>)</caption>
                <thead>
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">E-mail</th>
                        <th scope="col">Perfil</th>
                        <th scope="col">Status</th>
                        <th scope="col">Ações</th>
                    </tr>
                </thead>
                <tbody id="tbody-usuarios">
                    <?php if (empty($usuarios)): ?>
                        <tr class="sem-dados"><td colspan="5">Nenhum usuário encontrado.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td><?= h($u['nome']) ?></td>
                            <td><?= h($u['email']) ?></td>
                            <td><?= h(PERFIS[$u['perfil']]) ?></td>
                            <td class="<?= $u['status'] === 'ativo' ? 'status-ativo' : 'status-devolvido' ?>"><?= $u['status'] === 'ativo' ? 'Ativo' : 'Inativo' ?></td>
                            <td class="acoes">
                                <a href="usuarios.php?editar=<?= (int) $u['id'] ?>#form-usuario">Editar</a>
                                <form action="usuarios.php" method="post" class="form-inline" data-confirmar="Excluir o usuário &quot;<?= h($u['nome']) ?>&quot;?">
                                    <?= csrf_campo() ?>
                                    <input type="hidden" name="acao" value="excluir">
                                    <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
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
