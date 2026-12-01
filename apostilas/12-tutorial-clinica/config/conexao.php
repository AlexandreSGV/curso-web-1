<?php

$config = ['porta' => 3306, 'usuario' => 'root', 'senha' => 'root'];
$arquivoLocal = __DIR__ . '/conexao.local.php';

if (is_file($arquivoLocal)) {
    $config = require $arquivoLocal;
}

$porta = $config['porta'];
$pdo = new PDO(
    "mysql:host=127.0.0.1;port=$porta;dbname=clinica_web1;charset=utf8mb4",
    $config['usuario'],
    $config['senha'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);
