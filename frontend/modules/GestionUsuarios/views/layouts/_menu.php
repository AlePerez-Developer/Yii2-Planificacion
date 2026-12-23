<?php

use app\modules\Planificacion\common\helpers\MenuPermisoHelper;
use yii\helpers\Url;

$ver = static fn(string $ruta): bool => MenuPermisoHelper::puedeVer($ruta);
?>
<div class="form-navigation">
    <div class="menu-row menu-row-only">
        <?php if ($ver('GestionUsuarios/usuario/index') || $ver('GestionUsuarios/rol-menu-permiso/index') || $ver('GestionUsuarios/usuario-entorno/index')): ?>
        <div class="dropdown">
            <button class="dropbtn">Usuarios ▾</button>
            <div class="dropdown-content">
                <?php if ($ver('GestionUsuarios/usuario/index')): ?><a href="<?= Url::to(['/GestionUsuarios/usuario/index']) ?>">Administrar Usuarios</a><?php endif; ?>
                <?php if ($ver('GestionUsuarios/rol-menu-permiso/index')): ?><a href="<?= Url::to(['/GestionUsuarios/rol-menu-permiso/index']) ?>">Asignar Permisos Rol</a><?php endif; ?>
                <?php if ($ver('GestionUsuarios/usuario-entorno/index')): ?><a href="<?= Url::to(['/GestionUsuarios/usuario-entorno/index']) ?>">Asignar Permisos Entorno</a><?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($ver('GestionUsuarios/rol/index') || $ver('GestionUsuarios/modulo/index') || $ver('GestionUsuarios/menu/index') || $ver('GestionUsuarios/estado-poa/index') || $ver('GestionUsuarios/permiso/index')): ?>
        <div class="dropdown">
            <button class="dropbtn">Catálogos ▾</button>
            <div class="dropdown-content">
                <?php if ($ver('GestionUsuarios/rol/index')): ?><a href="<?= Url::to(['/GestionUsuarios/rol/index']) ?>">Manejar Roles</a><?php endif; ?>
                <?php if ($ver('GestionUsuarios/modulo/index')): ?><a href="<?= Url::to(['/GestionUsuarios/modulo/index']) ?>">Manejar Módulos</a><?php endif; ?>
                <?php if ($ver('GestionUsuarios/menu/index')): ?><a href="<?= Url::to(['/GestionUsuarios/menu/index']) ?>">Manejar Menú</a><?php endif; ?>
                <?php if ($ver('GestionUsuarios/estado-poa/index')): ?><a href="<?= Url::to(['/GestionUsuarios/estado-poa/index']) ?>">Estado POA</a><?php endif; ?>
                <?php if ($ver('GestionUsuarios/permiso/index')): ?><a href="<?= Url::to(['/GestionUsuarios/permiso/index']) ?>">Crear Permisos</a><?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
