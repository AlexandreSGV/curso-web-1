<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/pacientes.php';

exigir_perfil('secretaria');
$paciente = isset($_GET['id']) ? buscar_paciente($pdo, id_recebido(INPUT_GET)) : null;
$titulo = $paciente ? 'Editar paciente' : 'Cadastrar paciente';

require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<form method="post" action="/pacientes/salvar.php" enctype="multipart/form-data" class="max-w-lg space-y-4">
    <?= campo_csrf() ?>
    <?php if ($paciente): ?>
        <input type="hidden" name="id" value="<?= e($paciente['id']) ?>">
    <?php endif; ?>
    <label>Nome <input name="nome" value="<?= e($paciente['nome'] ?? '') ?>" maxlength="100" required></label>
    <label>Telefone <input type="tel" name="telefone" value="<?= e($paciente['telefone'] ?? '') ?>" maxlength="20" required></label>
    <label>
        Foto de perfil
        <input type="file" name="foto" accept="image/jpeg,image/png" aria-describedby="ajuda-foto" <?= $paciente ? '' : 'required' ?>>
    </label>
    <p id="ajuda-foto" class="text-sm text-slate-600">
        JPG ou PNG, até 2 MB. <?= $paciente ? 'Deixe em branco para manter a foto atual.' : '' ?>
    </p>
    <label>Usuário <input name="login" value="<?= e($paciente['login'] ?? '') ?>" maxlength="50" required></label>
    <label>
        <?= $paciente ? 'Nova senha (opcional)' : 'Senha' ?>
        <input type="password" name="senha" autocomplete="new-password" maxlength="72" <?= $paciente ? '' : 'required' ?>>
    </label>
    <div class="flex items-center gap-4">
        <button>Salvar</button>
        <a href="/pacientes/">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
