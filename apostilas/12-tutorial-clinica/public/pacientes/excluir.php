<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/pacientes.php';
require __DIR__ . '/../../php/fotos.php';

exigir_perfil('secretaria');
exigir_post();

$id = id_recebido(INPUT_POST);
$pdo->beginTransaction();

try {
    $paciente = buscar_paciente($pdo, $id, true);
    $comando = $pdo->prepare('DELETE FROM usuarios WHERE id = ?');
    $comando->execute([$id]);
    $pdo->commit();
} catch (PDOException $erro) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (($erro->errorInfo[1] ?? null) === 1451) {
        falhar(409, 'Exclua as consultas deste paciente antes de remover seu cadastro.', '/pacientes/detalhes.php?id=' . $id);
    }
    throw $erro;
}

remover_foto($paciente['foto_caminho']);
redirecionar('/pacientes/');
