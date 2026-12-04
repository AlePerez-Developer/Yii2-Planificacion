<?php

namespace app\modules\Planificacion\controllers;

use app\controllers\BaseController;
use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\formModels\AsignacionIndicadorProgramaProyectoActividadForm;
use app\modules\Planificacion\services\AsignacionIndicadorProgramaProyectoActividadService;
use Mpdf\Mpdf;
use Mpdf\MpdfException;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\BadRequestHttpException;

/**
 * Asignación indicador ↔ programa / proyecto / actividad (estratégico o presupuestario).
 *
 * @noinspection PhpUnused
 */
class IndicadorProgramaProyectoActividadController extends BaseController
{
    protected array $accionesSinValidacion = ['index', 'reporte'];

    private AsignacionIndicadorProgramaProyectoActividadService $service;

    public function __construct(
        $id,
        $module,
        AsignacionIndicadorProgramaProyectoActividadService $service,
        $config = []
    ) {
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
                    'listar-todo' => ['get', 'post'],
                    'listar-indicadores-s2' => ['post'],
                    'guardar' => ['post'],
                    'actualizar' => ['post'],
                    'cambiar-estado' => ['post'],
                    'eliminar' => ['post'],
                    'buscar' => ['post'],
                    'reporte' => ['get'],
                ],
            ],
        ];
    }

    /**
     * @throws BadRequestHttpException
     */
    public function beforeAction($action): bool
    {
        if (in_array($action->id, ['listar-todo', 'listar-indicadores-s2'], true)) {
            $this->enableCsrfValidation = false;
        }
        return parent::beforeAction($action);
    }

    public function actionIndex(): string
    {
        return $this->render('index', [
            'tipo' => $this->resolverTipoDesdeRequest(false),
            'idGestion' => $this->obtenerIdGestionContexto(),
        ]);
    }

    /**
     * @throws MpdfException
     * @noinspection PhpUnused
     */
    public function actionReporte(): void
    {
        $tipo = $this->resolverTipoDesdeRequest(true);
        $idGestion = $this->obtenerIdGestionContexto();
        $listado = $this->service->listarTodo($idGestion, $tipo);
        $registros = $listado['data'] ?? [];

        $usuario = Yii::$app->user->identity;
        $persona = $usuario->persona ?? null;
        $nombreUsuario = trim(implode(' ', array_filter([
            $persona->Nombres ?? '',
            $persona->Paterno ?? '',
            $persona->Materno ?? '',
        ])));
        if ($nombreUsuario === '') {
            $nombreUsuario = (string)($usuario->CodigoUsuario ?? '');
        }

        $mpdf = new Mpdf([
            'format' => 'Letter',
            'margin_top' => 32,
            'margin_bottom' => 18,
            'margin_left' => 12,
            'margin_right' => 12,
        ]);
        $mpdf->SetMargins(12, 12, 32);
        $mpdf->SetHTMLHeader('<div class="reporte-header"></div>');
        $mpdf->SetHTMLFooter(
            '<table class="reporte-footer" width="100%">'
            . '<tr>'
            . '<td width="40%">Usuario: ' . htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8')
            . ' (' . htmlspecialchars((string)($usuario->CodigoUsuario ?? ''), ENT_QUOTES, 'UTF-8') . ')</td>'
            . '<td width="20%" align="center">Página {PAGENO} de {nbpg}</td>'
            . '<td width="40%" align="right">Fecha y hora de impresión: '
            . htmlspecialchars(date('d/m/Y H:i:s'), ENT_QUOTES, 'UTF-8') . '</td>'
            . '</tr></table>'
        );
        $mpdf->WriteHTML($this->renderPartial('reporte', [
            'registros' => $registros,
            'tipo' => $tipo,
        ]));
        $mpdf->Output('Asignacion-Indicador-Programa-Proyecto-Actividad.pdf', 'I');
    }

    /**
     * @noinspection PhpUnused
     */
    public function actionListarTodo(): array
    {
        return $this->withTryCatch(function () {
            $tipo = $this->resolverTipoDesdeRequest(true);
            $idGestion = $this->obtenerIdGestionContexto();
            return $this->service->listarTodo($idGestion, $tipo);
        });
    }

    /**
     * @noinspection PhpUnused
     */
    public function actionListarIndicadoresS2(): array
    {
        return $this->withTryCatch(function () {
            $tipo = $this->resolverTipoDesdeRequest(true);
            $idGestion = $this->obtenerIdGestionContexto();
            return $this->service->listarIndicadoresS2($idGestion, $tipo);
        });
    }

    /**
     * @noinspection PhpUnused
     */
    public function actionGuardar(): array
    {
        return $this->withTryCatch(function () {
            $form = $this->obtenerForm();
            return $this->service->guardar($form);
        });
    }

    /**
     * @noinspection PhpUnused
     */
    public function actionActualizar(): array
    {
        return $this->withTryCatch(function () {
            $id = $this->obtenerId();
            $form = $this->obtenerForm();
            return $this->service->actualizar($id, $form);
        });
    }

    /**
     * @noinspection PhpUnused
     */
    public function actionCambiarEstado(): array
    {
        return $this->withTryCatch(function () {
            $id = $this->obtenerId();
            $codigoEstado = Yii::$app->request->post('codigoEstado');
            return $this->service->cambiarEstado($id, $codigoEstado ?: null);
        });
    }

    /**
     * @noinspection PhpUnused
     */
    public function actionEliminar(): array
    {
        return $this->withTryCatch(function () {
            $id = $this->obtenerId();
            return $this->service->eliminar($id);
        });
    }

    /**
     * @noinspection PhpUnused
     */
    public function actionBuscar(): array
    {
        return $this->withTryCatch(function () {
            $id = $this->obtenerId();
            return $this->service->obtenerModelo($id);
        });
    }

    /**
     * @throws ValidationException
     */
    private function obtenerId(): string
    {
        $id = Yii::$app->request->post('idAsignacion');
        if (!$id) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'Id de asignación no enviado.',
                404
            );
        }
        return $id;
    }

    /**
     * @throws ValidationException
     */
    private function obtenerForm(): AsignacionIndicadorProgramaProyectoActividadForm
    {
        $form = new AsignacionIndicadorProgramaProyectoActividadForm();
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
        $tipo = $tipo ?: AsignacionIndicadorProgramaProyectoActividadForm::TIPO_ESTRATEGICO;

        if (!in_array($tipo, [
            AsignacionIndicadorProgramaProyectoActividadForm::TIPO_ESTRATEGICO,
            AsignacionIndicadorProgramaProyectoActividadForm::TIPO_PRESUPUESTARIO,
        ], true)) {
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