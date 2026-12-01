<?php

require __DIR__ . '/funcoes.php';

session_start([
    'use_strict_mode' => 1,
    'cookie_httponly' => 1,
    'cookie_samesite' => 'Lax',
]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

$usuarioLogado = null;

try {
    require __DIR__ . '/../config/conexao.php';
} catch (PDOException $erro) {
    falhar(500, 'Não foi possível conectar ao MySQL. Confira o banco e a conexão.');
}

if (isset($_SESSION['usuario_id'])) {
    $comando = $pdo->prepare('SELECT id, login, perfil FROM usuarios WHERE id = ?');
    $comando->execute([$_SESSION['usuario_id']]);
    $usuarioLogado = $comando->fetch();

    if (!$usuarioLogado) {
        unset($_SESSION['usuario_id']);
    }
}
