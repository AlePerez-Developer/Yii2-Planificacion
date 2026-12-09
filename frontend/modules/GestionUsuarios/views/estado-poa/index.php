<?php

use app\modules\GestionUsuarios\assets\GestionUsuariosAsset;
use yii\web\JqueryAsset;

GestionUsuariosAsset::register($this);

$this->registerJsFile("@gestionUsuariosModule/js/estado-poa/index.js", [
    'depends' => [JqueryAsset::class]
]);

$this->registerJsFile("@gestionUsuariosModule/js/estado-poa/dt-declaration.js", [
    'depends' => [JqueryAsset::class]
]);

$this->title = 'Estado POA';
$this->params['subtitle'] = 'Administración del catálogo de estados del POA';
$this->params['icon'] = 'fas fa-flag';
$this->params['iconColor'] = 'teal';
$this->params['breadcrumbs'][] = ['label' => 'Gestión de Usuarios', 'url' => ['/GestionUsuarios/dashboard/index']];
$this->params['breadcrumbs'][] = ['label' => 'Estado POA'];
?>

<div class="body">
    <div class="container">
        <div class="header">
            <div class="header-left">
                <div class="logo">🚩</div>
                <div>
                    <h1>Listado de estados POA</h1>
                    <p id="estadoPoaSubtitleTotal" class="subtitle">0 estados POA registrados</p>
                </div>
            </div>
            <div class="header-actions">
                <button type="button" id="btnNuevoEstadoPoa" class="btn-crear">＋ Nuevo registro</button>
            </div>
        </div>

        <div class="stats">
            <div class="stat">
                <div class="stat-icon emerald">✅</div>
                <div><p id="estadoPoaCountVigentes" class="stat-count">0</p><p class="stat-label">Vigentes</p></div>
            </div>
            <div class="stat">
                <div class="stat-icon rose">✖</div>
                <div><p id="estadoPoaCountCaducos" class="stat-count">0</p><p class="stat-label">Caducos</p></div>
            </div>
        </div>

        <div class="toolbar">
            <div class="search">
                <input id="buscarEstadoPoa" type="text" placeholder="Buscar por código o descripción...">
            </div>
            <select id="filtroEstadoPoa">
                <option value="">Todos los estados</option>
                <option value="V">Vigente</option>
                <option value="C">Caduco</option>
            </select>
            <button type="button" id="refreshTable" class="btn-refresh" title="Recargar listado">
                <i class="fa fa-sync-alt"></i>
            </button>
        </div>

        <div class="col-headers">
            <span>#</span><span>Estado POA</span><span>Estado</span><span>Acciones</span>
        </div>

        <div id="dticTableLoading" class="p-4">
            <div class="table-loading"></div>
            <div class="table-loading"></div>
            <div class="table-loading"></div>
        </div>
        <div class="p-0" id="dticTableContainer" style="display:none;">
            <table id="tablaListaEstadosPoa" class="w-100"></table>
            <div class="pagination" id="estadoPoaPagination">
                <p class="pagination-info">Mostrando <strong>0</strong> de <strong>0</strong> estados POA</p>
                <div class="pagination-nav"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEstadoPoa" tabindex="-1" role="dialog" aria-labelledby="estadoPoaModalTitulo" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content da-modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="estadoPoaModalTitulo">Ingreso de datos</h5>
                <button type="button" class="close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formEstadoPoa" action="" method="post" autocomplete="off">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group da-form-group">
                                <label for="codigo" class="control-label">Código</label>
                                <input type="text" class="form-control input-sm dtic-input" id="codigo" name="codigo" maxlength="10" placeholder="Ej: FORM">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group da-form-group">
                                <label for="orden" class="control-label">Orden</label>
                                <input type="number" class="form-control input-sm dtic-input" id="orden" name="orden" min="0" value="1">
                            </div>
                        </div>
                    </div>
                    <div class="form-group da-form-group">
                        <label for="descripcion" class="control-label">Descripción</label>
                        <textarea class="form-control input-sm dtic-input" id="descripcion" name="descripcion" rows="2" maxlength="500" placeholder="Descripción del estado POA"></textarea>
                    </div>
                    <div class="form-group da-form-group form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="etapaPredeterminada" name="etapaPredeterminada" value="1">
                        <label class="form-check-label control-label" for="etapaPredeterminada">¿Etapa predeterminada?</label>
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
