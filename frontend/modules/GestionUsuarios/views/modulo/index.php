<?php

use app\modules\GestionUsuarios\assets\GestionUsuariosAsset;
use yii\web\JqueryAsset;

GestionUsuariosAsset::register($this);

$this->registerJsFile("@gestionUsuariosModule/js/modulo/index.js", [
    'depends' => [JqueryAsset::class]
]);

$this->registerJsFile("@gestionUsuariosModule/js/modulo/dt-declaration.js", [
    'depends' => [JqueryAsset::class]
]);

$this->title = 'Manejar Módulos';
$this->params['subtitle'] = 'Administración de módulos del sistema';
$this->params['icon'] = 'fas fa-th-large';
$this->params['iconColor'] = 'info';
$this->params['breadcrumbs'][] = ['label' => 'Gestión de Usuarios', 'url' => ['/GestionUsuarios/dashboard/index']];
$this->params['breadcrumbs'][] = ['label' => 'Manejar Módulos'];
?>

<div class="body">
    <div class="container">
        <div class="header">
            <div class="header-left">
                <div class="logo">📦</div>
                <div>
                    <h1>Listado de módulos</h1>
                    <p id="moduloSubtitleTotal" class="subtitle">0 módulos registrados</p>
                </div>
            </div>
            <div class="header-actions">
                <button type="button" id="btnNuevoModulo" class="btn-crear">＋ Nuevo registro</button>
            </div>
        </div>

        <div class="stats">
            <div class="stat">
                <div class="stat-icon emerald">✅</div>
                <div><p id="moduloCountVigentes" class="stat-count">0</p><p class="stat-label">Vigentes</p></div>
            </div>
            <div class="stat">
                <div class="stat-icon rose">✖</div>
                <div><p id="moduloCountCaducos" class="stat-count">0</p><p class="stat-label">Caducos</p></div>
            </div>
        </div>

        <div class="toolbar">
            <div class="search">
                <input id="buscarModulo" type="text" placeholder="Buscar por código, nombre o ruta...">
            </div>
            <select id="filtroEstadoModulo">
                <option value="">Todos los estados</option>
                <option value="V">Vigente</option>
                <option value="C">Caduco</option>
            </select>
            <button type="button" id="refreshTable" class="btn-refresh" title="Recargar listado">
                <i class="fa fa-sync-alt"></i>
            </button>
        </div>

        <div class="col-headers">
            <span>#</span><span>Módulo</span><span>Estado</span><span>Acciones</span>
        </div>

        <div id="dticTableLoading" class="p-4">
            <div class="table-loading"></div>
            <div class="table-loading"></div>
            <div class="table-loading"></div>
        </div>
        <div class="p-0" id="dticTableContainer" style="display:none;">
            <table id="tablaListaModulos" class="w-100"></table>
            <div class="pagination" id="moduloPagination">
                <p class="pagination-info">Mostrando <strong>0</strong> de <strong>0</strong> módulos</p>
                <div class="pagination-nav"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalModulo" tabindex="-1" role="dialog" aria-labelledby="moduloModalTitulo" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content da-modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="moduloModalTitulo">Ingreso de datos</h5>
                <button type="button" class="close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formModulo" action="" method="post" autocomplete="off">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group da-form-group">
                                <label for="codigo" class="control-label">Código</label>
                                <input type="text" class="form-control input-sm dtic-input" id="codigo" name="codigo" maxlength="50" placeholder="Ej: GESTION_USUARIOS">
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group da-form-group">
                                <label for="nombre" class="control-label">Nombre</label>
                                <input type="text" class="form-control input-sm dtic-input" id="nombre" name="nombre" maxlength="500" placeholder="Nombre del módulo">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group da-form-group">
                                <label for="routePrefix" class="control-label">Prefijo de Ruta</label>
                                <input type="text" class="form-control input-sm dtic-input" id="routePrefix" name="routePrefix" maxlength="500" placeholder="Ej: GestionUsuarios">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group da-form-group">
                                <label for="dashboardRoute" class="control-label">Ruta Dashboard</label>
                                <input type="text" class="form-control input-sm dtic-input" id="dashboardRoute" name="dashboardRoute" maxlength="500" placeholder="Ej: /GestionUsuarios/dashboard/index">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group da-form-group">
                                <label for="color" class="control-label">Color</label>
                                <input type="color" class="form-control input-sm dtic-input" id="color" name="color" value="#2563eb" style="height:42px;padding:4px;">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group da-form-group">
                                <label for="icono" class="control-label">Ícono (FontAwesome)</label>
                                <input type="text" class="form-control input-sm dtic-input" id="icono" name="icono" maxlength="50" value="fas fa-cube" placeholder="Ej: fas fa-users-cog">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group da-form-group">
                                <label for="orden" class="control-label">Orden</label>
                                <input type="number" class="form-control input-sm dtic-input" id="orden" name="orden" min="0" value="1">
                            </div>
                        </div>
                    </div>
                    <div class="form-group da-form-group form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" id="visible" name="visible" value="1" checked>
                        <label class="form-check-label control-label" for="visible">¿Visible en el menú lateral?</label>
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
