<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/pacientes.php';
require __DIR__ . '/../../php/fotos.php';

exigir_perfil('secretaria');
$paciente = buscar_paciente($pdo, id_recebido(INPUT_GET));
$arquivo = arquivo_foto($paciente['foto_caminho']);

if (!is_file($arquivo)) {
    falhar(404, 'Foto não encontrada.', '/pacientes/');
}

$tipo = pathinfo($arquivo, PATHINFO_EXTENSION) === 'png' ? 'image/png' : 'image/jpeg';
header('Content-Type: ' . $tipo);
header('X-Content-Type-Options: nosniff');
readfile($arquivo);
