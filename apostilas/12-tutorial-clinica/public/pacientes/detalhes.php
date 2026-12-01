<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/pacientes.php';

exigir_perfil('secretaria');
$id = id_recebido(INPUT_GET);
$paciente = buscar_paciente($pdo, $id);

$titulo = $paciente['nome'];
require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<img src="/pacientes/foto.php?id=<?= e($id) ?>" alt="Foto de perfil de <?= e($paciente['nome']) ?>"
     width="96" height="96" class="size-24 rounded-lg object-cover">

<dl class="space-y-2">
    <div><dt class="font-medium">Telefone</dt><dd><?= e($paciente['telefone']) ?></dd></div>
    <div><dt class="font-medium">Usuário</dt><dd><?= e($paciente['login']) ?></dd></div>
</dl>

<div class="flex flex-wrap items-center gap-4">
    <a href="/pacientes/">Voltar à lista</a>
    <a href="/pacientes/form.php?id=<?= e($id) ?>">Editar paciente</a>
    <form method="post" action="/pacientes/excluir.php">
        <?= campo_csrf() ?>
        <input type="hidden" name="id" value="<?= e($id) ?>">
        <button class="bg-red-800">Excluir paciente</button>
    </form>
</div>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
