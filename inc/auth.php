<?php
/* Autenticação e controle de acesso por perfil. */
declare(strict_types=1);

function usuario_logado(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function painel_do_perfil(string $perfil): string
{
    $paineis = [
        'estudante'     => 'dashboard-estudante.php',
        'bibliotecario' => 'dashboard-bibliotecario.php',
        'administrador' => 'dashboard-admin.php',
    ];
    return $paineis[$perfil] ?? 'index.php';
}

// Barra quem não está logado ou não tem o perfil exigido; devolve o usuário da sessão.
function exigir_perfil(array $perfis): array
{
    $u = usuario_logado();
    if ($u === null) {
        redirecionar('login.php?acesso=negado');
    }
    if (!in_array($u['perfil'], $perfis, true)) {
        flash('erro', 'Acesso negado: seu perfil não tem permissão para acessar essa página.');
        redirecionar(painel_do_perfil($u['perfil']));
    }
    return $u;
}

function iniciar_sessao_usuario(array $usuario): void
{
    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id'     => (int) $usuario['id'],
        'nome'   => $usuario['nome'],
        'perfil' => $usuario['perfil'],
    ];
}
