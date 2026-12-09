<?php

namespace app\modules\GestionUsuarios;

use yii\base\Module;

class GestionUsuariosModule extends Module
{
    public $controllerNamespace = 'app\modules\GestionUsuarios\controllers';
    public $defaultRoute = 'dashboard/index';

    public function init(): void
    {
        parent::init();
    }
}
