<?php

namespace app\modules\GestionUsuarios\services;

use app\modules\GestionUsuarios\formModels\PermisoForm;
use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use common\models\Estado;
use common\models\seguridad\Permiso;
use common\models\seguridad\RolMenuPermiso;
use Yii;

class PermisoService
{
    public function listarTodo(): array
    {
        $data = Permiso::listAll()
            ->select(['IdPermiso', 'CodigoPermiso', 'Descripcion', 'CodigoEstado'])
            ->asArray()
            ->all();

        return ResponseHelper::success($data, 'Listado de permisos obtenido.');
    }

    public function guardar(PermisoForm $form): array
    {
        $codigo = mb_strtolower(trim($form->codigoPermiso), 'UTF-8');
        if (!$this->verificarCodigo('00000000-0000-0000-0000-000000000000', $codigo)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EXISTE'],
                'Ya existe un permiso con ese código.',
                409
            );
        }

        $modelo = new Permiso([
            'CodigoPermiso' => $codigo,
            'Descripcion' => trim($form->descripcion),
            'CodigoEstado' => Estado::ESTADO_VIGENTE,
            'IdUsuario' => Yii::$app->user->identity->IdUsuario ?? null,
        ]);

        return $this->validarProcesarModelo($modelo);
    }

    public function actualizar(string $id, PermisoForm $form): array
    {
        $modelo = $this->obtenerModeloValidado($id);
        $codigo = mb_strtolower(trim($form->codigoPermiso), 'UTF-8');

        if (!$this->verificarCodigo($id, $codigo)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EXISTE'],
                'Ya existe un permiso con ese código.',
                409
            );
        }

        $modelo->CodigoPermiso = $codigo;
        $modelo->Descripcion = trim($form->descripcion);

        return $this->validarProcesarModelo($modelo);
    }

    public function cambiarEstado(string $id, ?string $codigoEstado = null): array
    {
        $modelo = $this->obtenerModeloValidado($id);
        $modelo->cambiarEstado($codigoEstado);

        if (!$modelo->validate() || !$modelo->save(false)) {
            throw new ValidationException(Yii::$app->params['ERROR_EJECUCION_SQL'], $modelo->getErrors(), 500);
        }

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => $modelo->CodigoEstado,
        ];
    }

    public function eliminar(string $id): array
    {
        $modelo = $this->obtenerModeloValidado($id);

        $enUso = RolMenuPermiso::find()
            ->where(['IdPermiso' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->exists();

        if ($enUso) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EN_USO'],
                'El permiso se encuentra asignado a uno o más roles.',
                409
            );
        }

        $modelo->eliminar();
        return $this->validarProcesarModelo($modelo);
    }

    public function obtenerModelo(string $id): array
    {
        $modelo = $this->obtenerModeloValidado($id);

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => $modelo->getAttributes(['IdPermiso', 'CodigoPermiso', 'Descripcion', 'CodigoEstado']),
        ];
    }

    public function verificarCodigo(string $id, string $codigo): bool
    {
        return !Permiso::find()
            ->where(['CodigoPermiso' => mb_strtolower(trim($codigo), 'UTF-8')])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'IdPermiso', $id])
            ->exists();
    }

    private function obtenerModeloValidado(string $id): Permiso
    {
        $modelo = Permiso::listOne($id);
        if (!$modelo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontró el permiso solicitado.',
                404
            );
        }
        return $modelo;
    }

    private function validarProcesarModelo(Permiso $modelo): array
    {
        if (!$modelo->validate()) {
            throw new ValidationException(Yii::$app->params['ERROR_VALIDACION_MODELO'], $modelo->getErrors(), 400);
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
