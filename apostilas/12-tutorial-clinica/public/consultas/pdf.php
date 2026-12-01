<?php

use Dompdf\Dompdf;

require __DIR__ . '/../../php/inicio.php';
require __DIR__ . '/../../php/consultas.php';

$usuario = exigir_login();
$id = id_recebido(INPUT_GET);
$consulta = buscar_consulta($pdo, $usuario, $id);
$anotacoes = $consulta['anotacoes'];

$autoload = __DIR__ . '/../../vendor/autoload.php';
if (!is_file($autoload)) {
    falhar(500, 'Execute composer install na pasta do tutorial.', '/consultas/detalhes.php?id=' . $id);
}
require $autoload;

ob_start();
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Consulta #<?= e($id) ?></title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 11pt; }
        h1 { font-size: 20pt; }
        h2 { font-size: 13pt; }
        p { overflow-wrap: break-word; }
    </style>
</head>
<body>
    <h1>Consulta #<?= e($id) ?></h1>
    <p><strong>Paciente</strong> <?= e($consulta['paciente']) ?></p>
    <p><strong>Médico</strong> <?= e($consulta['medico']) ?></p>
    <p><strong>Data e hora</strong> <?= e(formatar_data_hora($consulta['data_hora'])) ?></p>
    <h2>Anotações</h2>
    <p><?= nl2br(e($anotacoes !== '' ? $anotacoes : 'Nenhuma anotação registrada.')) ?></p>
</body>
</html>
<?php
$html = ob_get_clean();

$pdf = new Dompdf();
$pdf->loadHtml($html, 'UTF-8');
$pdf->setPaper('A4');
$pdf->render();
$pdf->stream('consulta-' . $id . '.pdf');
