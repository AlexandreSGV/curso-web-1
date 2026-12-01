<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/consultas.php';

$usuario = exigir_login();
$id = id_recebido(INPUT_GET);
$consulta = buscar_consulta($pdo, $usuario, $id);
$anotacoes = $consulta['anotacoes'];
$titulo = 'Consulta #' . $id;

require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<dl class="grid gap-3 rounded-lg border border-slate-200 bg-white p-4 sm:grid-cols-3">
    <div><dt class="font-medium">Paciente</dt><dd><?= e($consulta['paciente']) ?></dd></div>
    <div><dt class="font-medium">Médico</dt><dd><?= e($consulta['medico']) ?></dd></div>
    <div><dt class="font-medium">Data e hora</dt><dd><?= e(formatar_data_hora($consulta['data_hora'])) ?></dd></div>
</dl>

<?php if ($usuario['perfil'] === 'paciente'): ?>
    <section class="space-y-2">
        <h2 class="font-medium">Anotações</h2>
        <p class="whitespace-pre-wrap wrap-break-word"><?= e($anotacoes !== '' ? $anotacoes : 'Nenhuma anotação registrada.') ?></p>
    </section>
<?php else: ?>
    <form method="post" action="/consultas/anotacoes.php" class="max-w-lg space-y-3">
        <?= campo_csrf() ?>
        <input type="hidden" name="id" value="<?= e($id) ?>">
        <label>
            Anotações
            <textarea name="anotacoes" rows="5" maxlength="5000"><?= e($anotacoes) ?></textarea>
        </label>
        <button>Salvar anotações</button>
    </form>
<?php endif; ?>

<div class="flex flex-wrap items-center gap-4">
    <a href="/consultas/">Voltar à lista</a>
    <a href="/consultas/pdf.php?id=<?= e($id) ?>">Exportar PDF</a>
    <?php if ($usuario['perfil'] === 'secretaria'): ?>
        <a href="/consultas/form.php?id=<?= e($id) ?>">Editar agendamento</a>
        <form method="post" action="/consultas/excluir.php">
            <?= campo_csrf() ?>
            <input type="hidden" name="id" value="<?= e($id) ?>">
            <button class="bg-red-800">Excluir consulta</button>
        </form>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
