<?php
/* Conexão com o banco SQLite (arquivo data/biblioteca.sqlite, criado automaticamente). */
declare(strict_types=1);

if (!extension_loaded('pdo_sqlite')) {
    http_response_code(500);
    exit('A extensão pdo_sqlite do PHP não está habilitada. No php.ini, ative a linha "extension=pdo_sqlite" e reinicie o servidor.');
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $pasta = __DIR__ . '/../data';
    if (!is_dir($pasta)) {
        @mkdir($pasta, 0775, true);
    }

    try {
        $pdo = new PDO('sqlite:' . $pasta . '/biblioteca.sqlite');
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Não foi possível abrir o banco de dados. Verifique se a pasta "data" tem permissão de escrita.');
    }

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    criar_esquema($pdo);
    return $pdo;
}

function criar_esquema(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS usuarios (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            nome        TEXT NOT NULL,
            email       TEXT NOT NULL UNIQUE,
            matricula   TEXT,
            senha_hash  TEXT NOT NULL,
            perfil      TEXT NOT NULL CHECK (perfil IN ('estudante','bibliotecario','administrador')),
            status      TEXT NOT NULL DEFAULT 'ativo' CHECK (status IN ('ativo','inativo')),
            criado_em   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS livros (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            titulo      TEXT NOT NULL,
            autor       TEXT NOT NULL,
            isbn        TEXT,
            categoria   TEXT NOT NULL,
            exemplares  INTEGER NOT NULL CHECK (exemplares >= 1),
            descricao   TEXT,
            capa        TEXT,
            criado_em   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Bancos criados antes do upload de capas não têm a coluna: adiciona sem perder dados
    $colunas = array_column($pdo->query('PRAGMA table_info(livros)')->fetchAll(), 'name');
    if (!in_array('capa', $colunas, true)) {
        $pdo->exec('ALTER TABLE livros ADD COLUMN capa TEXT');
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS emprestimos (
            id               INTEGER PRIMARY KEY AUTOINCREMENT,
            livro_id         INTEGER NOT NULL REFERENCES livros(id) ON DELETE CASCADE,
            usuario_id       INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
            data_emprestimo  TEXT NOT NULL,
            prazo            TEXT NOT NULL,
            data_devolucao   TEXT
        )
    ");

    // Único registro inicial: a conta de administrador, necessária para o primeiro acesso.
    $total = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    if ($total === 0) {
        $st = $pdo->prepare('INSERT INTO usuarios (nome, email, matricula, senha_hash, perfil, status) VALUES (?, ?, ?, ?, ?, ?)');
        $st->execute(['Administrador', 'admin@biblioteca.com', 'ADM-001', password_hash('admin123', PASSWORD_DEFAULT), 'administrador', 'ativo']);
    }
}
