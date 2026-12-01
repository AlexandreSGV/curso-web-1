<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/medicos.php';

exigir_perfil('secretaria');
$id = id_recebido(INPUT_GET);
$medico = buscar_medico($pdo, $id);

$titulo = $medico['nome'];
require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<dl class="space-y-2">
    <div><dt class="font-medium">CRM</dt><dd><?= e($medico['crm']) ?></dd></div>
    <div><dt class="font-medium">Especialidade</dt><dd><?= e($medico['especialidade']) ?></dd></div>
    <div><dt class="font-medium">Usuário</dt><dd><?= e($medico['login']) ?></dd></div>
</dl>

<div class="flex flex-wrap items-center gap-4">
    <a href="/medicos/">Voltar à lista</a>
    <a href="/medicos/form.php?id=<?= e($id) ?>">Editar médico</a>
    <form method="post" action="/medicos/excluir.php">
        <?= campo_csrf() ?>
        <input type="hidden" name="id" value="<?= e($id) ?>">
        <button class="bg-red-800">Excluir médico</button>
    </form>
</div>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
