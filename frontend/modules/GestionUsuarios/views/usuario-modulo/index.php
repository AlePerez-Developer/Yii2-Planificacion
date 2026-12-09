<?php

use app\modules\GestionUsuarios\assets\GestionUsuariosAsset;
use yii\web\JqueryAsset;

GestionUsuariosAsset::register($this);

$this->registerJsFile("@gestionUsuariosModule/js/usuario-modulo/s2-declaration.js", [
    'depends' => [JqueryAsset::class]
]);

$this->registerJsFile("@gestionUsuariosModule/js/usuario-modulo/index.js", [
    'depends' => [JqueryAsset::class]
]);

$this->title = 'Asignar Módulos';
$this->params['subtitle'] = 'Asigne uno o más módulos habilitados a un usuario existente';
$this->params['icon'] = 'fas fa-cubes';
$this->params['iconColor'] = 'info';
$this->params['breadcrumbs'][] = ['label' => 'Gestión de Usuarios', 'url' => ['/GestionUsuarios/dashboard/index']];
$this->params['breadcrumbs'][] = ['label' => 'Asignar Módulos'];
?>

<style>
    .um-selector-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 20px;
        margin-bottom: 16px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, .04);
    }
    .um-modulos-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 14px;
        margin-top: 14px;
    }
    .um-modulo-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        cursor: pointer;
        transition: all .18s ease;
    }
    .um-modulo-card:hover {
        border-color: #93c5fd;
        box-shadow: 0 6px 14px rgba(37, 99, 235, .08);
    }
    .um-modulo-card.selected {
        border-color: #10b981;
        background: #f0fdf4;
    }
    .um-modulo-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }
    .um-modulo-icon {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        font-size: 17px;
        flex-shrink: 0;
    }
    .um-modulo-name {
        margin: 0;
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
    }
    .um-modulo-meta {
        margin: 2px 0 0;
        font-size: 12px;
        color: #64748b;
    }
    .um-empty {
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
                <div class="logo">🧩</div>
                <div>
                    <h1>Asignación de módulos por usuario</h1>
                    <p id="umSubtitle" class="subtitle">Seleccione un usuario para administrar sus módulos habilitados</p>
                </div>
            </div>
            <div class="header-actions">
                <button type="button" id="btnGuardarModulos" class="btn-crear" disabled>💾 Guardar asignación</button>
            </div>
        </div>

        <div class="stats">
            <div class="stat">
                <div class="stat-icon emerald">✅</div>
                <div><p id="umCountAsignados" class="stat-count">0</p><p class="stat-label">Asignados</p></div>
            </div>
            <div class="stat">
                <div class="stat-icon rose">📦</div>
                <div><p id="umCountDisponibles" class="stat-count">0</p><p class="stat-label">Total módulos</p></div>
            </div>
        </div>

        <div class="um-selector-card">
            <form id="formUsuarioModulo" autocomplete="off">
                <div class="row align-items-end">
                    <div class="col-md-6">
                        <div class="form-group mb-0">
                            <label for="idUsuarioModulo" class="control-label font-weight-bold">Usuario</label>
                            <select id="idUsuarioModulo" name="idUsuario" class="form-control" style="width:100%"></select>
                        </div>
                    </div>
                    <div class="col-md-4 mt-2 mt-md-0">
                        <div class="form-group mb-0">
                            <label for="buscarModuloAsignar" class="control-label font-weight-bold">Filtrar módulos</label>
                            <input type="text" id="buscarModuloAsignar" class="form-control dtic-input" placeholder="Buscar por nombre o código...">
                        </div>
                    </div>
                    <div class="col-md-2 mt-2 mt-md-0 text-md-right">
                        <button type="button" id="btnToggleTodosModulos" class="btn btn-sm btn-outline-primary" disabled>
                            Marcar todos
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div id="umModulosContainer">
            <div class="um-empty">
                <i class="fas fa-user-check fa-2x mb-2 text-primary"></i>
                <p class="mb-0">Seleccione un usuario para visualizar y asignar sus módulos.</p>
            </div>
        </div>
    </div>
</div>
