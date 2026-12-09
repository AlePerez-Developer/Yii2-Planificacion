<?php

namespace app\modules\GestionUsuarios\controllers;

use app\controllers\BaseController;
use app\modules\GestionUsuarios\formModels\UsuarioModuloForm;
use app\modules\GestionUsuarios\services\UsuarioModuloService;
use app\modules\Planificacion\common\exceptions\ValidationException;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

class UsuarioModuloController extends BaseController
{
    protected array $accionesSinValidacion = ['index'];

    public function __construct(
        $id,
        $module,
        private UsuarioModuloService $service,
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
                    'obtener-modulos' => ['post'],
                    'guardar' => ['post'],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        return $this->render('index');
    }

    public function actionObtenerModulos(): array
    {
        return $this->withTryCatch(function () {
            $idUsuario = (string)Yii::$app->request->post('idUsuario', '');
            if ($idUsuario === '') {
                throw new ValidationException(Yii::$app->params['ERROR_ENVIO_DATOS'], 'Debe seleccionar un usuario.', 400);
            }
            return $this->service->obtenerModulosUsuario($idUsuario);
        });
    }

    public function actionGuardar(): array
    {
        return $this->withTryCatch(function () {
            $request = Yii::$app->request;
            $form = new UsuarioModuloForm();
            $form->idUsuario = (string)$request->post('idUsuario', '');
            $modulos = $request->post('modulos', []);
            $form->modulos = is_array($modulos) ? $modulos : [];

            if (!$form->validate()) {
                throw new ValidationException(Yii::$app->params['ERROR_ENVIO_DATOS'], $form->getErrors(), 400);
            }

            return $this->service->guardarAsignacion($form);
        });
    }
}
