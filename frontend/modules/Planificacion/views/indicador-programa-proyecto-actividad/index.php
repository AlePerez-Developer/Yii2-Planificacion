<?php

use app\modules\Planificacion\assets\PlanificacionAsset;
use app\modules\Planificacion\formModels\AsignacionIndicadorProgramaProyectoActividadForm;
use yii\helpers\Json;
use yii\web\JqueryAsset;

/** @var string $tipo */
/** @var string $idGestion */

PlanificacionAsset::register($this);

$esPresupuestario = $tipo === AsignacionIndicadorProgramaProyectoActividadForm::TIPO_PRESUPUESTARIO;
$etiquetaIndicador = $esPresupuestario ? 'presupuestario' : 'estratégico';

$this->registerJs(
    'window.aippaConfig = ' . Json::encode(['tipo' => $tipo, 'idGestion' => $idGestion]) . ';',
    \yii\web\View::POS_HEAD
);

$this->registerJsFile('@planificacionModule/js/indicador-programa-proyecto-actividad/dt-declaration.js', [
    'depends' => [JqueryAsset::class],
]);

$this->registerJsFile('@planificacionModule/js/indicador-programa-proyecto-actividad/s2-declaration.js', [
    'depends' => [JqueryAsset::class],
]);

$this->registerJsFile('@planificacionModule/js/indicador-programa-proyecto-actividad/index.js', [
    'depends' => [JqueryAsset::class],
]);

$this->title = 'Planificación Institucional';
$this->params['subtitle'] = 'Asignación de indicador ' . $etiquetaIndicador . ' a programa, proyecto y actividad';
$this->params['icon'] = '';
$this->params['iconColor'] = 'info';
$this->params['actions'] = '
    <div class="gestion-badge">
      <span class="dot"></span>
      <span class="text">Gestión Activa: <strong>2026 - 2030</strong></span>
    </div>
';
$this->params['breadcrumbs'][] = [
    'label' => '/ Asignación Programa / Proyecto / Actividad',
];
?>

<div class="body">
    <div class="container" id="aippaApp" data-tipo="<?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?>">
        <div class="header">
            <div class="header-left">
                <div class="logo">🏷️</div>
                <div>
                    <h1>Asignación programa / proyecto / actividad</h1>
                    <p id="aippaSubtitleTotal" class="subtitle">0 asignaciones registradas</p>
                </div>
            </div>
            <div class="header-actions">
                <button type="button" id="btnReportePdf" class="btn-reporte">⬇ Exportar PDF</button>
                <button type="button" id="btnNuevoAsignacion" class="btn-crear">＋ Nuevo registro</button>
            </div>
        </div>

        <div class="stats">
            <div class="stat">
                <div class="stat-icon emerald">✅</div>
                <div><p id="aippaCountVigentes" class="stat-count">0</p><p class="stat-label">Vigentes</p></div>
            </div>
            <div class="stat">
                <div class="stat-icon rose">✖</div>
                <div><p id="aippaCountCaducos" class="stat-count">0</p><p class="stat-label">Caducos</p></div>
            </div>
        </div>

        <div class="toolbar">
            <div class="search">
                <input id="buscarAsignacion" type="text" placeholder="Buscar por indicador, programa, proyecto o actividad...">
            </div>
            <select id="filtroEstadoAsignacion">
                <option value="">Todos los estados</option>
                <option value="V">Vigente</option>
                <option value="C">Caduco</option>
            </select>
            <button type="button" id="refreshTable" class="btn-refresh" title="Recargar listado">
                <i class="fa fa-sync-alt fa-spin"></i>
            </button>
        </div>

        <div class="col-headers">
            <span>#</span><span>Indicador / Estructura</span><span>Estado</span><span>Acciones</span>
        </div>

        <div id="dticTableLoading" class="p-4">
            <div class="table-loading"></div>
            <div class="table-loading"></div>
            <div class="table-loading"></div>
        </div>

        <div class="p-0" id="dticTableContainer" style="display:none;">
            <table id="tablaListaAsignaciones" class="w-100"></table>
            <div class="pagination" id="aippaPagination">
                <p class="pagination-info">Mostrando <strong>0</strong> de <strong>0</strong> asignaciones</p>
                <div class="pagination-nav"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalAsignacion" tabindex="-1" role="dialog" aria-labelledby="aippaModalTitulo" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content da-modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="aippaModalTitulo">Ingreso de datos</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formAsignacion" action="" method="post" autocomplete="off">
                    <div class="form-group da-form-group">
                        <label for="idIndicador" class="control-label">Indicador <?= htmlspecialchars($etiquetaIndicador, ENT_QUOTES, 'UTF-8') ?></label>
                        <select class="form-control input-sm dtic-input" id="idIndicador" name="idIndicador"></select>
                    </div>
                    <div class="form-group da-form-group">
                        <label for="idPrograma" class="control-label">Programa</label>
                        <select class="form-control input-sm dtic-input" id="idPrograma" name="idPrograma"></select>
                    </div>
                    <div class="form-group da-form-group">
                        <label for="idProyecto" class="control-label">Proyecto</label>
                        <select class="form-control input-sm dtic-input" id="idProyecto" name="idProyecto"></select>
                    </div>
                    <div class="form-group da-form-group">
                        <label for="idActividad" class="control-label">Actividad</label>
                        <select class="form-control input-sm dtic-input" id="idActividad" name="idActividad"></select>
                    </div>
                </form>
            </div>
            <div class="modal-footer da-modal-footer">
                <button type="button" id="btnCancelar" class="btn btn-modal btn-modal-cancel">Cancelar</button>
                <button type="button" id="btnGuardarContinuar" class="btn btn-modal btn-modal-continue">Guardar y continuar</button>
                <button type="button" id="btnGuardar" class="btn btn-modal btn-modal-save">Guardar</button>
            </div>
        </div>
    </div>
</div>