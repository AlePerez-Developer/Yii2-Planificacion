<?php

use yii\helpers\Url;
?>
<div class="form-navigation">
    <div class="menu-row menu-row-only">
        <div class="dropdown">
            <button class="dropbtn">Carga Horaria ▾</button>
            <div class="dropdown-content">
                <a href="<?= Url::to(['/PlanificacionCH/planificar-carga-horaria/index']) ?>">Planificar Carga Horaria</a>
                <a href="<?= Url::to(['/PlanificacionCH/planificar-carga-horaria-matricial/index']) ?>">Carga Horaria Matricial</a>
            </div>
        </div>
    </div>
</div>
