<?php

namespace app\modules\GestionUsuarios\services;

use app\modules\GestionUsuarios\formModels\EstadoPoaForm;
use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use common\models\Estado;
use common\models\seguridad\EstadosPoa;
use common\models\seguridad\UsuarioModuloGestionEstadoPoaUnidad;
use Yii;

class EstadoPoaService
{
    public function listarTodo(): array
    {
        $data = EstadosPoa::listAll()
            ->select([
                'IdEstadoPoa',
                'Codigo',
                'Descripcion',
                'EtapaPredeterminada',
                'Orden',
                'CodigoEstado',
            ])
            ->asArray()
            ->all();

        return ResponseHelper::success($data, 'Listado de estados POA obtenido.');
    }

    public function listarS2(): array
    {
        $data = EstadosPoa::find()
            ->select(['IdEstadoPoa', 'Codigo', 'Descripcion'])
            ->where(['CodigoEstado' => Estado::ESTADO_VIGENTE])
            ->orderBy(['Orden' => SORT_ASC, 'Codigo' => SORT_ASC])
            ->asArray()
            ->all();

        return ResponseHelper::success($data, 'Listado de estados POA obtenido.');
    }

    public function guardar(EstadoPoaForm $form): array
    {
        $codigo = mb_strtoupper(trim($form->codigo), 'UTF-8');
        if (!$this->verificarCodigo('00000000-0000-0000-0000-000000000000', $codigo)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EXISTE'],
                'Ya existe un estado POA con ese código.',
                409
            );
        }

        $modelo = new EstadosPoa([
            'Codigo' => $codigo,
            'Descripcion' => mb_strtoupper(trim($form->descripcion), 'UTF-8'),
            'EtapaPredeterminada' => (int)$form->etapaPredeterminada,
            'Orden' => (int)$form->orden,
            'CodigoEstado' => Estado::ESTADO_VIGENTE,
            'IdUsuario' => Yii::$app->user->identity->IdUsuario ?? null,
        ]);

        return $this->validarProcesarModelo($modelo);
    }

    public function actualizar(string $id, EstadoPoaForm $form): array
    {
        $modelo = $this->obtenerModeloValidado($id);
        $codigo = mb_strtoupper(trim($form->codigo), 'UTF-8');

        if (!$this->verificarCodigo($id, $codigo)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EXISTE'],
                'Ya existe un estado POA con ese código.',
                409
            );
        }

        $modelo->Codigo = $codigo;
        $modelo->Descripcion = mb_strtoupper(trim($form->descripcion), 'UTF-8');
        $modelo->EtapaPredeterminada = (int)$form->etapaPredeterminada;
        $modelo->Orden = (int)$form->orden;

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

        $enUso = UsuarioModuloGestionEstadoPoaUnidad::find()
            ->where(['IdEstadoPoa' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->exists();

        if ($enUso) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EN_USO'],
                'El estado POA se encuentra asignado en permisos de entorno.',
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
            'data' => $modelo->getAttributes([
                'IdEstadoPoa',
                'Codigo',
                'Descripcion',
                'EtapaPredeterminada',
                'Orden',
                'CodigoEstado',
            ]),
        ];
    }

    public function verificarCodigo(string $id, string $codigo): bool
    {
        return !EstadosPoa::find()
            ->where(['Codigo' => mb_strtoupper(trim($codigo), 'UTF-8')])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'IdEstadoPoa', $id])
            ->exists();
    }

    private function obtenerModeloValidado(string $id): EstadosPoa
    {
        $modelo = EstadosPoa::listOne($id);
        if (!$modelo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontró el estado POA solicitado.',
                404
            );
        }
        return $modelo;
    }

    private function validarProcesarModelo(EstadosPoa $modelo): array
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
