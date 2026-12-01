<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> · Clínica médica</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style type="text/tailwindcss">
        @layer base {
            main a { @apply text-teal-800 underline underline-offset-4; }
            label { @apply block font-medium; }
            input:not([type="hidden"]), select, textarea {
                @apply mt-1 block w-full rounded border border-slate-300 bg-white p-2 font-normal;
            }
            main button { @apply cursor-pointer rounded bg-teal-800 px-3 py-2 font-medium text-white; }
            th, td { @apply border-b border-slate-200 px-3 py-2 text-left; }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <header class="border-b border-slate-200 bg-white">
        <nav aria-label="Menu principal" class="mx-auto flex max-w-4xl flex-wrap items-center gap-x-5 gap-y-2 px-4 py-4">
            <a class="font-semibold text-teal-900" href="/">Clínica médica</a>
            <?php if ($usuarioLogado): ?>
                <a href="/consultas/">Consultas</a>
                <?php if ($usuarioLogado['perfil'] === 'secretaria'): ?>
                    <a href="/pacientes/">Pacientes</a>
                    <a href="/medicos/">Médicos</a>
                <?php endif; ?>
                <form method="post" action="/sair.php" class="flex items-center gap-3 sm:ml-auto">
                    <?= campo_csrf() ?>
                    <span class="text-sm text-slate-600"><?= e($usuarioLogado['login']) ?></span>
                    <button class="cursor-pointer underline">Sair</button>
                </form>
            <?php endif; ?>
        </nav>
    </header>
    <main class="mx-auto max-w-4xl space-y-5 px-4 py-8">
        <h1 class="text-2xl font-semibold"><?= e($titulo) ?></h1>
