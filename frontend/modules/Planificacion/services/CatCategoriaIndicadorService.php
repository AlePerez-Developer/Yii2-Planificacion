<?php

namespace app\modules\Planificacion\services;

use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use app\modules\Planificacion\dao\CatCategoriaIndicadorDao;
use app\modules\Planificacion\formModels\CatCategoriaIndicadorForm;
use app\modules\Planificacion\models\CatCategoriaIndicador;
use common\models\Estado;
use Throwable;
use Yii;
use yii\db\Exception;
use yii\db\StaleObjectException;

class CatCategoriaIndicadorService
{
    public function listarTodo(): array
    {
        $data = CatCategoriaIndicador::listAll()
            ->orderBy(['U.Descripcion' => SORT_ASC])
            ->asArray()
            ->all();

        return ResponseHelper::success($data, 'Listado de categorías de indicadores obtenido.');
    }

    public function listarTodoS2(string $search): array
    {
        $data = CatCategoriaIndicador::listAll($search)
            ->andWhere(['U.CodigoEstado' => Estado::ESTADO_VIGENTE])
            ->orderBy(['U.Descripcion' => SORT_ASC])
            ->asArray()
            ->all();

        return ResponseHelper::success($data, 'Listado de categorías de indicadores obtenido.');
    }

    public function listarUno(string $id): ?CatCategoriaIndicador
    {
        return CatCategoriaIndicador::listOne($id);
    }

    /**
     * @throws Exception
     * @throws ValidationException
     */
    public function guardar(CatCategoriaIndicadorForm $form): array
    {
        $modelo = new CatCategoriaIndicador([
            'Descripcion' => mb_strtoupper(trim($form->descripcion), 'UTF-8'),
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
    public function actualizar(string $id, CatCategoriaIndicadorForm $form): array
    {
        $modelo = $this->obtenerModeloValidado($id);
        $modelo->Descripcion = mb_strtoupper(trim($form->descripcion), 'UTF-8');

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
            throw new ValidationException(Yii::$app->params['ERROR_VALIDACION_MODELO'], $modelo->getErrors(), 500);
        }

        if (!$modelo->save(false)) {
            throw new ValidationException(Yii::$app->params['ERROR_EJECUCION_SQL'], $modelo->getErrors(), 500);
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

        if (CatCategoriaIndicadorDao::enUso($modelo)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EN_USO'],
                'La categoría de indicador se encuentra en uso.',
                409
            );
        }

        $modelo->eliminar();
        return $this->validarProcesarModelo($modelo);
    }

    /**
     * @throws ValidationException
     */
    public function obtenerModelo(string $id): array
    {
        $modelo = $this->obtenerModeloValidado($id);

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => $modelo->getAttributes(['IdCategoriaIndicador', 'Descripcion', 'CodigoEstado']),
        ];
    }

    public function validarId(string $id): bool
    {
        return CatCategoriaIndicadorDao::validarId($id);
    }

    /**
     * @throws ValidationException
     */
    private function obtenerModeloValidado(string $id): CatCategoriaIndicador
    {
        $modelo = $this->listarUno($id);
        if (!$modelo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontró el registro buscado.',
                404
            );
        }
        return $modelo;
    }

    /**
     * @throws Exception
     * @throws ValidationException
     */
    private function validarProcesarModelo(CatCategoriaIndicador $modelo): array
    {
        if (!$modelo->validate()) {
            throw new ValidationException(Yii::$app->params['ERROR_VALIDACION_MODELO'], $modelo->getErrors(), 422);
        }

        if (!$modelo->save(false)) {
            throw new ValidationException(Yii::$app->params['ERROR_EJECUCION_SQL'], $modelo->getErrors(), 500);
        }

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => '',
        ];
    }
}
