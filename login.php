<?php
require __DIR__ . '/inc/base.php';

if ($logado = usuario_logado()) {
    redirecionar(painel_do_perfil($logado['perfil']));
}

$erro = '';
$email = '';

if (e_post()) {
    csrf_validar();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $senha = (string) ($_POST['senha'] ?? '');

    if (!email_valido($email) || strlen($senha) < 6) {
        $erro = 'Informe um e-mail válido e uma senha com no mínimo 6 caracteres.';
    } else {
        $usuario = linha('SELECT * FROM usuarios WHERE email = ?', [$email]);

        if (!$usuario || !password_verify($senha, $usuario['senha_hash'])) {
            $erro = 'E-mail ou senha incorretos.';
        } elseif ($usuario['status'] !== 'ativo') {
            $erro = 'Esta conta está inativa. Procure a administração.';
        } else {
            iniciar_sessao_usuario($usuario);
            redirecionar(painel_do_perfil($usuario['perfil']));
        }
    }
} elseif (($_GET['acesso'] ?? '') === 'negado') {
    $erro = 'Faça login com suas credenciais para acessar esta página.';
}

cabecalho('Login');
?>

    <main class="auth-page">
        <section class="form-box">
            <h2>Entrar no sistema</h2>
            <p>Use suas credenciais para acessar automaticamente o painel correspondente ao seu perfil.</p>

            <?php if ($erro !== ''): ?>
                <p id="msg-login" class="msg msg-erro" role="alert"><?= h($erro) ?></p>
            <?php elseif (($_GET['cadastro'] ?? '') === 'ok'): ?>
                <p id="msg-login" class="msg msg-sucesso" role="status">Cadastro realizado com sucesso! Faça login para continuar.</p>
            <?php elseif (($_GET['saiu'] ?? '') === '1'): ?>
                <p id="msg-login" class="msg msg-sucesso" role="status">Você saiu do sistema.</p>
            <?php endif; ?>

            <form id="form-login" action="login.php" method="post">
                <?= csrf_campo() ?>
                <fieldset>
                    <legend>Dados de acesso</legend>

                    <div class="campo">
                        <label for="email">E-mail</label>
                        <input type="email" id="email" name="email" value="<?= h($email) ?>" placeholder="seuemail@exemplo.com" required>
                    </div>

                    <div class="campo">
                        <label for="senha">Senha</label>
                        <input type="password" id="senha" name="senha" minlength="6" required>
                    </div>
                </fieldset>

                <button type="submit" class="btn btn-primary">Entrar</button>
            </form>

            <p class="form-links">
                Ainda não tem conta? <a href="cadastro.php">Cadastre-se como estudante</a>.
            </p>
        </section>
    </main>

<?php rodape(); ?>
