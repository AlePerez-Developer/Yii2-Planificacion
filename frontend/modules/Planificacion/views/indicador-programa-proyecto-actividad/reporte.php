<?php

use common\models\Estado;
use yii\helpers\Html;

/** @var array $registros */

$total = count($registros);
$vigentes = 0;
$caducos = 0;
foreach ($registros as $row) {
    if (($row['CodigoEstado'] ?? '') === Estado::ESTADO_VIGENTE) {
        $vigentes++;
    } elseif (($row['CodigoEstado'] ?? '') === Estado::ESTADO_CADUCO) {
        $caducos++;
    }
}
?>
<style>
    .reporte-header { height: 70px; }
    .reporte-footer {
        font-size: 9px;
        color: #444;
        border-top: 1px solid #cbd5e1;
        padding-top: 4px;
    }
    .da-title {
        margin: 0 0 2px 0;
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
        text-transform: uppercase;
        letter-spacing: .04em;
    }
    .da-subtitle {
        margin: 0 0 12px 0;
        font-size: 10px;
        color: #64748b;
    }
    .da-summary {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 12px;
    }
    .da-summary td {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        padding: 6px 10px;
        font-size: 9px;
        color: #475569;
        width: 33.33%;
    }
    .da-summary strong {
        display: block;
        font-size: 13px;
        color: #0f172a;
        margin-top: 2px;
    }
    .da-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    .da-table thead th {
        background: #0f172a;
        color: #fff;
        font-size: 8px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        padding: 7px 6px;
        border: 1px solid #0f172a;
        text-align: left;
    }
    .da-table tbody td {
        font-size: 8px;
        color: #1e293b;
        padding: 6px;
        border: 1px solid #e2e8f0;
        vertical-align: middle;
    }
    .da-table tbody tr:nth-child(even) td { background: #f8fafc; }
    .da-num { width: 6%; text-align: center; color: #64748b; font-weight: 700; }
    .da-ind { width: 28%; }
    .da-prog { width: 18%; }
    .da-proy { width: 18%; }
    .da-act { width: 18%; }
    .da-estado { width: 12%; text-align: center; }
    .badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 10px;
        font-size: 8px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .badge-vigente { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .badge-caduco { background: #fff1f2; color: #e11d48; border: 1px solid #fecdd3; }
    .da-empty {
        text-align: center;
        color: #94a3b8;
        font-style: italic;
        padding: 18px 8px;
        font-size: 10px;
    }
</style>

<p class="da-title">Asignación indicador — programa / proyecto / actividad</p>
<p class="da-subtitle">Listado ejecutivo de registros · <?= Html::encode(date('d/m/Y')) ?></p>

<table class="da-summary">
    <tr>
        <td>Total registrados<strong><?= $total ?></strong></td>
        <td>Vigentes<strong><?= $vigentes ?></strong></td>
        <td>Caducos<strong><?= $caducos ?></strong></td>
    </tr>
</table>

<table class="da-table">
    <thead>
    <tr>
        <th class="da-num">#</th>
        <th class="da-ind">Indicador</th>
        <th class="da-prog">Programa</th>
        <th class="da-proy">Proyecto</th>
        <th class="da-act">Actividad</th>
        <th class="da-estado">Estado</th>
    </tr>
    </thead>
    <tbody>
    <?php if (empty($registros)): ?>
        <tr>
            <td colspan="6" class="da-empty">No hay asignaciones registradas</td>
        </tr>
    <?php else: ?>
        <?php foreach ($registros as $i => $row): ?>
            <?php
            $vigente = ($row['CodigoEstado'] ?? '') === Estado::ESTADO_VIGENTE;
            $estadoTexto = $vigente ? 'Vigente' : 'Caduco';
            $estadoClase = $vigente ? 'badge-vigente' : 'badge-caduco';
            $indicador = '(' . ($row['IndicadorCodigo'] ?? '') . ') ' . ($row['IndicadorDescripcion'] ?? '');
            $programa = '(' . ($row['ProgramaCodigo'] ?? '') . ') ' . ($row['ProgramaDescripcion'] ?? '');
            $proyecto = '(' . ($row['ProyectoCodigo'] ?? '') . ') ' . ($row['ProyectoDescripcion'] ?? '');
            $actividad = '(' . ($row['ActividadCodigo'] ?? '') . ') ' . ($row['ActividadDescripcion'] ?? '');
            ?>
            <tr>
                <td class="da-num"><?= $i + 1 ?></td>
                <td class="da-ind"><?= Html::encode($indicador) ?></td>
                <td class="da-prog"><?= Html::encode($programa) ?></td>
                <td class="da-proy"><?= Html::encode($proyecto) ?></td>
                <td class="da-act"><?= Html::encode($actividad) ?></td>
                <td class="da-estado">
                    <span class="badge <?= $estadoClase ?>"><?= $estadoTexto ?></span>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>
