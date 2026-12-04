<?php
namespace app\modules\Planificacion\services;

use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use app\modules\Planificacion\formModels\PeiForm;
use app\modules\Planificacion\dao\PeiDao;
use app\modules\Planificacion\models\PlanEstrategicoInstitucional;
use yii\db\StaleObjectException;
use common\models\Estado;
use yii\db\Exception;
use Throwable;
use Yii;


class PeiService
{
    /**
     * lista un array de Peis no eliminados
     *
     * @return array of peis
     */
    public  function listarTodo(): array
    {
        $data = PlanEstrategicoInstitucional::listAll()
            ->asArray()
            ->all();
        return ResponseHelper::success($data,'Listado de PEIs obtenido.');
    }

    /**
     * Obtiene un pei en base a un codigo.
     *
     * @param string $id
     * @return PlanEstrategicoInstitucional|null
     */
    public  function listarUno(string $id): ?PlanEstrategicoInstitucional
    {
        return PlanEstrategicoInstitucional::listOne($id);
    }

    /**
     * Guarda un nuevo PEI.
     *
     * @param PeiForm $form
     * @return array ['message' => string, 'data' => string]
     * @throws Exception|ValidationException
     * @throws Throwable
     */
    public function guardar(PeiForm $form): array
    {
        $modelo = new PlanEstrategicoInstitucional([
            'Descripcion'  => trim($form->descripcion),
            'FechaAprobacion' => date("d/m/Y", strtotime($form->fechaAprobacion)),
            'GestionInicio'   => $form->gestionInicio,
            'GestionFin'      => $form->gestionFin,
            'CodigoEstado'    => Estado::ESTADO_CADUCO,
            'IdUsuario'       => Yii::$app->user->identity->IdUsuario ?? null,
        ]);

        $transaction = PlanEstrategicoInstitucional::getDb()->beginTransaction();

        $resultado = $this->validarProcesarModelo($modelo);
        try {
            PeiDao::generarGestionesPei($modelo);

            if ($resultado['message'] != 'ok') {
                $transaction->rollBack();
                return $resultado;
            }

            $transaction->commit();
            return $resultado;
        } catch (Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    /**
     * Actualiza la informacion de un registro en el modelo
     *
     * @param string $id
     * @param PeiForm $form
     * @return array
     * @throws Exception
     * @throws Throwable
     * @throws ValidationException
     * @throws StaleObjectException
     */
    public function actualizar(string $id, PeiForm $form): array
    {
        $modelo = $this->obtenerModeloValidado($id);
        $cambioRango = $modelo->GestionInicio !== $form->gestionInicio
            || $modelo->GestionFin !== $form->gestionFin;

        if ($cambioRango && PeiDao::existenProgramacionesFueraDeRango(
            $modelo->IdPei,
            $form->gestionInicio,
            $form->gestionFin
        )) {
            throw new ValidationException(
                Yii::$app->params['ERROR_GESTION_INICIO'],
                'No se puede cambiar el rango de gestiones: existen programaciones de indicadores estratégicos o POA en los años que se eliminarían.',
                400
            );
        }

        $modelo->Descripcion = trim($form->descripcion);
        $modelo->FechaAprobacion = date('d/m/Y', strtotime($form->fechaAprobacion));
        $modelo->GestionInicio = $form->gestionInicio;
        $modelo->GestionFin = $form->gestionFin;

        $transaction = PlanEstrategicoInstitucional::getDb()->beginTransaction();

        try {
            // Primero persiste el PEI; luego sincroniza gestiones del nuevo rango.
            $resultado = $this->validarProcesarModelo($modelo);

            if ($cambioRango) {
                PeiDao::sincronizarGestionesPei(
                    $modelo,
                    $form->gestionInicio,
                    $form->gestionFin
                );
            }

            if ($resultado['message'] != 'ok') {
                $transaction->rollBack();
                return $resultado;
            }

            $transaction->commit();
            return $resultado;
        } catch (Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    /**
     * Busca un PEI por su código y alterna su estado.
     * Solo puede existir un PEI vigente. Activar uno caduca el vigente anterior.
     * No se permite dejar el catálogo sin ningún PEI vigente.
     *
     * @param string $id
     * @return array ['message' => string, 'data' => string]
     * @throws Exception
     * @throws ValidationException
     * @throws Throwable
     */
    public function cambiarEstado(string $id): array
    {
        $modelo = $this->obtenerModeloValidado($id);
        $transaction = PlanEstrategicoInstitucional::getDb()->beginTransaction();

        try {
            if ($modelo->CodigoEstado === Estado::ESTADO_VIGENTE) {
                if (!PeiDao::existeVigente($modelo->IdPei)) {
                    throw new ValidationException(
                        Yii::$app->params['ERROR_VALIDACION_MODELO'],
                        'Debe existir al menos un PEI vigente.',
                        400
                    );
                }
                $modelo->CodigoEstado = Estado::ESTADO_CADUCO;
            } else {
                PeiDao::caducarVigentes($modelo->IdPei);
                $modelo->CodigoEstado = Estado::ESTADO_VIGENTE;
            }

            $resultado = $this->validarProcesarModelo($modelo);

            if ($modelo->CodigoEstado === Estado::ESTADO_VIGENTE) {
                Yii::$app->contexto->setPei($modelo);
            } elseif (Yii::$app->contexto->getPei() === (string)$modelo->IdPei) {
                Yii::$app->contexto->setPeiVigente();
            }

            $transaction->commit();

            return $resultado;
        } catch (Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    /**
     * Busca un PEI por su código y realiza un soft delete.
     *
     * @param string $id
     * @return array ['message' => string, 'data' => string]
     * @throws Exception
     * @throws ValidationException
     */
    public function eliminar(string $id): array
    {
        $modelo = $this->obtenerModeloValidado($id);

        if (PeiDao::enUso($modelo)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EN_USO'],
                'El PEI se encuentra asignado a un objetivo estrategico',
                500
            );
        }

        if ($modelo->CodigoEstado === Estado::ESTADO_VIGENTE && !PeiDao::existeVigente($modelo->IdPei)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_VALIDACION_MODELO'],
                'No se puede eliminar el único PEI vigente.',
                400
            );
        }

        $transaction = PlanEstrategicoInstitucional::getDb()->beginTransaction();
        try {
            $modelo->eliminar();
            PeiDao::eliminarGestionesPei($modelo);
            $resultado = $this->validarProcesarModelo($modelo);

            if (Yii::$app->contexto->getPei() === (string)$modelo->IdPei) {
                Yii::$app->contexto->setPeiVigente();
            }

            $transaction->commit();
            return $resultado;
        } catch (Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    /**
     * Obtiene el modelo según el codigo enviado.
     *
     * @param string $id
     * @return array
     * @throws ValidationException
     */
    public function obtenerModelo(string $id): array
    {
        $model = $this->listarUno($id);

        if (!$model) {
            throw new ValidationException(Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],'Registro no encontrado',404);
        }

        $fecha = $model->FechaAprobacion;
        $ts = strtotime(str_replace('/', '-', (string)$fecha));
        $fechaIso = $ts ? date('Y-m-d', $ts) : (string)$fecha;

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => [
                'IdPei' => $model->IdPei,
                'Descripcion' => $model->Descripcion,
                'FechaAprobacion' => $fechaIso,
                'GestionInicio' => $model->GestionInicio,
                'GestionFin' => $model->GestionFin,
            ],
        ];
    }


    /**
     * Obtiene el modelo según el codigo enviado y válida si existe.
     *
     * @param string $id
     * @return PlanEstrategicoInstitucional|null
     * @throws ValidationException
     */
    private function obtenerModeloValidado(string $id): ?PlanEstrategicoInstitucional
    {
        $model = $this->listarUno($id);
        if (!$model) {
            throw new ValidationException(Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],'No se encontro el registro buscado',404);
        }
        return $model;
    }

    /**
     *  Recibe un modelo lo valida y realiza el guardado del mismo.
     *
     * @param PlanEstrategicoInstitucional $model
     * @return array ['message' => string, 'data' => string]
     * @throws Exception
     * @throws ValidationException
     */
    public function validarProcesarModelo(PlanEstrategicoInstitucional $model): array
    {
        if (!$model->validate()) {
            throw new ValidationException(Yii::$app->params['ERROR_VALIDACION_MODELO'],$model->getErrors(),500);
        }

        if (!$model->save(false)) {
            Yii::error("Error al guardar el cambio de estado del PlanEstrategicoInstitucional $model->IdPei", __METHOD__);
            throw new ValidationException(Yii::$app->params['ERROR_EJECUCION_SQL'],$model->getErrors(),500);
        }

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => '',
        ];
    }
}