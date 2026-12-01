<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/consultas.php';

$usuario = exigir_perfil('secretaria');
exigir_post();

$id = isset($_POST['id']) ? id_recebido(INPUT_POST) : null;
$pacienteId = id_recebido(INPUT_POST, 'paciente_id');
$medicoId = id_recebido(INPUT_POST, 'medico_id');
$valorData = texto_post('data_hora');
$formulario = $id ? '/consultas/form.php?id=' . $id : '/consultas/form.php';

if (!preg_match('/\A[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}\z/', $valorData)) {
    falhar(422, 'Informe uma data e hora válidas.', $formulario);
}
$dataHora = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $valorData);
if (!$dataHora || $dataHora->format('Y-m-d\TH:i') !== $valorData) {
    falhar(422, 'Informe uma data e hora válidas.', $formulario);
}

try {
    if ($id === null) {
        $comando = $pdo->prepare("INSERT INTO consultas (paciente_id, medico_id, data_hora, anotacoes) VALUES (?, ?, ?, '')");
        $comando->execute([$pacienteId, $medicoId, $dataHora->format('Y-m-d H:i:s')]);
        $id = (int) $pdo->lastInsertId();
    } else {
        buscar_consulta($pdo, $usuario, $id);
        $comando = $pdo->prepare('UPDATE consultas SET paciente_id = ?, medico_id = ?, data_hora = ? WHERE id = ?');
        $comando->execute([$pacienteId, $medicoId, $dataHora->format('Y-m-d H:i:s'), $id]);
    }
} catch (PDOException $erro) {
    if (($erro->errorInfo[1] ?? null) === 1452) {
        falhar(422, 'Selecione um médico e um paciente cadastrados.', $formulario);
    }
    throw $erro;
}

redirecionar('/consultas/detalhes.php?id=' . $id);
