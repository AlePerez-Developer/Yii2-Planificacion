<?php

use app\modules\GestionUsuarios\assets\GestionUsuariosAsset;
use yii\web\JqueryAsset;

GestionUsuariosAsset::register($this);

$this->registerJsFile("@gestionUsuariosModule/js/menu/s2-declaration.js", [
    'depends' => [JqueryAsset::class]
]);

$this->registerJsFile("@gestionUsuariosModule/js/menu/index.js", [
    'depends' => [JqueryAsset::class]
]);

$this->registerJsFile("@gestionUsuariosModule/js/menu/dt-declaration.js", [
    'depends' => [JqueryAsset::class]
]);

$this->title = 'Manejar Menú';
$this->params['subtitle'] = 'Administración de opciones de menú asociadas a cada módulo';
$this->params['icon'] = 'fas fa-bars';
$this->params['iconColor'] = 'indigo';
$this->params['breadcrumbs'][] = ['label' => 'Gestión de Usuarios', 'url' => ['/GestionUsuarios/dashboard/index']];
$this->params['breadcrumbs'][] = ['label' => 'Manejar Menú'];
?>

<div class="body">
    <div class="container">
        <div class="header">
            <div class="header-left">
                <div class="logo">📑</div>
                <div>
                    <h1>Listado de menús</h1>
                    <p id="menuSubtitleTotal" class="subtitle">0 menús registrados</p>
                </div>
            </div>
            <div class="header-actions">
                <button type="button" id="btnNuevoMenu" class="btn-crear">＋ Nuevo registro</button>
            </div>
        </div>

        <div class="stats">
            <div class="stat">
                <div class="stat-icon emerald">✅</div>
                <div><p id="menuCountVigentes" class="stat-count">0</p><p class="stat-label">Vigentes</p></div>
            </div>
            <div class="stat">
                <div class="stat-icon rose">✖</div>
                <div><p id="menuCountCaducos" class="stat-count">0</p><p class="stat-label">Caducos</p></div>
            </div>
        </div>

        <div class="toolbar">
            <div class="search">
                <input id="buscarMenu" type="text" placeholder="Buscar por nombre, módulo, ruta o código de permiso...">
            </div>
            <select id="filtroEstadoMenu">
                <option value="">Todos los estados</option>
                <option value="V">Vigente</option>
                <option value="C">Caduco</option>
            </select>
            <button type="button" id="refreshTable" class="btn-refresh" title="Recargar listado">
                <i class="fa fa-sync-alt"></i>
            </button>
        </div>

        <div class="col-headers">
            <span>#</span><span>Menú</span><span>Estado</span><span>Acciones</span>
        </div>

        <div id="dticTableLoading" class="p-4">
            <div class="table-loading"></div>
            <div class="table-loading"></div>
            <div class="table-loading"></div>
        </div>
        <div class="p-0" id="dticTableContainer" style="display:none;">
            <table id="tablaListaMenus" class="w-100"></table>
            <div class="pagination" id="menuPagination">
                <p class="pagination-info">Mostrando <strong>0</strong> de <strong>0</strong> menús</p>
                <div class="pagination-nav"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalMenu" tabindex="-1" role="dialog" aria-labelledby="menuModalTitulo" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content da-modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="menuModalTitulo">Ingreso de datos</h5>
                <button type="button" class="close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formMenu" action="" method="post" autocomplete="off">
                    <div class="form-group da-form-group">
                        <label for="idModulo" class="control-label">Módulo</label>
                        <select id="idModulo" name="idModulo" class="form-control" style="width:100%"></select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group da-form-group">
                                <label for="nombre" class="control-label">Nombre del Menú</label>
                                <input type="text" class="form-control input-sm dtic-input" id="nombre" name="nombre" maxlength="500" placeholder="Ej: Administrar Usuarios">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group da-form-group">
                                <label for="codigoPermiso" class="control-label">Código de Permiso</label>
                                <input type="text" class="form-control input-sm dtic-input" id="codigoPermiso" name="codigoPermiso" maxlength="50" placeholder="Ej: USUARIOS_ADMIN">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group da-form-group">
                                <label for="ruta" class="control-label">Ruta</label>
                                <input type="text" class="form-control input-sm dtic-input" id="ruta" name="ruta" maxlength="500" placeholder="Ej: GestionUsuarios/usuario/index">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group da-form-group">
                                <label for="icono" class="control-label">Ícono (FontAwesome)</label>
                                <input type="text" class="form-control input-sm dtic-input" id="icono" name="icono" maxlength="50" value="fas fa-bars" placeholder="Ej: fas fa-users">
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
