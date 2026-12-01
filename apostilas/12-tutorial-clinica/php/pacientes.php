<?php

function buscar_paciente(PDO $pdo, int $id, bool $bloquear = false): array
{
    $sql = 'SELECT p.*, u.login FROM pacientes p JOIN usuarios u ON u.id = p.id WHERE p.id = ?';
    if ($bloquear) {
        $sql .= ' FOR UPDATE';
    }
    $comando = $pdo->prepare($sql);
    $comando->execute([$id]);
    $paciente = $comando->fetch();
    if (!$paciente) {
        falhar(404, 'Paciente não encontrado.', '/pacientes/');
    }
    return $paciente;
}
