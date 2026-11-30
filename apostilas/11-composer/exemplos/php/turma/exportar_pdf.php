<?php
use Dompdf\Dompdf;

require __DIR__ . '/../verificar_login.php';
require __DIR__ . '/../../vendor/autoload.php';

$id = (int) ($_GET['id'] ?? 0);
$dados = buscar_dados_turma($pdo, $id);
$turma = $dados['turma'];

ob_start();
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <title>Detalhes da turma</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 11pt; }
    </style>
</head>
<body>
    <h1><?= $turma['nome'] ?></h1>
    <p>ID: <?= $id ?></p>
    <p>Professor: <?= $turma['professor'] ?></p>

    <h2>Alunos matriculados</h2>
    <?php if ($dados['alunos']): ?>
        <ul>
            <?php foreach ($dados['alunos'] as $aluno): ?>
                <li><?= $aluno['nome'] ?></li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>Nenhum aluno matriculado.</p>
    <?php endif; ?>
</body>
</html>
<?php
$html = ob_get_clean();

$pdf = new Dompdf();
$pdf->loadHtml($html, 'UTF-8');
$pdf->setPaper('A4');
$pdf->render();
$pdf->stream('turma-' . $id . '.pdf');
