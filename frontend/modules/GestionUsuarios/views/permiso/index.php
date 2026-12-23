<?php

use app\modules\GestionUsuarios\assets\GestionUsuariosAsset;
use yii\web\JqueryAsset;

GestionUsuariosAsset::register($this);

$this->registerJsFile("@gestionUsuariosModule/js/permiso/index.js", [
    'depends' => [JqueryAsset::class]
]);

$this->registerJsFile("@gestionUsuariosModule/js/permiso/dt-declaration.js", [
    'depends' => [JqueryAsset::class]
]);

$this->title = 'Crear Permisos';
$this->params['subtitle'] = 'Administración del catálogo de permisos del sistema';
$this->params['icon'] = 'fas fa-key';
$this->params['iconColor'] = 'danger';
$this->params['breadcrumbs'][] = ['label' => 'Gestión de Usuarios', 'url' => ['/GestionUsuarios/dashboard/index']];
$this->params['breadcrumbs'][] = ['label' => 'Crear Permisos'];
?>

<div class="body">
    <div class="container">
        <div class="header">
            <div class="header-left">
                <div class="logo">🔑</div>
                <div>
                    <h1>Listado de permisos</h1>
                    <p id="permisoSubtitleTotal" class="subtitle">0 permisos registrados</p>
                </div>
            </div>
            <div class="header-actions">
                <button type="button" id="btnNuevoPermiso" class="btn-crear">＋ Nuevo registro</button>
            </div>
        </div>

        <div class="stats">
            <div class="stat">
                <div class="stat-icon emerald">✅</div>
                <div><p id="permisoCountVigentes" class="stat-count">0</p><p class="stat-label">Vigentes</p></div>
            </div>
            <div class="stat">
                <div class="stat-icon rose">✖</div>
                <div><p id="permisoCountCaducos" class="stat-count">0</p><p class="stat-label">Caducos</p></div>
            </div>
        </div>

        <div class="toolbar">
            <div class="search">
                <input id="buscarPermiso" type="text" placeholder="Buscar por código o descripción de permiso...">
            </div>
            <select id="filtroEstadoPermiso">
                <option value="">Todos los estados</option>
                <option value="V">Vigente</option>
                <option value="C">Caduco</option>
            </select>
            <button type="button" id="refreshTable" class="btn-refresh" title="Recargar listado">
                <i class="fa fa-sync-alt"></i>
            </button>
        </div>

        <div class="col-headers">
            <span>#</span><span>Permiso</span><span>Estado</span><span>Acciones</span>
        </div>

        <div id="dticTableLoading" class="p-4">
            <div class="table-loading"></div>
            <div class="table-loading"></div>
            <div class="table-loading"></div>
        </div>
        <div class="p-0" id="dticTableContainer" style="display:none;">
            <table id="tablaListaPermisos" class="w-100"></table>
            <div class="pagination" id="permisoPagination">
                <p class="pagination-info">Mostrando <strong>0</strong> de <strong>0</strong> permisos</p>
                <div class="pagination-nav"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPermiso" tabindex="-1" role="dialog" aria-labelledby="permisoModalTitulo" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content da-modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="permisoModalTitulo">Ingreso de datos</h5>
                <button type="button" class="close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formPermiso" action="" method="post" autocomplete="off">
                    <div class="form-group da-form-group">
                        <label for="codigoPermiso" class="control-label">Código de Permiso</label>
                        <input type="text" class="form-control input-sm dtic-input" id="codigoPermiso" name="codigoPermiso" maxlength="50" placeholder="ver, guardar, editar, eliminar, reporte">
                    </div>
                    <div class="form-group da-form-group">
                        <label for="descripcion" class="control-label">Descripción</label>
                        <textarea class="form-control input-sm dtic-input" id="descripcion" name="descripcion" rows="2" maxlength="500" placeholder="Descripción del permiso"></textarea>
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
