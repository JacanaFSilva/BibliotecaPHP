<?php
require __DIR__ . '/inc/base.php';

if ($logado = usuario_logado()) {
    redirecionar(painel_do_perfil($logado['perfil']));
}

$erros = [];
$v = ['nome' => '', 'email' => '', 'matricula' => ''];

if (e_post()) {
    csrf_validar();
    $v['nome'] = trim($_POST['nome'] ?? '');
    $v['email'] = strtolower(trim($_POST['email'] ?? ''));
    $v['matricula'] = trim($_POST['matricula'] ?? '');
    $senha = (string) ($_POST['senha'] ?? '');
    $confirmar = (string) ($_POST['confirmar-senha'] ?? '');

    if (tamanho($v['nome']) < 3) {
        $erros['nome'] = 'Informe o nome completo (mínimo 3 caracteres).';
    }
    if (!email_valido($v['email'])) {
        $erros['email'] = 'Informe um e-mail válido.';
    } elseif (escalar('SELECT COUNT(*) FROM usuarios WHERE email = ?', [$v['email']]) > 0) {
        $erros['email'] = 'Este e-mail já está cadastrado.';
    }
    if (!matricula_valida($v['matricula'])) {
        $erros['matricula'] = 'Use de 4 a 20 letras, números ou hífen.';
    }
    if (strlen($senha) < 6) {
        $erros['senha'] = 'A senha deve ter no mínimo 6 caracteres.';
    }
    if ($confirmar !== $senha) {
        $erros['confirmar-senha'] = 'As senhas não conferem.';
    }
    if (empty($erros)) {
        executar(
            'INSERT INTO usuarios (nome, email, matricula, senha_hash, perfil, status) VALUES (?, ?, ?, ?, ?, ?)',
            [$v['nome'], $v['email'], $v['matricula'], password_hash($senha, PASSWORD_DEFAULT), 'estudante', 'ativo']
        );
        redirecionar('login.php?cadastro=ok');
    }
}

cabecalho('Cadastro');
?>

    <main class="auth-page">
        <section class="form-box">
            <h2>Criar conta</h2>
            <p>Preencha os dados abaixo para se cadastrar no sistema da biblioteca.</p>

            <form id="form-cadastro" action="cadastro.php" method="post">
                <?= csrf_campo() ?>
                <fieldset>
                    <legend>Dados pessoais</legend>

                    <div class="campo">
                        <label for="nome">Nome completo</label>
                        <input type="text" id="nome" name="nome" value="<?= h($v['nome']) ?>" required>
                        <?php erro_campo($erros, 'nome'); ?>
                    </div>

                    <div class="campo">
                        <label for="email">E-mail</label>
                        <input type="email" id="email" name="email" value="<?= h($v['email']) ?>" required>
                        <?php erro_campo($erros, 'email'); ?>
                    </div>

                    <div class="campo">
                        <label for="matricula">Matrícula / Registro</label>
                        <input type="text" id="matricula" name="matricula" value="<?= h($v['matricula']) ?>" placeholder="Ex.: 2026001234">
                        <?php erro_campo($erros, 'matricula'); ?>
                    </div>

                    <div class="campo">
                        <label for="senha">Senha</label>
                        <input type="password" id="senha" name="senha" minlength="6" required>
                        <?php erro_campo($erros, 'senha'); ?>
                         <p class="hint"><?= $editandoId ? '' : 'Mínimo de 6 caracteres.' ?></p>
                    </div>

                    <div class="campo">
                        <label for="confirmar-senha">Confirmar senha</label>
                        <input type="password" id="confirmar-senha" name="confirmar-senha" minlength="6" required>
                        <?php erro_campo($erros, 'confirmar-senha'); ?>
                    </div>
                </fieldset>

                <p class="hint">Este cadastro cria contas de estudante. Contas de bibliotecário e administrador são criadas pela administração da biblioteca.</p>

                <button type="submit" class="btn btn-primary">Criar conta</button>
            </form>

            <p class="form-links">
                Já tem conta? <a href="login.php">Fazer login</a>.
            </p>
        </section>
    </main>

<?php rodape(); ?>
