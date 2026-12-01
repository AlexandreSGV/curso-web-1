<?php

function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirecionar(string $endereco, int $status = 303): void
{
    header('Location: ' . $endereco, true, $status);
    exit;
}

function falhar(int $status, string $mensagem, string $voltar = '/'): void
{
    global $usuarioLogado;

    http_response_code($status);
    $titulo = 'Atenção';
    require __DIR__ . '/layout/cabecalho.php';
    echo '<p role="alert">' . e($mensagem) . '</p>';
    echo '<p><a href="' . e($voltar) . '">Voltar</a></p>';
    require __DIR__ . '/layout/rodape.php';
    exit;
}

function id_recebido(int $origem, string $campo = 'id'): int
{
    $id = filter_input($origem, $campo, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) {
        falhar(400, 'Informe um ID válido.');
    }
    return $id;
}

function texto_post(string $campo): string
{
    return trim((string) filter_input(INPUT_POST, $campo));
}

function texto_valido(string $valor, int $limite): bool
{
    return $valor !== '' && mb_check_encoding($valor, 'UTF-8') && mb_strlen($valor, 'UTF-8') <= $limite;
}

function exigir_login(): array
{
    global $usuarioLogado;

    if (!$usuarioLogado) {
        redirecionar('/login.php', 302);
    }
    return $usuarioLogado;
}

function exigir_perfil(string $perfil): array
{
    $usuario = exigir_login();
    if ($usuario['perfil'] !== $perfil) {
        falhar(403, 'Seu perfil não tem acesso a esta operação.', '/consultas/');
    }
    return $usuario;
}

function campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function exigir_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        falhar(405, 'Envie a operação pelo formulário.');
    }
    if (!hash_equals($_SESSION['csrf'], texto_post('csrf'))) {
        falhar(403, 'Abra o formulário novamente e repita a operação.');
    }
}
