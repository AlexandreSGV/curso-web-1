<?php

require __DIR__ . '/../php/contas.php';
require __DIR__ . '/../php/fotos.php';

$senha = 'clinica123';
$fotosCriadas = [];

try {
    require __DIR__ . '/../config/conexao.php';
    if ($pdo->query('SELECT EXISTS(SELECT 1 FROM usuarios)')->fetchColumn()) {
        exit("O banco já contém cadastros. A carga inicial só roda em um banco vazio.\n");
    }

    preparar_pasta_fotos();
    $pdo->beginTransaction();
    salvar_conta($pdo, null, 'secretaria', 'secretaria', $senha);

    $pacientes = [
        ['paciente.ana', 'Ana Lima', '(00) 90000-0001', 'ana.jpg'],
        ['paciente.bruno', 'Bruno Melo', '(00) 90000-0002', 'bruno.jpg'],
    ];
    $inserirPaciente = $pdo->prepare('INSERT INTO pacientes (id, nome, telefone, foto_caminho) VALUES (?, ?, ?, ?)');
    $idsPacientes = [];

    foreach ($pacientes as [$login, $nome, $telefone, $foto]) {
        $caminho = novo_caminho_foto('jpg');
        $fotosCriadas[] = $caminho;
        if (!@copy(__DIR__ . '/fotos/' . $foto, arquivo_foto($caminho))) {
            throw new RuntimeException('Não foi possível copiar as fotos de demonstração.');
        }
        $id = salvar_conta($pdo, null, 'paciente', $login, $senha);
        $inserirPaciente->execute([$id, $nome, $telefone, $caminho]);
        $idsPacientes[$login] = $id;
    }

    $medicos = [
        ['medico.clara', 'Clara Costa', 'CRM-FICT 01', 'Clínica geral'],
        ['medico.paulo', 'Paulo Reis', 'CRM-FICT 02', 'Pediatria'],
    ];
    $inserirMedico = $pdo->prepare('INSERT INTO medicos (id, nome, crm, especialidade) VALUES (?, ?, ?, ?)');
    $idsMedicos = [];

    foreach ($medicos as [$login, $nome, $crm, $especialidade]) {
        $id = salvar_conta($pdo, null, 'medico', $login, $senha);
        $inserirMedico->execute([$id, $nome, $crm, $especialidade]);
        $idsMedicos[$login] = $id;
    }

    $ana = $idsPacientes['paciente.ana'];
    $bruno = $idsPacientes['paciente.bruno'];
    $clara = $idsMedicos['medico.clara'];
    $paulo = $idsMedicos['medico.paulo'];

    $inserirConsulta = $pdo->prepare('INSERT INTO consultas (paciente_id, medico_id, data_hora, anotacoes) VALUES (?, ?, ?, ?)');
    $inserirConsulta->execute([$ana, $clara, '2030-05-13 09:00:00', 'Consulta inicial. Retorno combinado para a semana seguinte.']);
    $inserirConsulta->execute([$ana, $clara, '2030-05-20 09:00:00', '']);
    $inserirConsulta->execute([$ana, $paulo, '2030-05-13 14:00:00', '']);
    $inserirConsulta->execute([$bruno, $clara, '2030-05-13 10:00:00', '']);
    $pdo->commit();

    echo "5 contas, 2 pacientes, 2 médicos e 4 consultas de teste cadastradas.\n";
} catch (Throwable $erro) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ($fotosCriadas as $foto) {
        remover_foto($foto);
    }
    fwrite(STDERR, 'Falha na carga inicial: ' . $erro->getMessage() . PHP_EOL);
    exit(1);
}
