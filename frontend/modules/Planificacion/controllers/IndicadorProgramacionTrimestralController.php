<?php

namespace app\modules\Planificacion\controllers;

use app\controllers\BaseController;
use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\traits\ControlaEdicionPoa;
use app\modules\Planificacion\formModels\ProgramacionIndicadorTrimestralForm;
use app\modules\Planificacion\services\IndicadorProgramacionTrimestralService;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Response;

class IndicadorProgramacionTrimestralController extends BaseController
{
    use ControlaEdicionPoa;

    protected array $accionesSinValidacion = ['index'];

    public function __construct(
        $id,
        $module,
        private IndicadorProgramacionTrimestralService $service,
        $config = []
    ) {
        parent::__construct($id, $module, $config);
    }

    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [[
                    'allow' => true,
                    'roles' => ['@'],
                ]],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'listar-indicadores' => ['POST'],
                    'listar-llaves' => ['POST'],
                    'guardar-trimestre' => ['POST'],
                    'cambiar-estado-llave' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex(string $id = ''): string|Response
    {
        if (trim($id) === '') {
            return $this->redirect(['obj-especifico/index']);
        }

        return $this->render('index', [
            'objetivo' => $this->service->obtenerObjetivo($id),
        ]);
    }

    public function actionListarIndicadores(): array
    {
        return $this->withTryCatch(fn() => $this->service->listarIndicadores($this->obtenerIdObjEspecifico()));
    }

    public function actionListarLlaves(): array
    {
        return $this->withTryCatch(function () {
            $form = $this->cargarFormulario(['idIndicador', 'tipo']);
            return $this->service->listarLlaves(
                $form->idIndicador,
                $form->tipo,
                $form->idObjEspecifico
            );
        });
    }

    public function actionGuardarTrimestre(): array
    {
        return $this->withTryCatch(function () {
            $form = $this->cargarFormulario(['idIndicador', 'tipo']);
            if ($form->idProgramacionMetaLLlave === '' && $form->idLlavePresupuestaria === '') {
                throw new ValidationException(
                    Yii::$app->params['ERROR_ENVIO_DATOS'],
                    'Debe indicar la llave a programar.',
                    400
                );
            }
            return $this->service->guardarTrimestre($form);
        });
    }

    public function actionCambiarEstadoLlave(): array
    {
        return $this->withTryCatch(function () {
            $form = $this->cargarFormulario(['idIndicador', 'tipo', 'idLlavePresupuestaria']);
            return $this->service->cambiarEstadoLlave($form);
        });
    }

    private function obtenerIdObjEspecifico(): string
    {
        $id = (string)Yii::$app->request->post('idObjEspecifico', Yii::$app->request->get('id', ''));
        if ($id === '') {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'No se recibió el objetivo específico.',
                400
            );
        }
        return $id;
    }

    private function cargarFormulario(array $requeridos = []): ProgramacionIndicadorTrimestralForm
    {
        $form = new ProgramacionIndicadorTrimestralForm();
        $form->load(Yii::$app->request->post(), '');
        if (!$form->validate()) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                $form->getErrors(),
                400
            );
        }

        foreach ($requeridos as $campo) {
            if ($form->$campo === '' || $form->$campo === null) {
                throw new ValidationException(
                    Yii::$app->params['ERROR_ENVIO_DATOS'],
                    "El campo {$campo} es obligatorio.",
                    400
                );
            }
        }

        return $form;
    }

    protected function mapearAccionEdicionPoa(string $actionId): ?string
    {
        if ($actionId === 'guardar-trimestre' || $actionId === 'cambiar-estado-llave') {
            return 'editar';
        }

        return $this->accionesEdicionPoa[$actionId] ?? null;
    }
}
