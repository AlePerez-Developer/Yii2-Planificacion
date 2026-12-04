<?php

namespace app\modules\Planificacion\services;

use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use app\modules\Planificacion\formModels\AsignacionIndicadorProgramaProyectoActividadForm;
use app\modules\Planificacion\models\AsignacionIndicadorProgramaProyectoActividad;
use app\modules\Planificacion\models\IndicadorEstrategico;
use app\modules\Planificacion\models\IndicadorPresupuestario;
use common\models\Estado;
use Throwable;
use Yii;
use yii\db\Exception;
use yii\db\StaleObjectException;

class AsignacionIndicadorProgramaProyectoActividadService
{
    private ProyectoService $serviceProyecto;
    private ActividadService $serviceActividad;
    private ProgramaService $servicePrograma;

    public function __construct(
        ProyectoService $serviceProyecto,
        ActividadService $serviceActividad,
        ProgramaService $servicePrograma
    ) {
        $this->serviceProyecto = $serviceProyecto;
        $this->serviceActividad = $serviceActividad;
        $this->servicePrograma = $servicePrograma;
    }

    public function listarTodo(string $idGestion, string $tipo): array
    {
        $data = AsignacionIndicadorProgramaProyectoActividad::listAll($idGestion, $tipo)
            ->asArray()
            ->all();

        return ResponseHelper::success($data, 'Listado de asignaciones obtenido.');
    }

    public function listarIndicadoresS2(string $idGestion, string $tipo): array
    {
        if ($tipo === AsignacionIndicadorProgramaProyectoActividadForm::TIPO_PRESUPUESTARIO) {
            $data = IndicadorPresupuestario::listAllSimpleForGestion($idGestion)
                ->andWhere(['IP.CodigoEstado' => Estado::ESTADO_VIGENTE])
                ->orderBy(['IP.Codigo' => SORT_ASC])
                ->asArray()
                ->all();

            return ResponseHelper::success($data, 'Listado de indicadores presupuestarios obtenido.');
        }

        $data = IndicadorEstrategico::listAllSimple()
            ->andWhere(['IE.CodigoEstado' => Estado::ESTADO_VIGENTE])
            ->orderBy(['IE.Codigo' => SORT_ASC])
            ->asArray()
            ->all();

        return ResponseHelper::success($data, 'Listado de indicadores estratégicos obtenido.');
    }

    public function listarUno(string $id): ?AsignacionIndicadorProgramaProyectoActividad
    {
        return AsignacionIndicadorProgramaProyectoActividad::listOne($id);
    }

    /**
     * @throws Exception
     * @throws ValidationException
     */
    public function guardar(AsignacionIndicadorProgramaProyectoActividadForm $form): array
    {
        $this->validarIndicador($form->idIndicador, $form->idGestion, $form->tipo);
        $this->validarProgramaProyectoActividad($form);
        $this->validarDuplicado($form);

        $modelo = new AsignacionIndicadorProgramaProyectoActividad([
            'IdIndicador' => $form->idIndicador,
            'IdGestion' => $form->idGestion,
            'IdPrograma' => $form->idPrograma,
            'IdProyecto' => $form->idProyecto,
            'IdActividad' => $form->idActividad,
            'CodigoEstado' => Estado::ESTADO_VIGENTE,
            'IdUsuario' => Yii::$app->user->identity->IdUsuario ?? null,
        ]);

        return $this->validarProcesarModelo($modelo);
    }

    /**
     * @throws Exception
     * @throws StaleObjectException
     * @throws Throwable
     * @throws ValidationException
     */
    public function actualizar(string $id, AsignacionIndicadorProgramaProyectoActividadForm $form): array
    {
        $modelo = $this->obtenerModeloValidado($id);

        $this->validarIndicador($form->idIndicador, $form->idGestion, $form->tipo);
        $this->validarProgramaProyectoActividad($form);
        $this->validarDuplicado($form, $id);

        $modelo->IdIndicador = $form->idIndicador;
        $modelo->IdGestion = $form->idGestion;
        $modelo->IdPrograma = $form->idPrograma;
        $modelo->IdProyecto = $form->idProyecto;
        $modelo->IdActividad = $form->idActividad;

        return $this->validarProcesarModelo($modelo);
    }

    /**
     * @throws Exception
     * @throws ValidationException
     */
    public function cambiarEstado(string $id, ?string $codigoEstado = null): array
    {
        $modelo = $this->obtenerModeloValidado($id);
        $modelo->cambiarEstado($codigoEstado);

        if (!$modelo->validate()) {
            throw new ValidationException(
                Yii::$app->params['ERROR_VALIDACION_MODELO'],
                $modelo->getErrors(),
                500
            );
        }

        if (!$modelo->save(false)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_EJECUCION_SQL'],
                $modelo->getErrors(),
                500
            );
        }

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => $modelo->CodigoEstado,
        ];
    }

    /**
     * @throws Exception
     * @throws ValidationException
     */
    public function eliminar(string $id): array
    {
        $modelo = $this->obtenerModeloValidado($id);
        $modelo->eliminar();
        return $this->validarProcesarModelo($modelo);
    }

    /**
     * @throws ValidationException
     */
    public function obtenerModelo(string $id): array
    {
        $modelo = $this->listarUno($id);
        if (!$modelo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'Registro no encontrado',
                404
            );
        }

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => [
                'IdAsignacion' => $modelo->IdAsignacion,
                'IdIndicador' => $modelo->IdIndicador,
                'IdGestion' => $modelo->IdGestion,
                'IdPrograma' => $modelo->IdPrograma,
                'IdProyecto' => $modelo->IdProyecto,
                'IdActividad' => $modelo->IdActividad,
            ],
        ];
    }

    /**
     * @throws ValidationException
     */
    private function validarProgramaProyectoActividad(AsignacionIndicadorProgramaProyectoActividadForm $form): void
    {
        if (!$this->servicePrograma->validarId($form->idPrograma)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'Programa inválido o no vigente.',
                400
            );
        }

        if (!$this->serviceProyecto->validarId($form->idProyecto)
            || !$this->serviceActividad->validarId($form->idActividad)
        ) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'Proyecto o actividad inválidos.',
                400
            );
        }

        $idProgramaProyecto = $this->serviceProyecto->getIdPrograma($form->idProyecto);
        $idProgramaActividad = $this->serviceActividad->getIdPrograma($form->idActividad);

        if ($idProgramaProyecto === ''
            || $idProgramaActividad === ''
            || $idProgramaProyecto !== $idProgramaActividad
            || $idProgramaProyecto !== $form->idPrograma
        ) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'El proyecto y la actividad deben pertenecer al programa seleccionado.',
                400
            );
        }
    }

    /**
     * @throws ValidationException
     */
    private function validarIndicador(string $idIndicador, string $idGestion, string $tipo): void
    {
        if ($tipo === AsignacionIndicadorProgramaProyectoActividadForm::TIPO_PRESUPUESTARIO) {
            $modelo = IndicadorPresupuestario::listOne($idIndicador, $idGestion);
            if (!$modelo) {
                throw new ValidationException(
                    Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                    'Indicador presupuestario no encontrado para la gestión activa.',
                    404
                );
            }
            return;
        }

        $modelo = IndicadorEstrategico::listOne($idIndicador);
        if (!$modelo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'Indicador estratégico no encontrado.',
                404
            );
        }
    }

    /**
     * @throws ValidationException
     */
    private function validarDuplicado(
        AsignacionIndicadorProgramaProyectoActividadForm $form,
        ?string $idExcluir = null
    ): void {
        $query = AsignacionIndicadorProgramaProyectoActividad::find()
            ->where([
                'IdIndicador' => $form->idIndicador,
                'IdGestion' => $form->idGestion,
                'IdPrograma' => $form->idPrograma,
                'IdProyecto' => $form->idProyecto,
                'IdActividad' => $form->idActividad,
            ])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO]);

        if ($idExcluir) {
            $query->andWhere(['<>', 'IdAsignacion', $idExcluir]);
        }

        if ($query->exists()) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EXISTE'],
                'Ya existe una asignación vigente para ese indicador, programa, proyecto y actividad.',
                400
            );
        }
    }

    /**
     * @throws ValidationException
     */
    private function obtenerModeloValidado(string $id): AsignacionIndicadorProgramaProyectoActividad
    {
        $modelo = $this->listarUno($id);
        if (!$modelo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontro el registro buscado',
                404
            );
        }
        return $modelo;
    }

    /**
     * @throws Exception
     * @throws ValidationException
     */
    private function validarProcesarModelo(AsignacionIndicadorProgramaProyectoActividad $modelo): array
    {
        if (!$modelo->validate()) {
            throw new ValidationException(
                Yii::$app->params['ERROR_VALIDACION_MODELO'],
                $modelo->getErrors(),
                500
            );
        }

        if (!$modelo->save(false)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_EJECUCION_SQL'],
                $modelo->getErrors(),
                500
            );
        }

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => '',
        ];
    }
}