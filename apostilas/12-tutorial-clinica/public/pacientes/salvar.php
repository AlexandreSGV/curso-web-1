<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/pacientes.php';
require __DIR__ . '/../../php/contas.php';
require __DIR__ . '/../../php/fotos.php';

exigir_perfil('secretaria');
exigir_post();

$id = isset($_POST['id']) ? id_recebido(INPUT_POST) : null;
$nome = texto_post('nome');
$telefone = texto_post('telefone');
$login = texto_post('login');
$senha = (string) filter_input(INPUT_POST, 'senha');
$formulario = $id ? '/pacientes/form.php?id=' . $id : '/pacientes/form.php';

if (!texto_valido($nome, 100) || !texto_valido($telefone, 20)) {
    falhar(422, 'Preencha o nome e o telefone.', $formulario);
}
if (!login_valido($login)) {
    falhar(422, 'Use letras sem acento, números, ponto, hífen ou sublinhado no usuário.', $formulario);
}
if (($id === null || $senha !== '') && !senha_valida($senha)) {
    falhar(422, 'Informe uma senha de até 72 bytes.', $formulario);
}

$fotoNova = null;
$fotoAnterior = null;
$pdo->beginTransaction();

try {
    if ($id !== null) {
        $paciente = buscar_paciente($pdo, $id, true);
        $fotoAnterior = $paciente['foto_caminho'];
    }
    $fotoNova = salvar_foto($_FILES['foto'] ?? null);
    $caminho = $fotoNova ?? $fotoAnterior;
    if ($caminho === null) {
        throw new InvalidArgumentException('Escolha uma foto de perfil.');
    }

    $idConta = salvar_conta($pdo, $id, 'paciente', $login, $senha);
    if ($id === null) {
        $comando = $pdo->prepare('INSERT INTO pacientes (nome, telefone, foto_caminho, id) VALUES (?, ?, ?, ?)');
    } else {
        $comando = $pdo->prepare('UPDATE pacientes SET nome = ?, telefone = ?, foto_caminho = ? WHERE id = ?');
    }
    $comando->execute([$nome, $telefone, $caminho, $idConta]);
    $pdo->commit();
} catch (Throwable $erro) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    remover_foto($fotoNova);

    if ($erro instanceof InvalidArgumentException) {
        falhar(422, $erro->getMessage(), $formulario);
    }
    if ($erro instanceof PDOException && ($erro->errorInfo[1] ?? null) === 1062) {
        falhar(422, 'Já existe uma conta com esse usuário.', $formulario);
    }
    if ($erro instanceof RuntimeException && !$erro instanceof PDOException) {
        falhar(500, $erro->getMessage(), $formulario);
    }
    throw $erro;
}

if ($fotoNova !== null) {
    remover_foto($fotoAnterior);
}
redirecionar('/pacientes/detalhes.php?id=' . $idConta);
