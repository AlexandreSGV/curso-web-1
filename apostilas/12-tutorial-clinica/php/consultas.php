<?php

const SELECT_CONSULTAS = 'SELECT c.*, m.nome AS medico, p.nome AS paciente
    FROM consultas c
    JOIN medicos m ON m.id = c.medico_id
    JOIN pacientes p ON p.id = c.paciente_id';

function filtro_consultas(array $usuario): array
{
    return match ($usuario['perfil']) {
        'secretaria' => ['1 = 1', []],
        'medico' => ['c.medico_id = ?', [$usuario['id']]],
        'paciente' => ['c.paciente_id = ?', [$usuario['id']]],
    };
}

function buscar_consulta(PDO $pdo, array $usuario, int $id): array
{
    [$filtro, $parametros] = filtro_consultas($usuario);
    $comando = $pdo->prepare(SELECT_CONSULTAS . " WHERE $filtro AND c.id = ?");
    $parametros[] = $id;
    $comando->execute($parametros);
    $consulta = $comando->fetch();

    if (!$consulta) {
        falhar(404, 'Consulta não encontrada.', '/consultas/');
    }
    return $consulta;
}

function formatar_data_hora(string $dataHora): string
{
    return (new DateTimeImmutable($dataHora))->format('d/m/Y H:i');
}
