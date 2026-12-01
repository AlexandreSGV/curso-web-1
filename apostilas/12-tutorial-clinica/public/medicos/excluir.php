<?php

require __DIR__ . '/../../php/inicio.php';

exigir_perfil('secretaria');
exigir_post();

$id = id_recebido(INPUT_POST);
$comando = $pdo->prepare("DELETE FROM usuarios WHERE id = ? AND perfil = 'medico'");

try {
    $comando->execute([$id]);
} catch (PDOException $erro) {
    if (($erro->errorInfo[1] ?? null) === 1451) {
        falhar(409, 'Exclua as consultas deste médico antes de remover seu cadastro.', '/medicos/detalhes.php?id=' . $id);
    }
    throw $erro;
}

if ($comando->rowCount() === 0) {
    falhar(404, 'Médico não encontrado.', '/medicos/');
}
redirecionar('/medicos/');
