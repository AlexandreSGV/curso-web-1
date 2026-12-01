<?php

function buscar_medico(PDO $pdo, int $id, bool $bloquear = false): array
{
    $sql = 'SELECT m.*, u.login FROM medicos m JOIN usuarios u ON u.id = m.id WHERE m.id = ?';
    if ($bloquear) {
        $sql .= ' FOR UPDATE';
    }
    $comando = $pdo->prepare($sql);
    $comando->execute([$id]);
    $medico = $comando->fetch();
    if (!$medico) {
        falhar(404, 'Médico não encontrado.', '/medicos/');
    }
    return $medico;
}
