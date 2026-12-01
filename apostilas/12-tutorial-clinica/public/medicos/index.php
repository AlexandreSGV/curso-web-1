<?php

require __DIR__ . '/../../php/inicio.php';

exigir_perfil('secretaria');
$medicos = $pdo->query('SELECT id, nome, crm, especialidade FROM medicos ORDER BY nome')->fetchAll();

$titulo = 'Médicos';
require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<p><a href="/medicos/form.php">Cadastrar médico</a></p>

<?php if ($medicos): ?>
    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="w-full">
            <thead class="bg-slate-100">
                <tr><th scope="col">Nome</th><th scope="col">CRM</th><th scope="col">Especialidade</th></tr>
            </thead>
            <tbody>
                <?php foreach ($medicos as $medico): ?>
                    <tr>
                        <td><a href="/medicos/detalhes.php?id=<?= e($medico['id']) ?>"><?= e($medico['nome']) ?></a></td>
                        <td><?= e($medico['crm']) ?></td>
                        <td><?= e($medico['especialidade']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <p>Nenhum médico cadastrado.</p>
<?php endif; ?>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
