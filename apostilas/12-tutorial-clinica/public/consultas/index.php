<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/consultas.php';

$usuario = exigir_login();
[$filtro, $parametros] = filtro_consultas($usuario);
$comando = $pdo->prepare(SELECT_CONSULTAS . " WHERE $filtro ORDER BY c.data_hora, c.id");
$comando->execute($parametros);
$consultas = $comando->fetchAll();

$titulo = $usuario['perfil'] === 'secretaria' ? 'Consultas' : 'Minhas consultas';
require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<?php if ($usuario['perfil'] === 'secretaria'): ?>
    <p><a href="/consultas/form.php">Agendar consulta</a></p>
<?php endif; ?>

<?php if ($consultas): ?>
    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="w-full">
            <thead class="bg-slate-100">
                <tr><th scope="col">Data e hora</th><th scope="col">Paciente</th><th scope="col">Médico</th></tr>
            </thead>
            <tbody>
                <?php foreach ($consultas as $consulta): ?>
                    <tr>
                        <td class="whitespace-nowrap">
                            <a href="/consultas/detalhes.php?id=<?= e($consulta['id']) ?>"><?= e(formatar_data_hora($consulta['data_hora'])) ?></a>
                        </td>
                        <td><?= e($consulta['paciente']) ?></td>
                        <td><?= e($consulta['medico']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <p>Nenhuma consulta agendada.</p>
<?php endif; ?>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
