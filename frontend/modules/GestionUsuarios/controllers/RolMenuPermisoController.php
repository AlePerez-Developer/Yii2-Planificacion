<?php

namespace app\modules\GestionUsuarios\controllers;

use app\controllers\BaseController;
use app\modules\GestionUsuarios\formModels\RolMenuPermisoForm;
use app\modules\GestionUsuarios\services\RolMenuPermisoService;
use app\modules\Planificacion\common\exceptions\ValidationException;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

class RolMenuPermisoController extends BaseController
{
    protected array $accionesSinValidacion = ['index'];

    public function __construct(
        $id,
        $module,
        private RolMenuPermisoService $service,
        $config = []
    ) {
        parent::__construct($id, $module, $config);
    }

    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [['allow' => true, 'roles' => ['@']]],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'obtener-matriz' => ['post'],
                    'guardar' => ['post'],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        return $this->render('index');
    }

    public function actionObtenerMatriz(): array
    {
        return $this->withTryCatch(function () {
            $idRol = (string)Yii::$app->request->post('idRol', '');
            if ($idRol === '') {
                throw new ValidationException(Yii::$app->params['ERROR_ENVIO_DATOS'], 'Debe seleccionar un rol.', 400);
            }
            return $this->service->obtenerMatrizRol($idRol);
        });
    }

    public function actionGuardar(): array
    {
        return $this->withTryCatch(function () {
            $request = Yii::$app->request;
            $form = new RolMenuPermisoForm();
            $form->idRol = (string)$request->post('idRol', '');
            $asignacionesRaw = $request->post('asignaciones', '[]');
            if (is_string($asignacionesRaw)) {
                $decoded = json_decode($asignacionesRaw, true);
                $form->asignaciones = is_array($decoded) ? $decoded : [];
            } elseif (is_array($asignacionesRaw)) {
                $form->asignaciones = $asignacionesRaw;
            }

            if (!$form->validate()) {
                throw new ValidationException(Yii::$app->params['ERROR_ENVIO_DATOS'], $form->getErrors(), 400);
            }

            return $this->service->guardarMatriz($form);
        });
    }
}
