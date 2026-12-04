<?php

use yii\web\JqueryAsset;

app\modules\Planificacion\assets\PlanificacionAsset::register($this);

$this->registerJsFile("@planificacionModule/js/peis/index.js", [
    'depends' => [
        JqueryAsset::class,
    ],
]);

$this->registerJsFile("@planificacionModule/js/peis/dt-declaration.js", [
    'depends' => [
        JqueryAsset::class,
    ],
]);

$this->title = 'Planificación Institucional';

$this->params['subtitle'] = 'Administración de planes estratégicos institucionales';

$this->params['icon'] = '';

$this->params['iconColor'] = 'info';

$this->params['actions'] = '
    <div class="gestion-badge">
      <span class="dot"></span>
      <span class="text">Manejo PEI</span>
    </div>
';

$this->params['breadcrumbs'][] = [
    'label' => '/ Manejo PEI',
];
?>

<div class="body">
    <div class="container">
        <div class="header">
            <div class="header-left">
                <div class="logo">📋</div>
                <div>
                    <h1>Listado de planes estratégicos institucionales</h1>
                    <p id="peiSubtitleTotal" class="subtitle">0 planes registrados</p>
                </div>
            </div>
            <div class="header-actions">
                <button type="button" id="btnReportePdf" class="btn-reporte">⬇ Exportar PDF</button>
                <button type="button" id="btnNuevoPei" class="btn-crear">＋ Nuevo registro</button>
            </div>
        </div>

        <div class="stats">
            <div class="stat">
                <div class="stat-icon emerald">✅</div>
                <div><p id="peiCountVigentes" class="stat-count">0</p><p class="stat-label">Vigentes</p></div>
            </div>
            <div class="stat">
                <div class="stat-icon rose">✖</div>
                <div><p id="peiCountCaducos" class="stat-count">0</p><p class="stat-label">Caducos</p></div>
            </div>
        </div>

        <div class="toolbar">
            <div class="search">
                <input id="buscarPei" type="text" placeholder="Buscar por descripción o gestiones...">
            </div>
            <select id="filtroEstadoPei">
                <option value="">Todos los estados</option>
                <option value="V">Vigente</option>
                <option value="C">Caduco</option>
            </select>
            <button type="button" id="refreshTable" class="btn-refresh" title="Recargar listado">
                <i class="fa fa-sync-alt fa-spin"></i>
            </button>
        </div>

        <div class="col-headers">
            <span>#</span><span>Plan estratégico institucional</span><span>Estado</span><span>Acciones</span>
        </div>

        <div id="dticTableLoading" class="p-4">
            <div class="table-loading"></div>
            <div class="table-loading"></div>
            <div class="table-loading"></div>
        </div>
        <div class="p-0" id="dticTableContainer" style="display:none;">
            <table id="tablaListaPeis" class="w-100"></table>
            <div class="pagination" id="peiPagination">
                <p class="pagination-info">Mostrando <strong>0</strong> de <strong>0</strong> planes</p>
                <div class="pagination-nav"></div>
            </div>
        </div>
    </div>
</div>
<label for="buscarPei"></label>
<label for="filtroEstadoPei"></label>

<div class="modal fade" id="modalPei" tabindex="-1" role="dialog" aria-labelledby="peiModalTitulo" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content da-modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="peiModalTitulo">Ingreso de datos</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formPei" action="" method="post" autocomplete="off">
                    <div class="form-group da-form-group">
                        <label for="descripcion" class="control-label">Descripción del PEI</label>
                        <textarea class="form-control input-sm dtic-input txt" id="descripcion" name="descripcion" rows="3"
                                  placeholder="Descripción del plan estratégico institucional"></textarea>
                    </div>
                    <div class="form-group da-form-group">
                        <label for="fechaAprobacion" class="control-label">Fecha de aprobación</label>
                        <input type="date" class="form-control input-sm dtic-input" id="fechaAprobacion"
                               name="fechaAprobacion" pattern="\d{4}-\d{2}-\d{2}">
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group da-form-group">
                                <label for="gestionInicio" class="control-label">Gestión de inicio</label>
                                <input type="text" class="form-control input-sm dtic-input num" id="gestionInicio"
                                       name="gestionInicio" placeholder="Ej: 2026" inputmode="numeric" maxlength="4">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group da-form-group">
                                <label for="gestionFin" class="control-label">Gestión final</label>
                                <input type="text" class="form-control input-sm dtic-input num" id="gestionFin"
                                       name="gestionFin" placeholder="Ej: 2030" inputmode="numeric" maxlength="4">
                            </div>
                        </div>
                    </div>
                    <p class="text-muted small mb-0">
                        Al guardar se generan/sincronizan automáticamente las gestiones anuales del rango indicado.
                    </p>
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
