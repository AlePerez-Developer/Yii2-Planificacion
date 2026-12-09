<?php

namespace app\modules\GestionUsuarios\assets;

use app\modules\Planificacion\assets\PlanificacionAsset;
use yii\web\AssetBundle;

class GestionUsuariosAsset extends AssetBundle
{
    public $sourcePath = '@app/modules/GestionUsuarios/assets';

    public $css = [
        'css/gestion-usuarios.css',
    ];

    public $depends = [
        PlanificacionAsset::class,
    ];
}
