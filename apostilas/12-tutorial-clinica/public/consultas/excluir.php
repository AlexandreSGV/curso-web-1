<?php

require __DIR__ . '/../../php/inicio.php';

exigir_perfil('secretaria');
exigir_post();

$id = id_recebido(INPUT_POST);
$comando = $pdo->prepare('DELETE FROM consultas WHERE id = ?');
$comando->execute([$id]);

if ($comando->rowCount() === 0) {
    falhar(404, 'Consulta não encontrada.', '/consultas/');
}
redirecionar('/consultas/');
