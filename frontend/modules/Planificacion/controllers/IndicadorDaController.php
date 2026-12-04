<?php

namespace app\modules\Planificacion\controllers;

use app\controllers\BaseController;
use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\formModels\AsignacionIndicadorDaForm;
use app\modules\Planificacion\services\IndicadorDaService;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\BadRequestHttpException;

/**
 * Asignación indicador ↔ dirección administrativa (estratégico o presupuestario).
 *
 * @noinspection PhpUnused
 */
class IndicadorDaController extends BaseController
{
    protected array $accionesSinValidacion = ['index'];

    private IndicadorDaService $service;

    public function __construct($id, $module, IndicadorDaService $service, $config = [])
    {
        $this->service = $service;
        parent::__construct($id, $module, $config);
    }

    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => [],
                'rules' => [
                    ['actions' => [], 'allow' => true, 'roles' => ['?']],
                    ['actions' => [], 'allow' => true, 'roles' => ['@']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'listar-indicadores' => ['get', 'post'],
                    'listar-das' => ['post'],
                    'asignar' => ['post'],
                    'eliminar' => ['post'],
                ],
            ],
        ];
    }

    /**
     * @throws BadRequestHttpException
     */
    public function beforeAction($action): bool
    {
        if (in_array($action->id, ['listar-indicadores', 'listar-das'], true)) {
            $this->enableCsrfValidation = false;
        }
        return parent::beforeAction($action);
    }

    public function actionIndex(): string
    {
        $tipo = $this->resolverTipoDesdeRequest(false);

        return $this->render('index', [
            'tipo' => $tipo,
            'idGestion' => $this->obtenerIdGestionContexto(),
        ]);
    }

    /**
     * @noinspection PhpUnused
     */
    public function actionListarIndicadores(): array
    {
        return $this->withTryCatch(function () {
            $tipo = $this->resolverTipoDesdeRequest(true);
            $idGestion = $this->obtenerIdGestionContexto();
            return $this->service->listarIndicadores($tipo, $idGestion);
        });
    }

    /**
     * @noinspection PhpUnused
     */
    public function actionListarDas(): array
    {
        return $this->withTryCatch(function () {
            $idIndicador = $this->obtenerIdIndicador();
            $tipo = $this->resolverTipoDesdeRequest(true);
            $idGestion = $this->obtenerIdGestionContexto();
            return $this->service->listarDasPorIndicador($idIndicador, $idGestion, $tipo);
        });
    }

    /**
     * @noinspection PhpUnused
     */
    public function actionAsignar(): array
    {
        return $this->withTryCatch(function () {
            $form = $this->obtenerForm();
            return $this->service->asignar($form);
        });
    }

    /**
     * @noinspection PhpUnused
     */
    public function actionEliminar(): array
    {
        return $this->withTryCatch(function () {
            $form = $this->obtenerForm();
            return $this->service->eliminar($form);
        });
    }

    /**
     * @throws ValidationException
     */
    private function obtenerIdIndicador(): string
    {
        $id = Yii::$app->request->post('idIndicador');
        if (!$id) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'Id de indicador no enviado.',
                404
            );
        }
        return $id;
    }

    /**
     * @throws ValidationException
     */
    private function obtenerForm(): AsignacionIndicadorDaForm
    {
        $form = new AsignacionIndicadorDaForm();
        $form->idGestion = $this->obtenerIdGestionContexto();
        if (!$form->load(Yii::$app->request->post(), '') || !$form->validate()) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                $form->getErrors(),
                400
            );
        }
        return $form;
    }

    /**
     * @throws ValidationException
     */
    private function resolverTipoDesdeRequest(bool $permitirPost): string
    {
        $tipo = Yii::$app->request->get('tipo');
        if ($permitirPost && !$tipo) {
            $tipo = Yii::$app->request->post('tipo');
        }
        $tipo = $tipo ?: AsignacionIndicadorDaForm::TIPO_ESTRATEGICO;

        if (!in_array($tipo, [AsignacionIndicadorDaForm::TIPO_ESTRATEGICO, AsignacionIndicadorDaForm::TIPO_PRESUPUESTARIO], true)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'Tipo de indicador inválido. Use estrategico o presupuestario.',
                400
            );
        }

        return $tipo;
    }

    /**
     * @throws ValidationException
     */
    private function obtenerIdGestionContexto(): string
    {
        $contexto = Yii::$app->userContext->contexto();
        $idGestion = $contexto?->IdGestion;

        if (!$idGestion) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'No existe una gestión seleccionada en el contexto activo.',
                400
            );
        }

        return (string)$idGestion;
    }
}