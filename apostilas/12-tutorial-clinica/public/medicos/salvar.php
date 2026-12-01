<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/medicos.php';
require __DIR__ . '/../../php/contas.php';

exigir_perfil('secretaria');
exigir_post();

$id = isset($_POST['id']) ? id_recebido(INPUT_POST) : null;
$nome = texto_post('nome');
$crm = texto_post('crm');
$especialidade = texto_post('especialidade');
$login = texto_post('login');
$senha = (string) filter_input(INPUT_POST, 'senha');
$formulario = $id ? '/medicos/form.php?id=' . $id : '/medicos/form.php';

if (!texto_valido($nome, 100) || !texto_valido($crm, 20) || !texto_valido($especialidade, 100)) {
    falhar(422, 'Preencha o nome, o CRM e a especialidade.', $formulario);
}
if (!login_valido($login)) {
    falhar(422, 'Use letras sem acento, números, ponto, hífen ou sublinhado no usuário.', $formulario);
}
if (($id === null || $senha !== '') && !senha_valida($senha)) {
    falhar(422, 'Informe uma senha de até 72 bytes.', $formulario);
}

$pdo->beginTransaction();

try {
    if ($id !== null) {
        buscar_medico($pdo, $id, true);
    }
    $idConta = salvar_conta($pdo, $id, 'medico', $login, $senha);
    if ($id === null) {
        $comando = $pdo->prepare('INSERT INTO medicos (nome, crm, especialidade, id) VALUES (?, ?, ?, ?)');
    } else {
        $comando = $pdo->prepare('UPDATE medicos SET nome = ?, crm = ?, especialidade = ? WHERE id = ?');
    }
    $comando->execute([$nome, $crm, $especialidade, $idConta]);
    $pdo->commit();
} catch (PDOException $erro) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (($erro->errorInfo[1] ?? null) === 1062) {
        falhar(422, 'Já existe uma conta com esse usuário ou um médico com esse CRM.', $formulario);
    }
    throw $erro;
}

redirecionar('/medicos/detalhes.php?id=' . $idConta);
