<?php

use app\modules\Planificacion\assets\PlanificacionAsset;
use yii\web\JqueryAsset;

/** @var bool $contextoListo */
/** @var bool $alcanceOrganizacional */

PlanificacionAsset::register($this);
$this->registerJs(
    'window.operacionContextoListo = ' . ($contextoListo ? 'true' : 'false') . ';',
    \yii\web\View::POS_HEAD
);

foreach (['s2-declaration.js', 'dt-declaration.js', 'index.js'] as $archivoJs) {
    $this->registerJsFile(
        "@planificacionModule/js/operacion/{$archivoJs}?v=" . filemtime(Yii::getAlias("@app/modules/Planificacion/js/operacion/{$archivoJs}")),
        ['depends' => [JqueryAsset::class]]
    );
}

$this->title = 'Planificación Institucional';
$this->params['subtitle'] = 'Operaciones';
$this->params['icon'] = '';
$this->params['iconColor'] = 'info';
$this->params['actions'] = '
    <div class="gestion-badge">
      <span class="dot"></span>
      <span class="text">Gestión activa del contexto</span>
    </div>
';
$this->params['breadcrumbs'][] = ['label' => '/ Operaciones'];

$alcance = $alcanceOrganizacional
    ? 'Unidad organizacional: se listan las llaves de toda la dirección administrativa.'
    : 'Se listan las llaves de la unidad ejecutora del contexto.';
?>

<style>
    .operacion-alcance { margin: 0 0 12px; color: #64748b; font-size: 13px; }
    .operacion-aviso { margin-bottom: 12px; }
    .operacion-listado .col-headers,
    .operacion-listado .card-row { grid-template-columns: 36px minmax(0, 1fr) 300px 148px; }
    .trim-editor { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
    .trim-campos { display: flex; align-items: flex-end; gap: 4px; flex-wrap: wrap; }
    .trim-campo { display: flex; flex-direction: column; gap: 2px; margin: 0; font-size: 10px; font-weight: 700; color: #64748b; }
    .trim-input { width: 52px; height: 28px; border: 1px solid #e2e8f0; border-radius: 8px; text-align: center; font-size: 13px; font-weight: 700; color: #0f172a; padding: 0 4px; }
    .trim-input:focus { outline: 2px solid #7dd3fc; border-color: transparent; }
    .trim-fijo { display: flex; flex-direction: column; gap: 2px; font-size: 10px; font-weight: 700; color: #64748b; }
    .trim-fijo strong { font-size: 13px; color: #0f172a; }
    .trim-bar { display: flex; width: 100%; height: 8px; border-radius: 99px; overflow: hidden; background: #e2e8f0; }
    .trim-bar span { display: block; height: 100%; }
    .trim-q1 { background: #0ea5e9; }
    .trim-q2 { background: #6366f1; }
    .trim-q3 { background: #f59e0b; }
    .trim-q4 { background: #14b8a6; }
    .trim-total { font-size: 12px; font-weight: 700; line-height: 28px; }
    .trim-ok { color: #059669; }
    .trim-falta { color: #d97706; }
    .trim-exceso { color: #e11d48; }
    .ind-opcion { display: flex; flex-wrap: wrap; align-items: baseline; gap: 6px; }
    .ind-tipo { display: inline-block; font-size: 10px; font-weight: 700; border-radius: 99px; padding: 1px 6px; }
    .ind-estrategico { background: #e0f2fe; color: #0369a1; }
    .ind-presupuestario { background: #fef3c7; color: #b45309; }
    @media (max-width: 768px) {
        .operacion-listado .col-headers { display: none; }
        .operacion-listado .card-row { grid-template-columns: 1fr; }
    }
</style>

<div class="body">
    <div class="container operacion-listado">
        <div class="header">
            <div class="header-left">
                <div class="logo">📋</div>
                <div>
                    <h1>Listado de operaciones</h1>
                    <p id="operacionSubtitleTotal" class="subtitle">0 operaciones registradas</p>
                </div>
            </div>
            <div class="header-actions">
                <button type="button" id="btnReportePdf" class="btn-reporte">⬇ Exportar PDF</button>
                <button type="button" id="btnNuevoOperacion" class="btn-crear">＋ Nuevo registro</button>
            </div>
        </div>

        <?php if (!$contextoListo): ?>
            <div class="alert alert-warning operacion-aviso">Seleccione gestión, estado POA y unidad ejecutora en el contexto para trabajar las operaciones.</div>
        <?php else: ?>
            <p class="operacion-alcance"><?= $alcance ?></p>
        <?php endif; ?>

        <div class="stats">
            <div class="stat">
                <div class="stat-icon emerald">✅</div>
                <div><p id="operacionCountVigentes" class="stat-count">0</p><p class="stat-label">Vigentes</p></div>
            </div>
            <div class="stat">
                <div class="stat-icon rose">✖</div>
                <div><p id="operacionCountCaducos" class="stat-count">0</p><p class="stat-label">Caducos</p></div>
            </div>
            <div class="stat">
                <div class="stat-icon rose">%</div>
                <div><p id="operacionCountIncompletas" class="stat-count">0</p><p class="stat-label">Sin 100%</p></div>
            </div>
        </div>

        <div class="toolbar">
            <div class="search">
                <input id="buscarOperacion" type="text" placeholder="Buscar por código, descripción, llave o indicador...">
            </div>
            <select id="filtroTipoOperacion">
                <option value="">Todos los tipos</option>
                <option value="0">Funcionamiento</option>
                <option value="1">Inversión</option>
            </select>
            <select id="filtroEstadoOperacion">
                <option value="">Todos los estados</option>
                <option value="V">Vigente</option>
                <option value="C">Caduco</option>
            </select>
            <button type="button" id="refreshTable" class="btn-refresh" title="Recargar listado">
                <i class="fa fa-sync-alt fa-spin"></i>
            </button>
        </div>

        <div class="col-headers">
            <span>#</span><span>Operación</span><span>Programación</span><span>Acciones</span>
        </div>

        <div id="dticTableLoading" class="p-4">
            <div class="table-loading"></div>
            <div class="table-loading"></div>
            <div class="table-loading"></div>
        </div>
        <div class="p-0" id="dticTableContainer" style="display:none;">
            <table id="tablaListaOperaciones" class="w-100"></table>
            <div class="pagination" id="operacionPagination">
                <p class="pagination-info">Mostrando <strong>0</strong> de <strong>0</strong> operaciones</p>
                <div class="pagination-nav"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalOperacion" tabindex="-1" role="dialog" aria-labelledby="operacionModalTitulo" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content da-modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="operacionModalTitulo">Ingreso de datos</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formOperacion" action="" method="post" autocomplete="off">
                    <input type="hidden" id="idOperacion" name="idOperacion" value="00000000-0000-0000-0000-000000000000">
                    <div class="form-group da-form-group">
                        <label for="idLlavePresupuestaria" class="control-label">Llave presupuestaria</label>
                        <select id="idLlavePresupuestaria" name="idLlavePresupuestaria" class="form-control dtic-input" style="width:100%"></select>
                    </div>
                    <div class="form-group da-form-group">
                        <label for="idIndicador" class="control-label">Indicador programado</label>
                        <select id="idIndicador" name="idIndicador" class="form-control dtic-input" style="width:100%"></select>
                    </div>
                    <div class="form-group da-form-group">
                        <label for="idObjEspecifico" class="control-label">Objetivo específico</label>
                        <select id="idObjEspecifico" name="idObjEspecifico" class="form-control dtic-input" style="width:100%"></select>
                    </div>
                    <div class="form-group da-form-group">
                        <label for="codigo" class="control-label">Código</label>
                        <input type="text" class="form-control input-sm dtic-input" id="codigo" name="codigo" maxlength="2" inputmode="numeric">
                    </div>
                    <div class="form-group da-form-group">
                        <label class="control-label">Tipo de operación</label>
                        <div class="da-radio-group">
                            <label class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="tipoOperacion" id="tipoFuncionamiento" value="0" checked>
                                <span>Funcionamiento</span>
                            </label>
                            <label class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="tipoOperacion" id="tipoInversion" value="1">
                                <span>Inversión</span>
                            </label>
                        </div>
                    </div>
                    <div class="form-group da-form-group">
                        <label for="descripcion" class="control-label">Descripción</label>
                        <textarea class="form-control input-sm dtic-input" id="descripcion" name="descripcion" rows="2" maxlength="500"></textarea>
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
