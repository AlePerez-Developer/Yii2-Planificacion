<?php

namespace app\modules\Planificacion\services;

use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use app\modules\Planificacion\dao\IndicadorPresupuestarioDao;
use app\modules\Planificacion\formModels\IndicadorPresupuestarioForm;
use app\modules\Planificacion\models\Indicador;
use app\modules\Planificacion\models\IndicadorPresupuestario;
use common\models\Estado;
use Throwable;
use Yii;

class IndicadorPresupuestarioService
{
    public function __construct(
        private CatCategoriaIndicadorService $categoriaService,
        private CatTipoResultadoService $tipoResultadoService,
        private CatUnidadIndicadorService $unidadService
    ) {
    }

    public function listarTodo(string $idGestion): array
    {
        $data = IndicadorPresupuestario::listAll($idGestion)
            ->orderBy(['IP.Codigo' => SORT_ASC])
            ->asArray()
            ->all();

        return ResponseHelper::success($data, 'Listado de indicadores presupuestarios obtenido.');
    }

    public function guardar(IndicadorPresupuestarioForm $form, string $idGestion): array
    {
        $this->validarEntidades($form);
        $transaction = Yii::$app->db->beginTransaction();

        try {
            $indicador = new Indicador([
                'Meta' => $form->meta,
                'Descripcion' => mb_strtoupper(trim($form->descripcion), 'UTF-8'),
                'LineaBase' => $form->lineaBase,
                'IdTipoResultado' => $form->idTipoResultado,
                'IdCategoriaIndicador' => $form->idCategoriaIndicador,
                'IdUnidadIndicador' => $form->idUnidadIndicador,
                'CodigoEstado' => Estado::ESTADO_VIGENTE,
                'IdUsuario' => Yii::$app->user->identity->IdUsuario ?? null,
            ]);
            $this->guardarIndicador($indicador);

            $indicadorPresupuestario = new IndicadorPresupuestario([
                'IdIndicador' => $indicador->IdIndicador,
                'IdObjInstitucional' => $form->idObjInstitucional,
                'IdGestion' => $idGestion,
                'Codigo' => $form->codigo,
                'CodigoEstado' => Estado::ESTADO_VIGENTE,
            ]);
            $this->guardarIndicadorPresupuestario($indicadorPresupuestario);

            $transaction->commit();
            return ResponseHelper::success(null, Yii::$app->params['PROCESO_CORRECTO']);
        } catch (Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function actualizar(
        string $id,
        IndicadorPresupuestarioForm $form,
        string $idGestion
    ): array {
        $this->validarEntidades($form);
        $transaction = Yii::$app->db->beginTransaction();

        try {
            $indicadorPresupuestario = $this->obtenerModeloValidado($id, $idGestion);
            $indicador = $this->obtenerIndicadorValidado($id);

            $indicador->setAttributes([
                'Meta' => $form->meta,
                'Descripcion' => mb_strtoupper(trim($form->descripcion), 'UTF-8'),
                'LineaBase' => $form->lineaBase,
                'IdTipoResultado' => $form->idTipoResultado,
                'IdCategoriaIndicador' => $form->idCategoriaIndicador,
                'IdUnidadIndicador' => $form->idUnidadIndicador,
                'IdUsuario' => Yii::$app->user->identity->IdUsuario ?? null,
            ]);
            $this->guardarIndicador($indicador);

            $indicadorPresupuestario->IdObjInstitucional = $form->idObjInstitucional;
            $indicadorPresupuestario->Codigo = $form->codigo;
            $this->guardarIndicadorPresupuestario($indicadorPresupuestario);

            $transaction->commit();
            return ResponseHelper::success(null, Yii::$app->params['PROCESO_CORRECTO']);
        } catch (Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function cambiarEstado(string $id, string $idGestion): array
    {
        $transaction = Yii::$app->db->beginTransaction();

        try {
            $indicadorPresupuestario = $this->obtenerModeloValidado($id, $idGestion);
            $indicador = $this->obtenerIndicadorValidado($id);

            $indicadorPresupuestario->cambiarEstado();
            $indicador->CodigoEstado = $indicadorPresupuestario->CodigoEstado;
            $this->guardarIndicador($indicador);
            $this->guardarIndicadorPresupuestario($indicadorPresupuestario);

            $transaction->commit();
            return ResponseHelper::success(
                $indicadorPresupuestario->CodigoEstado,
                Yii::$app->params['PROCESO_CORRECTO']
            );
        } catch (Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function eliminar(string $id, string $idGestion): array
    {
        $indicadorPresupuestario = $this->obtenerModeloValidado($id, $idGestion);

        if (IndicadorPresupuestarioDao::enUso($indicadorPresupuestario)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EN_USO'],
                'El indicador presupuestario tiene programación relacionada.',
                409
            );
        }

        $transaction = Yii::$app->db->beginTransaction();

        try {
            $indicador = $this->obtenerIndicadorValidado($id);
            $indicadorPresupuestario->eliminar();
            $indicador->eliminar();
            $this->guardarIndicador($indicador);
            $this->guardarIndicadorPresupuestario($indicadorPresupuestario);

            $transaction->commit();
            return ResponseHelper::success(null, Yii::$app->params['PROCESO_CORRECTO']);
        } catch (Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    public function obtenerModelo(string $id, string $idGestion): array
    {
        $data = IndicadorPresupuestario::listOneArray($id, $idGestion);

        if ($data === null) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontró el indicador presupuestario solicitado.',
                404
            );
        }

        return ResponseHelper::success($data);
    }

    public function verificarCodigo(
        string $id,
        string $idGestion,
        int $codigo
    ): bool {
        return IndicadorPresupuestarioDao::verificarCodigo($id, $idGestion, $codigo);
    }

    private function validarEntidades(IndicadorPresupuestarioForm $form): void
    {
        $validaciones = [
            'Tipo de resultado' => $this->tipoResultadoService->validarId($form->idTipoResultado),
            'Categoría de indicador' => $this->categoriaService->validarId($form->idCategoriaIndicador),
            'Unidad de indicador' => $this->unidadService->validarId($form->idUnidadIndicador),
        ];

        foreach ($validaciones as $nombre => $valido) {
            if (!$valido) {
                throw new ValidationException(
                    Yii::$app->params['ERROR_ENVIO_DATOS'],
                    "$nombre inválido.",
                    400
                );
            }
        }
    }

    private function obtenerModeloValidado(string $id, string $idGestion): IndicadorPresupuestario
    {
        $modelo = IndicadorPresupuestario::listOne($id, $idGestion);

        if ($modelo === null) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontró el indicador presupuestario solicitado.',
                404
            );
        }

        return $modelo;
    }

    private function obtenerIndicadorValidado(string $id): Indicador
    {
        $modelo = Indicador::findOne($id);

        if ($modelo === null) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontró la información base del indicador.',
                404
            );
        }

        return $modelo;
    }

    private function guardarIndicador(Indicador $modelo): void
    {
        if (!$modelo->validate() || !$modelo->save(false)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_VALIDACION_MODELO'],
                $modelo->getErrors(),
                422
            );
        }
    }

    private function guardarIndicadorPresupuestario(IndicadorPresupuestario $modelo): void
    {
        if (!$modelo->validate() || !$modelo->save(false)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_VALIDACION_MODELO'],
                $modelo->getErrors(),
                422
            );
        }
    }
}
