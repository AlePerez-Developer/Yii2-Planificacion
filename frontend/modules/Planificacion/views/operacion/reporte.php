<?php

use common\models\Estado;
use yii\helpers\Html;

/** @var array $registros */

$total = count($registros);
$completas = 0;
foreach ($registros as $row) {
    if ((int)($row['TotalTrimestral'] ?? 0) === 100) {
        $completas++;
    }
}
?>
<style>
    .reporte-header { height: 70px; }
    .reporte-footer { font-size: 9px; color: #444; border-top: 1px solid #cbd5e1; padding-top: 4px; }
    .op-title { margin: 0 0 2px; font-size: 14px; font-weight: 700; color: #0f172a; text-transform: uppercase; }
    .op-subtitle { margin: 0 0 12px; font-size: 10px; color: #64748b; }
    table.op { width: 100%; border-collapse: collapse; font-size: 9px; }
    table.op th { text-align: left; background: #f8fafc; border-bottom: 1px solid #cbd5e1; padding: 4px; }
    table.op td { border-bottom: 1px solid #e2e8f0; padding: 4px; vertical-align: top; }
    .ok { color: #059669; font-weight: 700; }
    .falta { color: #d97706; font-weight: 700; }
</style>
<p class="op-title">Operaciones</p>
<p class="op-subtitle"><?= (int)$total ?> registros · <?= (int)$completas ?> con programación al 100%</p>
<table class="op">
    <thead>
    <tr>
        <th>Código</th>
        <th>Tipo</th>
        <th>Descripción</th>
        <th>Llave</th>
        <th>Indicador</th>
        <th>T1</th>
        <th>T2</th>
        <th>T3</th>
        <th>T4</th>
        <th>%</th>
        <th>Estado</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($registros as $row): ?>
        <?php $suma = (int)($row['TotalTrimestral'] ?? 0); ?>
        <tr>
            <td><?= Html::encode($row['Codigo'] ?? '') ?></td>
            <td><?= Html::encode($row['TipoOperacionTexto'] ?? '') ?></td>
            <td><?= Html::encode($row['Descripcion'] ?? '') ?></td>
            <td><?= Html::encode($row['Llave'] ?? '') ?></td>
            <td><?= Html::encode(($row['IndicadorTipo'] ?? '') . ' ' . ($row['IndicadorCodigo'] ?? '') . ' ' . ($row['IndicadorDescripcion'] ?? '')) ?></td>
            <td><?= (int)($row['PrimerTrimestre'] ?? 0) ?></td>
            <td><?= (int)($row['SegundoTrimestre'] ?? 0) ?></td>
            <td><?= (int)($row['TercerTrimestre'] ?? 0) ?></td>
            <td><?= (int)($row['CuartoTrimestre'] ?? 0) ?></td>
            <td class="<?= $suma === 100 ? 'ok' : 'falta' ?>"><?= $suma ?>%</td>
            <td><?= ($row['CodigoEstado'] ?? '') === Estado::ESTADO_VIGENTE ? 'Vigente' : 'Caduco' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
