<?php

namespace app\modules\GestionUsuarios\controllers;

use app\controllers\BaseController;
use app\modules\GestionUsuarios\formModels\PermisoForm;
use app\modules\GestionUsuarios\services\PermisoService;
use app\modules\Planificacion\common\exceptions\ValidationException;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\BadRequestHttpException;

class PermisoController extends BaseController
{
    protected array $accionesSinValidacion = ['index'];

    public function __construct(
        $id,
        $module,
        private PermisoService $service,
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
                    'listar-todo' => ['get', 'post'],
                    'guardar' => ['post'],
                    'actualizar' => ['post'],
                    'cambiar-estado' => ['post'],
                    'eliminar' => ['post'],
                    'buscar' => ['post'],
                    'verificar-codigo' => ['post'],
                ],
            ],
        ];
    }

    /**
     * @throws BadRequestHttpException
     */
    public function beforeAction($action): bool
    {
        if ($action->id === 'listar-todo') {
            $this->enableCsrfValidation = false;
        }
        return parent::beforeAction($action);
    }

    public function actionIndex(): string
    {
        return $this->render('index');
    }

    public function actionListarTodo(): array
    {
        return $this->withTryCatch(fn() => $this->service->listarTodo());
    }

    public function actionGuardar(): array
    {
        return $this->withTryCatch(function () {
            $form = new PermisoForm();
            if (!$form->load(Yii::$app->request->post(), '') || !$form->validate()) {
                throw new ValidationException(Yii::$app->params['ERROR_ENVIO_DATOS'], $form->getErrors(), 400);
            }
            return $this->service->guardar($form);
        });
    }

    public function actionActualizar(): array
    {
        return $this->withTryCatch(function () {
            $id = $this->obtenerId();
            $form = new PermisoForm();
            if (!$form->load(Yii::$app->request->post(), '') || !$form->validate()) {
                throw new ValidationException(Yii::$app->params['ERROR_ENVIO_DATOS'], $form->getErrors(), 400);
            }
            return $this->service->actualizar($id, $form);
        });
    }

    public function actionCambiarEstado(): array
    {
        return $this->withTryCatch(function () {
            $id = $this->obtenerId();
            $codigoEstado = Yii::$app->request->post('codigoEstado');
            return $this->service->cambiarEstado($id, $codigoEstado ?: null);
        });
    }

    public function actionEliminar(): array
    {
        return $this->withTryCatch(fn() => $this->service->eliminar($this->obtenerId()));
    }

    public function actionBuscar(): array
    {
        return $this->withTryCatch(fn() => $this->service->obtenerModelo($this->obtenerId()));
    }

    public function actionVerificarCodigo(): bool
    {
        $id = (string)Yii::$app->request->post('idPermiso', '00000000-0000-0000-0000-000000000000');
        $codigo = (string)Yii::$app->request->post('codigoPermiso', '');
        if ($codigo === '') {
            return false;
        }
        return $this->service->verificarCodigo($id, $codigo);
    }

    private function obtenerId(): string
    {
        $id = (string)Yii::$app->request->post('idPermiso', '');
        if ($id === '') {
            throw new ValidationException(Yii::$app->params['ERROR_ENVIO_DATOS'], 'IdPermiso no enviado.', 400);
        }
        return $id;
    }
}
