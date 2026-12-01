<?php

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/medicos.php';

exigir_perfil('secretaria');
$medico = isset($_GET['id']) ? buscar_medico($pdo, id_recebido(INPUT_GET)) : null;
$titulo = $medico ? 'Editar médico' : 'Cadastrar médico';

require __DIR__ . '/../../php/layout/cabecalho.php';
?>

<form method="post" action="/medicos/salvar.php" class="max-w-lg space-y-4">
    <?= campo_csrf() ?>
    <?php if ($medico): ?>
        <input type="hidden" name="id" value="<?= e($medico['id']) ?>">
    <?php endif; ?>
    <label>Nome <input name="nome" value="<?= e($medico['nome'] ?? '') ?>" maxlength="100" required></label>
    <label>CRM <input name="crm" value="<?= e($medico['crm'] ?? '') ?>" maxlength="20" required></label>
    <label>Especialidade <input name="especialidade" value="<?= e($medico['especialidade'] ?? '') ?>" maxlength="100" required></label>
    <label>Usuário <input name="login" value="<?= e($medico['login'] ?? '') ?>" maxlength="50" required></label>
    <label>
        <?= $medico ? 'Nova senha (opcional)' : 'Senha' ?>
        <input type="password" name="senha" autocomplete="new-password" maxlength="72" <?= $medico ? '' : 'required' ?>>
    </label>
    <div class="flex items-center gap-4">
        <button>Salvar</button>
        <a href="/medicos/">Cancelar</a>
    </div>
</form>

<?php require __DIR__ . '/../../php/layout/rodape.php'; ?>
