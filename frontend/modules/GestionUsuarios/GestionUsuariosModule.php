<?php

namespace app\modules\GestionUsuarios;

use app\modules\Planificacion\common\helpers\MenuPermisoHelper;
use common\models\seguridad\Usuario;
use Yii;
use yii\base\Module;
use yii\web\ForbiddenHttpException;

class GestionUsuariosModule extends Module
{
    public $controllerNamespace = 'app\modules\GestionUsuarios\controllers';
    public $defaultRoute = 'dashboard/index';

    public function init(): void
    {
        parent::init();
    }

    /**
     * @throws ForbiddenHttpException
     */
    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        if (Yii::$app->user->isGuest) {
            return true;
        }

        $identity = Yii::$app->user->identity;
        if (!$identity instanceof Usuario || !$identity->tieneAsignadoModuloRuta('GestionUsuarios')) {
            throw new ForbiddenHttpException('No tiene asignado el módulo de gestión de usuarios.');
        }

        $ruta = $action->controller->uniqueId . '/index';
        MenuPermisoHelper::asegurarAccion($ruta, MenuPermisoHelper::codigoDeAccion($action->id));

        return true;
    }
}
