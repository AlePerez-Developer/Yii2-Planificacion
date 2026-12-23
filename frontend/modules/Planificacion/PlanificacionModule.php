<?php
namespace app\modules\Planificacion;

use app\modules\Planificacion\common\helpers\MenuPermisoHelper;
use app\modules\Planificacion\services\PeiService;
use Yii;
use yii\base\Module;

class PlanificacionModule extends Module
{
    public function init()
    {
        parent::init();

        Yii::$container->set(PeiService::class, PeiService::class);
    }

    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        if (Yii::$app->user->isGuest) {
            return true;
        }

        MenuPermisoHelper::asegurarAccion(
            self::rutaMenu($action->controller->uniqueId),
            MenuPermisoHelper::codigoDeAccion($action->id)
        );

        return true;
    }

    private static function rutaMenu(string $uniqueId): string
    {
        $ruta = $uniqueId . '/index';
        $formulario = Yii::$app->request->get('formulario', Yii::$app->request->post('formulario', ''));
        if ($formulario !== '' && $formulario !== null) {
            $ruta .= '?formulario=' . (int)$formulario;
        }

        return $ruta;
    }
}



