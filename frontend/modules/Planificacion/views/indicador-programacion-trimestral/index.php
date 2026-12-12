<?php

use app\modules\Planificacion\assets\PlanificacionAsset;
use app\modules\Planificacion\common\helpers\PoaEdicionHelper;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\JqueryAsset;

/** @var array $objetivo */

PlanificacionAsset::register($this);
PoaEdicionHelper::registrarFlagJs();

$this->registerJsFile('@planificacionModule/js/indicador-programacion-trimestral/dt-declaration.js', [
    'depends' => [JqueryAsset::class],
]);
$this->registerJsFile('@planificacionModule/js/indicador-programacion-trimestral/index.js', [
    'depends' => [JqueryAsset::class],
]);
$this->registerCssFile('@planificacionModule/css/indicador-programacion-trimestral/style.css', [
    'depends' => [PlanificacionAsset::class],
]);

$this->registerJs('window.iptConfig = ' . Json::encode([
    'idObjEspecifico' => $objetivo['IdObjEspecifico'] ?? '',
]) . ';', \yii\web\View::POS_HEAD);

$this->title = 'Planificación Institucional';
$this->params['subtitle'] = 'Programación trimestral de indicadores';
$this->params['icon'] = 'fas fa-calendar-alt';
$this->params['iconColor'] = 'info';
$this->params['breadcrumbs'][] = [
    'label' => '/ Obj. específicos',
    'url' => ['obj-especifico/index'],
];
$this->params['breadcrumbs'][] = ['label' => '/ Programación trimestral'];
?>

<div class="body">
    <div class="container">
        <div class="header">
            <div class="header-left">
                <div class="logo">📅</div>
                <div>
                    <h1>Programación trimestral</h1>
                    <p class="subtitle">
                        Gestión <?= Html::encode((string)($objetivo['Gestion'] ?? '')) ?>
                        — indicadores estratégicos y presupuestarios del objetivo específico
                    </p>
                </div>
            </div>
            <div class="header-actions"></div>
        </div>

        <div class="ipt-objetivo-card">
            <span class="code-badge"><?= Html::encode($objetivo['Codigo'] ?? '') ?></span>
            <strong><?= Html::encode($objetivo['Objetivo'] ?? '') ?></strong>
            <p>
                Programación de la gestión <?= Html::encode((string)($objetivo['Gestion'] ?? '')) ?>
                <br>Objetivo institucional: <?= Html::encode($objetivo['ObjetivoInstitucional'] ?? '') ?>
                <?php if (!empty($objetivo['ObjetivoEstrategico'])): ?>
                    <br>Objetivo estratégico: <?= Html::encode($objetivo['ObjetivoEstrategico']) ?>
                <?php endif; ?>
            </p>
        </div>

        <div class="stats">
            <div class="stat">
                <div class="stat-icon emerald">✅</div>
                <div><p id="iptCountCompleto" class="stat-count">0</p><p class="stat-label">Completos</p></div>
            </div>
            <div class="stat">
                <div class="stat-icon rose">✖</div>
                <div><p id="iptCountPendiente" class="stat-count">0</p><p class="stat-label">Pendientes / parciales</p></div>
            </div>
        </div>

        <div class="toolbar">
            <div class="search">
                <input id="buscarIpt" type="text" placeholder="Buscar indicador...">
            </div>
            <button type="button" id="refreshTable" class="btn-refresh" title="Recargar listado">
                <i class="fa fa-sync-alt fa-spin"></i>
            </button>
        </div>

        <div class="col-headers">
            <span>#</span><span>Indicador</span><span>Trimestres</span><span>Programación</span>
        </div>

        <div id="dticTableLoading" class="p-4">
            <div class="table-loading"></div>
            <div class="table-loading"></div>
            <div class="table-loading"></div>
        </div>

        <div class="p-0" id="dticTableContainer" style="display:none;">
            <table id="tablaListaProgramacionTrimestral" class="w-100"></table>
        </div>
    </div>
</div>
