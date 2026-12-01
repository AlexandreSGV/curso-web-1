<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/consultas.php';

$usuario = exigir_perfil('secretaria');
$consulta = isset($_GET['id']) ? buscar_consulta($pdo, $usuario, id_recebido(INPUT_GET)) : null;
$pacientes = $pdo->query('SELECT id, nome FROM pacientes ORDER BY nome')->fetchAll();
$medicos = $pdo->query('SELECT id, nome FROM medicos ORDER BY nome')->fetchAll();
$valorData = $consulta ? (new DateTimeImmutable($consulta['data_hora']))->format('Y-m-d\TH:i') : '';

$titulo = $consulta ? 'Editar agendamento' : 'Agendar consulta';
require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<?php if (!$pacientes || !$medicos): ?>
    <p>Cadastre pelo menos um <a href="/pacientes/form.php">paciente</a> e um <a href="/medicos/form.php">médico</a> para agendar.</p>
<?php else: ?>
    <form method="post" action="/consultas/salvar.php" class="max-w-lg space-y-4">
        <?= campo_csrf() ?>
        <?php if ($consulta): ?>
            <input type="hidden" name="id" value="<?= e($consulta['id']) ?>">
        <?php endif; ?>
        <label>
            Paciente
            <select name="paciente_id" required>
                <option value="">Selecione</option>
                <?php foreach ($pacientes as $paciente): ?>
                    <option value="<?= e($paciente['id']) ?>" <?= $paciente['id'] === ($consulta['paciente_id'] ?? null) ? 'selected' : '' ?>>
                        <?= e($paciente['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Médico
            <select name="medico_id" required>
                <option value="">Selecione</option>
                <?php foreach ($medicos as $medico): ?>
                    <option value="<?= e($medico['id']) ?>" <?= $medico['id'] === ($consulta['medico_id'] ?? null) ? 'selected' : '' ?>>
                        <?= e($medico['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Data e hora <input type="datetime-local" name="data_hora" value="<?= e($valorData) ?>" required></label>
        <div class="flex items-center gap-4">
            <button>Salvar</button>
            <a href="/consultas/">Cancelar</a>
        </div>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
