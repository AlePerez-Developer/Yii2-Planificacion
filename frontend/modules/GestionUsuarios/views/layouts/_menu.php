<?php

use yii\helpers\Url;
?>
<div class="form-navigation">
    <div class="menu-row menu-row-only">
        <div class="dropdown">
            <button class="dropbtn">Usuarios ▾</button>
            <div class="dropdown-content">
                <a href="<?= Url::to(['/GestionUsuarios/usuario/index']) ?>">Administrar Usuarios</a>
                <a href="<?= Url::to(['/GestionUsuarios/usuario-modulo/index']) ?>">Asignar Módulos</a>
                <div class="dropdown-divider"></div>
                <a href="<?= Url::to(['/GestionUsuarios/rol-menu-permiso/index']) ?>">Asignar Permisos Rol</a>
                <a href="<?= Url::to(['/GestionUsuarios/usuario-entorno/index']) ?>">Asignar Permisos Entorno</a>
            </div>
        </div>

        <div class="dropdown">
            <button class="dropbtn">Catálogos ▾</button>
            <div class="dropdown-content">
                <a href="<?= Url::to(['/GestionUsuarios/rol/index']) ?>">Manejar Roles</a>
                <a href="<?= Url::to(['/GestionUsuarios/modulo/index']) ?>">Manejar Módulos</a>
                <a href="<?= Url::to(['/GestionUsuarios/menu/index']) ?>">Manejar Menú</a>
                <a href="<?= Url::to(['/GestionUsuarios/estado-poa/index']) ?>">Estado POA</a>
                <a href="<?= Url::to(['/GestionUsuarios/permiso/index']) ?>">Crear Permisos</a>
            </div>
        </div>
    </div>
</div>
