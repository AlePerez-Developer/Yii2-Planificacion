<?php

use app\modules\GestionUsuarios\assets\GestionUsuariosAsset;
use app\modules\Planificacion\common\helpers\MenuPermisoHelper;
use yii\helpers\Url;

/* @var $this yii\web\View */

GestionUsuariosAsset::register($this);

$this->title = 'Gestión de Usuarios y Seguridad';
$this->params['subtitle'] = 'Administración de usuarios, roles, módulos, menús y permisos de entorno';
$this->params['icon'] = 'fas fa-users-cog';
$this->params['iconColor'] = 'primary';
$this->params['breadcrumbs'][] = ['label' => '/ Gestión de Usuarios'];

$menuUsuarios = [
    [
        'titulo' => 'Administrar Usuarios',
        'descripcion' => 'Crear, editar, activar y gestionar los usuarios del sistema.',
        'icono' => 'fas fa-users',
        'color' => '#2563eb',
        'ruta' => ['/GestionUsuarios/usuario/index'],
        'permiso' => 'GestionUsuarios/usuario/index',
    ],
    [
        'titulo' => 'Asignar Permisos Rol',
        'descripcion' => 'Configure la matriz de menús y permisos por cada rol.',
        'icono' => 'fas fa-user-shield',
        'color' => '#8b5cf6',
        'ruta' => ['/GestionUsuarios/rol-menu-permiso/index'],
        'permiso' => 'GestionUsuarios/rol-menu-permiso/index',
    ],
    [
        'titulo' => 'Asignar Permisos Entorno',
        'descripcion' => 'Gestione módulo, gestión, estado POA y unidad ejecutora por usuario.',
        'icono' => 'fas fa-sitemap',
        'color' => '#10b981',
        'ruta' => ['/GestionUsuarios/usuario-entorno/index'],
        'permiso' => 'GestionUsuarios/usuario-entorno/index',
    ],
];

$menuCatalogos = [
    [
        'titulo' => 'Manejar Roles',
        'descripcion' => 'Administración del catálogo de roles de seguridad.',
        'icono' => 'fas fa-id-badge',
        'color' => '#f59e0b',
        'ruta' => ['/GestionUsuarios/rol/index'],
        'permiso' => 'GestionUsuarios/rol/index',
    ],
    [
        'titulo' => 'Manejar Módulos',
        'descripcion' => 'Registro y configuración visual de módulos del sistema.',
        'icono' => 'fas fa-th-large',
        'color' => '#06b6d4',
        'ruta' => ['/GestionUsuarios/modulo/index'],
        'permiso' => 'GestionUsuarios/modulo/index',
    ],
    [
        'titulo' => 'Manejar Menú',
        'descripcion' => 'Administración de opciones de menú asociadas a módulos.',
        'icono' => 'fas fa-bars',
        'color' => '#6366f1',
        'ruta' => ['/GestionUsuarios/menu/index'],
        'permiso' => 'GestionUsuarios/menu/index',
    ],
    [
        'titulo' => 'Estado POA',
        'descripcion' => 'Catálogo de etapas y estados del POA.',
        'icono' => 'fas fa-flag',
        'color' => '#14b8a6',
        'ruta' => ['/GestionUsuarios/estado-poa/index'],
        'permiso' => 'GestionUsuarios/estado-poa/index',
    ],
    [
        'titulo' => 'Crear Permisos',
        'descripcion' => 'Definición de códigos y descripciones de permisos.',
        'icono' => 'fas fa-key',
        'color' => '#ef4444',
        'ruta' => ['/GestionUsuarios/permiso/index'],
        'permiso' => 'GestionUsuarios/permiso/index',
    ],
];
?>

<style>
    .gu-section-title {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: #64748b;
        margin: 18px 0 12px;
    }
    .gu-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
        gap: 14px;
    }
    .gu-card {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 18px;
        text-decoration: none !important;
        color: #0f172a;
        transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    }
    .gu-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 22px rgba(15, 23, 42, .08);
        border-color: #cbd5e1;
        color: #0f172a;
    }
    .gu-card-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        font-size: 18px;
        flex-shrink: 0;
    }
    .gu-card-title {
        margin: 0 0 4px;
        font-size: 15px;
        font-weight: 700;
        color: #0f172a;
    }
    .gu-card-desc {
        margin: 0;
        font-size: 12.5px;
        color: #64748b;
        line-height: 1.4;
    }
</style>

<div class="body">
    <div class="container">
        <div class="header">
            <div class="header-left">
                <div class="logo">🔐</div>
                <div>
                    <h1>Módulo Gestión de Usuarios</h1>
                    <p class="subtitle">Panel central de administración de seguridad, catálogos y permisos</p>
                </div>
            </div>
        </div>

        <div class="gu-section-title"><i class="fas fa-users mr-1"></i> Usuarios</div>
        <div class="gu-grid">
            <?php foreach ($menuUsuarios as $item): ?>
                <?php if (!MenuPermisoHelper::puedeVer($item['permiso'])) { continue; } ?>
                <a href="<?= Url::to($item['ruta']) ?>" class="gu-card">
                    <div class="gu-card-icon" style="background: <?= $item['color'] ?>">
                        <i class="<?= $item['icono'] ?>"></i>
                    </div>
                    <div>
                        <p class="gu-card-title"><?= $item['titulo'] ?></p>
                        <p class="gu-card-desc"><?= $item['descripcion'] ?></p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="gu-section-title"><i class="fas fa-folder-open mr-1"></i> Catálogos</div>
        <div class="gu-grid">
            <?php foreach ($menuCatalogos as $item): ?>
                <?php if (!MenuPermisoHelper::puedeVer($item['permiso'])) { continue; } ?>
                <a href="<?= Url::to($item['ruta']) ?>" class="gu-card">
                    <div class="gu-card-icon" style="background: <?= $item['color'] ?>">
                        <i class="<?= $item['icono'] ?>"></i>
                    </div>
                    <div>
                        <p class="gu-card-title"><?= $item['titulo'] ?></p>
                        <p class="gu-card-desc"><?= $item['descripcion'] ?></p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>
