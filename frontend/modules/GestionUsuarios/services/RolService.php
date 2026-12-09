<?php

namespace app\modules\GestionUsuarios\services;

use app\modules\GestionUsuarios\formModels\RolForm;
use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use common\models\Estado;
use common\models\seguridad\Rol;
use common\models\seguridad\RolMenuPermiso;
use common\models\seguridad\UsuarioRol;
use Yii;

class RolService
{
    public function listarTodo(): array
    {
        $data = Rol::listAll()
            ->select(['IdRol', 'Rol', 'CodigoEstado', 'FechaHoraRegistro'])
            ->asArray()
            ->all();

        return ResponseHelper::success($data, 'Listado de roles obtenido.');
    }

    public function listarS2(): array
    {
        $data = Rol::find()
            ->select(['IdRol', 'Rol'])
            ->where(['CodigoEstado' => Estado::ESTADO_VIGENTE])
            ->orderBy(['Rol' => SORT_ASC])
            ->asArray()
            ->all();

        return ResponseHelper::success($data, 'Listado de roles obtenido.');
    }

    public function guardar(RolForm $form): array
    {
        $nombre = mb_strtoupper(trim($form->rol), 'UTF-8');
        if (!$this->verificarNombre('00000000-0000-0000-0000-000000000000', $nombre)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EXISTE'],
                'Ya existe un rol registrado con ese nombre.',
                409
            );
        }

        $modelo = new Rol([
            'Rol' => $nombre,
            'CodigoEstado' => Estado::ESTADO_VIGENTE,
            'IdUsuario' => Yii::$app->user->identity->IdUsuario ?? null,
        ]);

        return $this->validarProcesarModelo($modelo);
    }

    public function actualizar(string $id, RolForm $form): array
    {
        $modelo = $this->obtenerModeloValidado($id);
        $nombre = mb_strtoupper(trim($form->rol), 'UTF-8');

        if (!$this->verificarNombre($id, $nombre)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EXISTE'],
                'Ya existe un rol registrado con ese nombre.',
                409
            );
        }

        $modelo->Rol = $nombre;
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

        $enUso = UsuarioRol::find()
            ->where(['IdRol' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->exists()
            || RolMenuPermiso::find()
                ->where(['IdRol' => $id])
                ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
                ->exists();

        if ($enUso) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EN_USO'],
                'El rol se encuentra asignado a usuarios o permisos de menú.',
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
            'data' => $modelo->getAttributes(['IdRol', 'Rol', 'CodigoEstado']),
        ];
    }

    public function verificarNombre(string $id, string $rol): bool
    {
        return !Rol::find()
            ->where(['Rol' => mb_strtoupper(trim($rol), 'UTF-8')])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'IdRol', $id])
            ->exists();
    }

    private function obtenerModeloValidado(string $id): Rol
    {
        $modelo = Rol::listOne($id);
        if (!$modelo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontró el rol solicitado.',
                404
            );
        }
        return $modelo;
    }

    private function validarProcesarModelo(Rol $modelo): array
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
