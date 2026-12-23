<?php

namespace app\modules\Planificacion\controllers;

use app\controllers\BaseController;
use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\traits\ControlaEdicionPoa;
use app\modules\Planificacion\formModels\OperacionForm;
use app\modules\Planificacion\formModels\OperacionTrimestreForm;
use app\modules\Planificacion\models\UnidadEjecutora;
use app\modules\Planificacion\services\OperacionService;
use common\models\Estado;
use Mpdf\Mpdf;
use Mpdf\MpdfException;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\BadRequestHttpException;

class OperacionController extends BaseController
{
    use ControlaEdicionPoa {
        beforeAction as beforeActionEdicionPoa;
    }

    protected array $accionesSinValidacion = ['index', 'reporte'];

    public function __construct(
        $id,
        $module,
        private OperacionService $service,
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
                    'listar-todo' => ['POST'],
                    'listar-objetivos-s2' => ['POST'],
                    'listar-indicadores-s2' => ['POST'],
                    'listar-llaves-s2' => ['POST'],
                    'guardar' => ['POST'],
                    'actualizar' => ['POST'],
                    'actualizar-trimestre' => ['POST'],
                    'buscar' => ['POST'],
                    'cambiar-estado' => ['POST'],
                    'eliminar' => ['POST'],
                    'verificar-codigo' => ['POST'],
                    'reporte' => ['GET'],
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

        return $this->beforeActionEdicionPoa($action);
    }

    public function actionIndex(): string
    {
        $contexto = $this->contextoOpcional();

        return $this->render('index', [
            'contextoListo' => $contexto !== null,
            'alcanceOrganizacional' => $contexto !== null && $contexto['organizacional'],
        ]);
    }

    /**
     * @throws MpdfException
     */
    public function actionReporte(): void
    {
        $contexto = $this->exigirContexto();
        $listado = $this->service->listarTodo(
            $contexto['unidad'],
            $contexto['idGestion'],
            $contexto['idEstadoPoa']
        );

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
            'orientation' => 'L',
            'margin_top' => 32,
            'margin_bottom' => 18,
            'margin_left' => 12,
            'margin_right' => 12,
        ]);
        $mpdf->SetHTMLHeader('<div class="reporte-header"></div>');
        $mpdf->SetHTMLFooter(
            '<table class="reporte-footer" width="100%"><tr>'
            . '<td width="40%">Usuario: ' . htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8')
            . ' (' . htmlspecialchars((string)($usuario->CodigoUsuario ?? ''), ENT_QUOTES, 'UTF-8') . ')</td>'
            . '<td width="20%" align="center">Página {PAGENO} de {nbpg}</td>'
            . '<td width="40%" align="right">Fecha y hora de impresión: '
            . htmlspecialchars(date('d/m/Y H:i:s'), ENT_QUOTES, 'UTF-8') . '</td>'
            . '</tr></table>'
        );
        $mpdf->WriteHTML($this->renderPartial('reporte', [
            'registros' => $listado['data'] ?? [],
        ]));
        $mpdf->Output('Operaciones.pdf', 'I');
    }

    public function actionListarTodo(): array
    {
        return $this->withTryCatch(function () {
            $contexto = $this->exigirContexto();
            return $this->service->listarTodo(
                $contexto['unidad'],
                $contexto['idGestion'],
                $contexto['idEstadoPoa']
            );
        });
    }

    public function actionListarObjetivosS2(): array
    {
        return $this->withTryCatch(function () {
            $this->exigirContexto();
            return $this->service->listarObjetivos();
        });
    }

    public function actionListarLlavesS2(): array
    {
        return $this->withTryCatch(function () {
            $contexto = $this->exigirContexto();
            return $this->service->listarLlaves($contexto['unidad'], $contexto['idGestion']);
        });
    }

    public function actionListarIndicadoresS2(): array
    {
        return $this->withTryCatch(function () {
            $contexto = $this->exigirContexto();
            return $this->service->listarIndicadoresProgramados(
                (string)Yii::$app->request->post('idLlavePresupuestaria', ''),
                $contexto['idGestion'],
                $contexto['unidad']
            );
        });
    }

    public function actionGuardar(): array
    {
        return $this->withTryCatch(function () {
            $contexto = $this->exigirContexto();
            return $this->service->guardar(
                $this->cargarFormulario(),
                $contexto['unidad'],
                $contexto['idGestion'],
                $contexto['idEstadoPoa']
            );
        });
    }

    public function actionActualizar(): array
    {
        return $this->withTryCatch(function () {
            $contexto = $this->exigirContexto();
            return $this->service->actualizar(
                $this->obtenerId(),
                $this->cargarFormulario(),
                $contexto['unidad'],
                $contexto['idGestion'],
                $contexto['idEstadoPoa']
            );
        });
    }

    public function actionActualizarTrimestre(): array
    {
        return $this->withTryCatch(function () {
            $contexto = $this->exigirContexto();
            $form = new OperacionTrimestreForm();
            if (!$form->load(Yii::$app->request->post(), '') || !$form->validate()) {
                throw new ValidationException(
                    Yii::$app->params['ERROR_ENVIO_DATOS'],
                    $form->getErrors(),
                    400
                );
            }

            return $this->service->actualizarTrimestre(
                $this->obtenerId(),
                $form,
                $contexto['unidad'],
                $contexto['idGestion'],
                $contexto['idEstadoPoa']
            );
        });
    }

    public function actionBuscar(): array
    {
        return $this->withTryCatch(function () {
            $contexto = $this->exigirContexto();
            return $this->service->obtenerModelo(
                $this->obtenerId(),
                $contexto['unidad'],
                $contexto['idGestion'],
                $contexto['idEstadoPoa']
            );
        });
    }

    public function actionCambiarEstado(): array
    {
        return $this->withTryCatch(function () {
            $contexto = $this->exigirContexto();
            $codigo = Yii::$app->request->post('codigoEstado');
            return $this->service->cambiarEstado(
                $this->obtenerId(),
                is_string($codigo) ? $codigo : null,
                $contexto['unidad'],
                $contexto['idGestion'],
                $contexto['idEstadoPoa']
            );
        });
    }

    public function actionEliminar(): array
    {
        return $this->withTryCatch(function () {
            $contexto = $this->exigirContexto();
            return $this->service->eliminar(
                $this->obtenerId(),
                $contexto['unidad'],
                $contexto['idGestion'],
                $contexto['idEstadoPoa']
            );
        });
    }

    public function actionVerificarCodigo(): bool
    {
        $contexto = $this->exigirContexto();

        return $this->service->verificarCodigo(
            (string)Yii::$app->request->post('idOperacion', '00000000-0000-0000-0000-000000000000'),
            (string)Yii::$app->request->post('idObjEspecifico', ''),
            (string)Yii::$app->request->post('idLlavePresupuestaria', ''),
            (string)Yii::$app->request->post('codigo', ''),
            $contexto['idGestion'],
            $contexto['idEstadoPoa']
        );
    }

    private function cargarFormulario(): OperacionForm
    {
        $form = new OperacionForm();
        if (!$form->load(Yii::$app->request->post(), '') || !$form->validate()) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                $form->getErrors(),
                400
            );
        }

        return $form;
    }

    private function obtenerId(): string
    {
        $id = (string)Yii::$app->request->post('idOperacion', '');
        if ($id === '') {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'No se recibió la operación.',
                400
            );
        }

        return $id;
    }

    /**
     * @return array{unidad: UnidadEjecutora, idGestion: string, idEstadoPoa: string, organizacional: bool}|null
     */
    private function contextoOpcional(): ?array
    {
        $contexto = Yii::$app->userContext->contexto();
        $idUe = (string)($contexto?->IdUe ?? '');
        $idGestion = (string)($contexto?->IdGestion ?? '');
        $idEstadoPoa = (string)($contexto?->IdEstadoPoa ?? '');
        if ($idUe === '' || $idGestion === '' || $idEstadoPoa === '') {
            return null;
        }

        $unidad = UnidadEjecutora::listOne($idUe);
        if ($unidad === null || $unidad->CodigoEstado === Estado::ESTADO_ELIMINADO) {
            return null;
        }

        return [
            'unidad' => $unidad,
            'idGestion' => $idGestion,
            'idEstadoPoa' => $idEstadoPoa,
            'organizacional' => (int)$unidad->Organizacional === 1 || $unidad->Organizacional === true,
        ];
    }

    /**
     * @return array{unidad: UnidadEjecutora, idGestion: string, idEstadoPoa: string, organizacional: bool}
     */
    private function exigirContexto(): array
    {
        $contexto = $this->contextoOpcional();
        if ($contexto === null) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'Debe seleccionar gestión, unidad ejecutora y estado POA.',
                400
            );
        }

        return $contexto;
    }
}
