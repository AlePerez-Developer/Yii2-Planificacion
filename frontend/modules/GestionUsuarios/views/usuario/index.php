<?php

use app\modules\GestionUsuarios\assets\GestionUsuariosAsset;
use yii\web\JqueryAsset;

GestionUsuariosAsset::register($this);

$this->registerJsFile("@gestionUsuariosModule/js/usuario/index.js", [
    'depends' => [JqueryAsset::class]
]);

$this->registerJsFile("@gestionUsuariosModule/js/usuario/dt-declaration.js", [
    'depends' => [JqueryAsset::class]
]);

$this->title = 'Administrar Usuarios';
$this->params['subtitle'] = 'Gestión de usuarios registrados en el módulo de seguridad';
$this->params['icon'] = 'fas fa-users';
$this->params['iconColor'] = 'primary';
$this->params['breadcrumbs'][] = ['label' => 'Gestión de Usuarios', 'url' => ['/GestionUsuarios/dashboard/index']];
$this->params['breadcrumbs'][] = ['label' => 'Administrar Usuarios'];
?>

<div class="body">
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-left">
                <div class="logo">👤</div>
                <div>
                    <h1>Listado de usuarios</h1>
                    <p id="usuarioSubtitleTotal" class="subtitle">0 usuarios registrados</p>
                </div>
            </div>
            <div class="header-actions">
                <button type="button" id="btnNuevoUsuario" class="btn-crear">＋ Nuevo registro</button>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats">
            <div class="stat">
                <div class="stat-icon emerald">✅</div>
                <div><p id="usuarioCountVigentes" class="stat-count">0</p><p class="stat-label">Vigentes</p></div>
            </div>
            <div class="stat">
                <div class="stat-icon rose">✖</div>
                <div><p id="usuarioCountCaducos" class="stat-count">0</p><p class="stat-label">Caducos</p></div>
            </div>
        </div>

        <!-- Toolbar -->
        <div class="toolbar">
            <div class="search">
                <input id="buscarUsuario" type="text" placeholder="Buscar por código, nick, persona o token...">
            </div>
            <select id="filtroEstadoUsuario">
                <option value="">Todos los estados</option>
                <option value="V">Vigente</option>
                <option value="C">Caduco</option>
            </select>
            <button type="button" id="refreshTable" class="btn-refresh" title="Recargar listado">
                <i class="fa fa-sync-alt"></i>
            </button>
        </div>

        <!-- Encabezado de columnas -->
        <div class="col-headers">
            <span>#</span><span>Usuario</span><span>Estado</span><span>Acciones</span>
        </div>

        <div id="dticTableLoading" class="p-4">
            <div class="table-loading"></div>
            <div class="table-loading"></div>
            <div class="table-loading"></div>
        </div>
        <div class="p-0" id="dticTableContainer" style="display:none;">
            <table id="tablaListaUsuarios" class="w-100"></table>
            <div class="pagination" id="usuarioPagination">
                <p class="pagination-info">Mostrando <strong>0</strong> de <strong>0</strong> usuarios</p>
                <div class="pagination-nav"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalUsuario" tabindex="-1" role="dialog" aria-labelledby="usuarioModalTitulo" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content da-modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="usuarioModalTitulo">Ingreso de datos</h5>
                <button type="button" class="close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formUsuario" action="" method="post" autocomplete="off">
                    <div class="form-group da-form-group">
                        <label for="idPersona" class="control-label">Id Persona (CI / Identificador)</label>
                        <input type="text" class="form-control input-sm dtic-input" id="idPersona" name="idPersona" maxlength="50" placeholder="Ej: 1234567">
                    </div>
                    <div class="form-group da-form-group">
                        <label for="codigoUsuario" class="control-label">Código de Usuario</label>
                        <input type="text" class="form-control input-sm dtic-input" id="codigoUsuario" name="codigoUsuario" maxlength="50" placeholder="Ej: JPEREZ">
                    </div>
                    <div class="form-group da-form-group">
                        <label for="nick" class="control-label">Nick / Alias</label>
                        <input type="text" class="form-control input-sm dtic-input" id="nick" name="nick" maxlength="500" placeholder="Nombre visible o alias del usuario">
                    </div>
                    <div class="form-group da-form-group">
                        <label for="tokenPortal" class="control-label">Token Portal</label>
                        <input type="text" class="form-control input-sm dtic-input" id="tokenPortal" name="tokenPortal" maxlength="500" placeholder="Token de acceso desde portal">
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
