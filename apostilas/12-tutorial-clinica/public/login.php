<?php

require __DIR__ . '/../php/inicio.php';
require __DIR__ . '/../php/contas.php';

if ($usuarioLogado) {
    redirecionar('/consultas/', 302);
}

$login = '';
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_post();
    $login = texto_post('login');
    $senha = (string) filter_input(INPUT_POST, 'senha');

    $comando = $pdo->prepare('SELECT id, senha_hash FROM usuarios WHERE login = ?');
    $comando->execute([$login]);
    $conta = $comando->fetch();

    if ($conta && senha_valida($senha) && password_verify($senha, $conta['senha_hash'])) {
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = $conta['id'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        redirecionar('/consultas/');
    }

    http_response_code(401);
    $erro = 'Usuário ou senha inválidos.';
}

$titulo = 'Entrar';
require __DIR__ . '/../php/layout/cabecalho.php';
?>

<?php if ($erro): ?>
    <p role="alert" class="text-red-800"><?= e($erro) ?></p>
<?php endif; ?>

<form method="post" action="/login.php" class="max-w-sm space-y-4">
    <?= campo_csrf() ?>
    <label>Usuário <input name="login" value="<?= e($login) ?>" autocomplete="username" maxlength="50" required></label>
    <label>Senha <input type="password" name="senha" autocomplete="current-password" required></label>
    <button>Entrar</button>
</form>

<?php require __DIR__ . '/../php/layout/rodape.php'; ?>
