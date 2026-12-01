<?php

require __DIR__ . '/../../php/inicio.php';

exigir_perfil('secretaria');
$pacientes = $pdo->query('SELECT id, nome, telefone FROM pacientes ORDER BY nome')->fetchAll();

$titulo = 'Pacientes';
require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<p><a href="/pacientes/form.php">Cadastrar paciente</a></p>

<?php if ($pacientes): ?>
    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="w-full">
            <thead class="bg-slate-100">
                <tr><th scope="col">Nome</th><th scope="col">Telefone</th></tr>
            </thead>
            <tbody>
                <?php foreach ($pacientes as $paciente): ?>
                    <tr>
                        <td><a href="/pacientes/detalhes.php?id=<?= e($paciente['id']) ?>"><?= e($paciente['nome']) ?></a></td>
                        <td><?= e($paciente['telefone']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <p>Nenhum paciente cadastrado.</p>
<?php endif; ?>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
