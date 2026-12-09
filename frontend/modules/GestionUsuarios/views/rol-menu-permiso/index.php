<?php

use app\modules\GestionUsuarios\assets\GestionUsuariosAsset;
use yii\web\JqueryAsset;

GestionUsuariosAsset::register($this);

$this->registerJsFile("@gestionUsuariosModule/js/rol-menu-permiso/s2-declaration.js", [
    'depends' => [JqueryAsset::class]
]);

$this->registerJsFile("@gestionUsuariosModule/js/rol-menu-permiso/index.js", [
    'depends' => [JqueryAsset::class]
]);

$this->title = 'Asignar Permisos Rol';
$this->params['subtitle'] = 'Configure menús y permisos asignados a cada rol de seguridad';
$this->params['icon'] = 'fas fa-user-shield';
$this->params['iconColor'] = 'purple';
$this->params['breadcrumbs'][] = ['label' => 'Gestión de Usuarios', 'url' => ['/GestionUsuarios/dashboard/index']];
$this->params['breadcrumbs'][] = ['label' => 'Asignar Permisos Rol'];
?>

<style>
    .rmp-filter-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 20px;
        margin-bottom: 16px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, .04);
    }
    .rmp-module-group {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        margin-bottom: 16px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(15, 23, 42, .04);
    }
    .rmp-module-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 18px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        gap: 12px;
        flex-wrap: wrap;
    }
    .rmp-module-title-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .rmp-module-badge-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }
    .rmp-module-title {
        margin: 0;
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
    }
    .rmp-menu-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 12px 18px;
        border-bottom: 1px solid #f1f5f9;
        flex-wrap: wrap;
        transition: background .15s ease;
    }
    .rmp-menu-row:last-child {
        border-bottom: none;
    }
    .rmp-menu-row:hover {
        background: #fafcff;
    }
    .rmp-menu-row.has-perms {
        background: #f0fdf4;
    }
    .rmp-menu-info {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 220px;
        flex: 1 1 260px;
    }
    .rmp-menu-name {
        margin: 0;
        font-size: 13.5px;
        font-weight: 600;
        color: #0f172a;
    }
    .rmp-menu-route {
        margin: 2px 0 0;
        font-size: 11.5px;
        color: #64748b;
    }
    .rmp-perms-list {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        flex: 2 1 360px;
        justify-content: flex-end;
    }
    .rmp-perm-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 11px;
        border-radius: 999px;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        user-select: none;
        transition: all .15s ease;
        margin: 0;
    }
    .rmp-perm-pill:hover {
        border-color: #3b82f6;
        color: #1d4ed8;
    }
    .rmp-perm-pill.active {
        background: #ecfdf5;
        border-color: #10b981;
        color: #047857;
    }
    .rmp-perm-pill input {
        margin: 0;
        cursor: pointer;
    }
    .rmp-row-all-btn {
        font-size: 11.5px;
        padding: 4px 10px;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #475569;
        cursor: pointer;
        font-weight: 600;
    }
    .rmp-row-all-btn:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .rmp-empty {
        text-align: center;
        padding: 36px 16px;
        color: #64748b;
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 12px;
    }
</style>

<div class="body">
    <div class="container">
        <div class="header">
            <div class="header-left">
                <div class="logo">🛡️</div>
                <div>
                    <h1>Permisos por rol y menú</h1>
                    <p id="rmpSubtitle" class="subtitle">Seleccione un rol para asignar sus menús y permisos</p>
                </div>
            </div>
            <div class="header-actions">
                <button type="button" id="btnGuardarPermisosRol" class="btn-crear" disabled>💾 Guardar permisos</button>
            </div>
        </div>

        <div class="stats">
            <div class="stat">
                <div class="stat-icon emerald">📋</div>
                <div><p id="rmpCountMenusActivos" class="stat-count">0</p><p class="stat-label">Menús con permiso</p></div>
            </div>
            <div class="stat">
                <div class="stat-icon emerald">🔑</div>
                <div><p id="rmpCountPermisos" class="stat-count">0</p><p class="stat-label">Permisos activos</p></div>
            </div>
            <div class="stat">
                <div class="stat-icon rose">📑</div>
                <div><p id="rmpCountTotalMenus" class="stat-count">0</p><p class="stat-label">Total menús</p></div>
            </div>
        </div>

        <div class="rmp-filter-card">
            <form id="formRolMenuPermiso" autocomplete="off">
                <div class="row align-items-end">
                    <div class="col-md-4">
                        <div class="form-group mb-0">
                            <label for="idRolPermiso" class="control-label font-weight-bold">Rol</label>
                            <select id="idRolPermiso" name="idRol" class="form-control" style="width:100%"></select>
                        </div>
                    </div>
                    <div class="col-md-4 mt-2 mt-md-0">
                        <div class="form-group mb-0">
                            <label for="filtroModuloMatriz" class="control-label font-weight-bold">Filtrar por módulo</label>
                            <select id="filtroModuloMatriz" class="form-control" style="width:100%"></select>
                        </div>
                    </div>
                    <div class="col-md-4 mt-2 mt-md-0">
                        <div class="form-group mb-0">
                            <label for="buscarMenuMatriz" class="control-label font-weight-bold">Buscar menú</label>
                            <input type="text" id="buscarMenuMatriz" class="form-control dtic-input" placeholder="Nombre o ruta del menú...">
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div id="rmpMatrizContainer">
            <div class="rmp-empty">
                <i class="fas fa-user-shield fa-2x mb-2 text-primary"></i>
                <p class="mb-0">Seleccione un rol para configurar los permisos de cada menú.</p>
            </div>
        </div>
    </div>
</div>
