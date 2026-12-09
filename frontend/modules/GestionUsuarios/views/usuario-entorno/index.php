<?php

use app\modules\GestionUsuarios\assets\GestionUsuariosAsset;
use yii\web\JqueryAsset;

GestionUsuariosAsset::register($this);

$this->registerJsFile("@gestionUsuariosModule/js/usuario-entorno/s2-declaration.js", [
    'depends' => [JqueryAsset::class]
]);

$this->registerJsFile("@gestionUsuariosModule/js/usuario-entorno/index.js", [
    'depends' => [JqueryAsset::class]
]);

$this->registerJsFile("@gestionUsuariosModule/js/usuario-entorno/dt-declaration.js", [
    'depends' => [JqueryAsset::class]
]);

$this->title = 'Asignar Permisos Entorno';
$this->params['subtitle'] = 'Asignación de módulo, gestión, estado POA y unidad ejecutora por usuario';
$this->params['icon'] = 'fas fa-sitemap';
$this->params['iconColor'] = 'success';
$this->params['breadcrumbs'][] = ['label' => 'Gestión de Usuarios', 'url' => ['/GestionUsuarios/dashboard/index']];
$this->params['breadcrumbs'][] = ['label' => 'Asignar Permisos Entorno'];
?>

<style>
    .ue-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 6px;
    }
    .ue-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 600;
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
    }
    .ue-chip-modulo {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }
    .ue-chip-gestion {
        background: #f0fdf4;
        color: #15803d;
        border-color: #bbf7d0;
    }
    .ue-chip-estado {
        background: #fefce8;
        color: #a16207;
        border-color: #fde68a;
    }
</style>

<div class="body">
    <div class="container">
        <div class="header">
            <div class="header-left">
                <div class="logo">🌐</div>
                <div>
                    <h1>Permisos de entorno por usuario</h1>
                    <p id="entornoSubtitleTotal" class="subtitle">0 asignaciones registradas</p>
                </div>
            </div>
            <div class="header-actions">
                <button type="button" id="btnNuevoEntorno" class="btn-crear">＋ Nueva asignación</button>
            </div>
        </div>

        <div class="stats">
            <div class="stat">
                <div class="stat-icon emerald">✅</div>
                <div><p id="entornoCountVigentes" class="stat-count">0</p><p class="stat-label">Vigentes</p></div>
            </div>
            <div class="stat">
                <div class="stat-icon rose">✖</div>
                <div><p id="entornoCountCaducos" class="stat-count">0</p><p class="stat-label">Caducos</p></div>
            </div>
        </div>

        <div class="toolbar">
            <div class="search">
                <input id="buscarEntorno" type="text" placeholder="Buscar por usuario, persona, módulo, gestión, estado POA o unidad ejecutora...">
            </div>
            <select id="filtroEstadoEntorno">
                <option value="">Todos los estados</option>
                <option value="V">Vigente</option>
                <option value="C">Caduco</option>
            </select>
            <button type="button" id="refreshTable" class="btn-refresh" title="Recargar listado">
                <i class="fa fa-sync-alt"></i>
            </button>
        </div>

        <div class="col-headers">
            <span>#</span><span>Usuario y Entorno Asignado</span><span>Estado</span><span>Acciones</span>
        </div>

        <div id="dticTableLoading" class="p-4">
            <div class="table-loading"></div>
            <div class="table-loading"></div>
            <div class="table-loading"></div>
        </div>
        <div class="p-0" id="dticTableContainer" style="display:none;">
            <table id="tablaListaEntorno" class="w-100"></table>
            <div class="pagination" id="entornoPagination">
                <p class="pagination-info">Mostrando <strong>0</strong> de <strong>0</strong> asignaciones</p>
                <div class="pagination-nav"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEntorno" tabindex="-1" role="dialog" aria-labelledby="entornoModalTitulo" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content da-modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="entornoModalTitulo">Nueva asignación de entorno</h5>
                <button type="button" class="close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formEntorno" action="" method="post" autocomplete="off">
                    <div class="form-group da-form-group">
                        <label for="idUsuario" class="control-label">Usuario</label>
                        <select id="idUsuario" name="idUsuario" class="form-control" style="width:100%"></select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group da-form-group">
                                <label for="idModulo" class="control-label">Módulo</label>
                                <select id="idModulo" name="idModulo" class="form-control" style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group da-form-group">
                                <label for="idGestion" class="control-label">Gestión</label>
                                <select id="idGestion" name="idGestion" class="form-control" style="width:100%"></select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group da-form-group">
                                <label for="idEstadoPoa" class="control-label">Estado POA</label>
                                <select id="idEstadoPoa" name="idEstadoPoa" class="form-control" style="width:100%"></select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group da-form-group">
                                <label for="idUe" class="control-label">Unidad Ejecutora</label>
                                <select id="idUe" name="idUe" class="form-control" style="width:100%"></select>
                            </div>
                        </div>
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
