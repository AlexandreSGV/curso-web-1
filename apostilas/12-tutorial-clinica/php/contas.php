<?php

function login_valido(string $login): bool
{
    return preg_match('/\A[a-zA-Z0-9._-]{1,50}\z/', $login) === 1;
}

function senha_valida(string $senha): bool
{
    return $senha !== '' && strlen($senha) <= 72 && !str_contains($senha, "\0");
}

function salvar_conta(PDO $pdo, ?int $id, string $perfil, string $login, string $senha): int
{
    if ($id === null) {
        $comando = $pdo->prepare('INSERT INTO usuarios (perfil, login, senha_hash) VALUES (?, ?, ?)');
        $comando->execute([$perfil, $login, password_hash($senha, PASSWORD_DEFAULT)]);
        return (int) $pdo->lastInsertId();
    }

    if ($senha === '') {
        $comando = $pdo->prepare('UPDATE usuarios SET login = ? WHERE id = ?');
        $comando->execute([$login, $id]);
    } else {
        $comando = $pdo->prepare('UPDATE usuarios SET login = ?, senha_hash = ? WHERE id = ?');
        $comando->execute([$login, password_hash($senha, PASSWORD_DEFAULT), $id]);
    }
    return $id;
}
