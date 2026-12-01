<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/consultas.php';

$usuario = exigir_login();
if ($usuario['perfil'] === 'paciente') {
    falhar(403, 'Seu perfil não pode editar anotações.', '/consultas/');
}
exigir_post();

$id = id_recebido(INPUT_POST);
buscar_consulta($pdo, $usuario, $id);
$anotacoes = texto_post('anotacoes');

if ($anotacoes !== '' && !texto_valido($anotacoes, 5000)) {
    falhar(422, 'Escreva uma anotação de até 5.000 caracteres.', '/consultas/detalhes.php?id=' . $id);
}

[$filtro, $parametros] = filtro_consultas($usuario);
$comando = $pdo->prepare("UPDATE consultas c SET c.anotacoes = ? WHERE c.id = ? AND $filtro");
$comando->execute([$anotacoes, $id, ...$parametros]);

redirecionar('/consultas/detalhes.php?id=' . $id);
