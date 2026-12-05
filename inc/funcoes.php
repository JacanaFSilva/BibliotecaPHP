<?php
/* Funções utilitárias usadas por todas as páginas. */
declare(strict_types=1);

date_default_timezone_set('America/Sao_Paulo');

const CATEGORIAS = [
    'literatura' => 'Literatura brasileira',
    'ficcao'     => 'Ficção',
    'tecnologia' => 'Tecnologia',
    'historia'   => 'História',
    'outros'     => 'Outros',
];

const PERFIS = [
    'estudante'     => 'Estudante',
    'bibliotecario' => 'Bibliotecário',
    'administrador' => 'Administrador',
];

const ROTULO_STATUS = ['ativo' => 'Ativo', 'atrasado' => 'Atrasado', 'devolvido' => 'Devolvido'];
const PRAZO_DIAS = 14;

const CAPA_PASTA = 'uploads/capas';
const CAPA_TAMANHO_MAX = 2 * 1024 * 1024; // 2 MB
const CAPA_TIPOS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

/* ---------- Saída segura e datas ---------- */
function h($texto): string
{
    return htmlspecialchars((string) ($texto ?? ''), ENT_QUOTES, 'UTF-8');
}

function hoje(): string
{
    return date('Y-m-d');
}

function somar_dias(string $iso, int $dias): string
{
    return date('Y-m-d', strtotime($iso . ' ' . ($dias >= 0 ? '+' : '') . $dias . ' days'));
}

function formatar_data(?string $iso): string
{
    if (!$iso) {
        return '—';
    }
    $p = explode('-', substr($iso, 0, 10));
    return count($p) === 3 ? $p[2] . '/' . $p[1] . '/' . $p[0] : $iso;
}

/* ---------- Validação ---------- */
function tamanho(string $texto): int
{
    return (int) preg_match_all('/./us', $texto);
}

function email_valido(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function matricula_valida(string $m): bool
{
    return $m === '' || preg_match('/^[A-Za-z0-9-]{4,20}$/', $m) === 1;
}

function erro_campo(array $erros, string $campo): void
{
    if (isset($erros[$campo])) {
        echo '<small class="erro-campo">' . h($erros[$campo]) . '</small>';
    }
}

/* ---------- Navegação e mensagens ---------- */
function redirecionar(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash(string $tipo, string $texto): void
{
    $_SESSION['flash'] = ['tipo' => $tipo, 'texto' => $texto];
}

function exibir_flash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    echo '<p class="msg msg-' . h($f['tipo']) . '" role="status">' . h($f['texto']) . '</p>';
}

function e_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_validar(): void
{
    $enviado = (string) ($_POST['csrf'] ?? '');
    if (!hash_equals(csrf_token(), $enviado)) {
        http_response_code(400);
        exit('Requisição inválida (token de segurança). Volte à página anterior, recarregue e tente novamente.');
    }
}

/* ---------- Acesso ao banco ---------- */
function consulta(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function linha(string $sql, array $params = []): ?array
{
    $r = consulta($sql, $params);
    return $r[0] ?? null;
}

function escalar(string $sql, array $params = []): int
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return (int) $st->fetchColumn();
}

function executar(string $sql, array $params = []): int
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->rowCount();
}

/* ---------- Regras de empréstimo ---------- */
// Cálculo do status: devolvido, atrasado ou ativo (usado em SQL)
function sql_status(): string
{
    return "CASE WHEN e.data_devolucao IS NOT NULL THEN 'devolvido' WHEN e.prazo < '" . hoje() . "' THEN 'atrasado' ELSE 'ativo' END";
}

function emprestimos_ativos_do_livro(int $livroId): int
{
    return escalar('SELECT COUNT(*) FROM emprestimos WHERE livro_id = ? AND data_devolucao IS NULL', [$livroId]);
}

// Retorna [sucesso, mensagem]
function registrar_emprestimo(int $livroId, int $usuarioId): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $livro = linha('SELECT id, titulo, exemplares FROM livros WHERE id = ?', [$livroId]);
        $usuario = linha('SELECT status FROM usuarios WHERE id = ?', [$usuarioId]);

        if (!$livro) {
            $pdo->rollBack();
            return [false, 'Livro não encontrado.'];
        }
        if (!$usuario || $usuario['status'] !== 'ativo') {
            $pdo->rollBack();
            return [false, 'Sua conta não está ativa.'];
        }
        if (emprestimos_ativos_do_livro($livroId) >= (int) $livro['exemplares']) {
            $pdo->rollBack();
            return [false, '"' . $livro['titulo'] . '" não possui exemplares disponíveis.'];
        }
        if (escalar('SELECT COUNT(*) FROM emprestimos WHERE livro_id = ? AND usuario_id = ? AND data_devolucao IS NULL', [$livroId, $usuarioId]) > 0) {
            $pdo->rollBack();
            return [false, 'Você já possui um empréstimo ativo de "' . $livro['titulo'] . '".'];
        }

        $prazo = somar_dias(hoje(), PRAZO_DIAS);
        executar('INSERT INTO emprestimos (livro_id, usuario_id, data_emprestimo, prazo) VALUES (?, ?, ?, ?)', [$livroId, $usuarioId, hoje(), $prazo]);
        $pdo->commit();
        return [true, 'Empréstimo de "' . $livro['titulo'] . '" registrado. Devolução até ' . formatar_data($prazo) . '.'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/* ---------- Upload da capa do livro ---------- */
// Endereço público da capa (ou null quando o livro não tem capa)
function url_capa(?string $arquivo): ?string
{
    return $arquivo ? CAPA_PASTA . '/' . rawurlencode(basename($arquivo)) : null;
}

// Retorna a mensagem de erro, ou null quando não há envio ou o arquivo é válido.
function validar_capa(?array $arquivo): ?string
{
    if ($arquivo === null || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($arquivo['error'] === UPLOAD_ERR_INI_SIZE || $arquivo['error'] === UPLOAD_ERR_FORM_SIZE) {
        return 'A imagem excede o tamanho máximo de 2 MB.';
    }
    if ($arquivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($arquivo['tmp_name'])) {
        return 'Falha no envio da imagem. Tente novamente.';
    }
    if ($arquivo['size'] > CAPA_TAMANHO_MAX) {
        return 'A imagem excede o tamanho máximo de 2 MB.';
    }
    // O tipo é descoberto pelo conteúdo do arquivo, nunca pelo nome ou pelo tipo informado pelo navegador
    $info = @getimagesize($arquivo['tmp_name']);
    if ($info === false || !isset(CAPA_TIPOS[$info['mime']])) {
        return 'Arquivo inválido: envie uma imagem JPG, PNG, WEBP ou GIF.';
    }
    return null;
}

// Move a imagem já validada para a pasta de capas e devolve o nome do arquivo salvo.
function salvar_capa(array $arquivo): string
{
    $pasta = __DIR__ . '/../' . CAPA_PASTA;
    if (!is_dir($pasta)) {
        @mkdir($pasta, 0775, true);
    }
    $mime = getimagesize($arquivo['tmp_name'])['mime'];
    $nome = bin2hex(random_bytes(16)) . '.' . CAPA_TIPOS[$mime];
    if (!move_uploaded_file($arquivo['tmp_name'], $pasta . '/' . $nome)) {
        throw new RuntimeException('Não foi possível gravar a imagem. Verifique a permissão da pasta uploads/capas.');
    }
    return $nome;
}

function apagar_capa(?string $arquivo): void
{
    if (!$arquivo) {
        return;
    }
    $caminho = __DIR__ . '/../' . CAPA_PASTA . '/' . basename($arquivo);
    if (is_file($caminho)) {
        @unlink($caminho);
    }
}
