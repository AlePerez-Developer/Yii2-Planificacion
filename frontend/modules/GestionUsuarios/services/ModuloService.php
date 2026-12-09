<?php

namespace app\modules\GestionUsuarios\services;

use app\modules\GestionUsuarios\formModels\ModuloForm;
use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use common\models\Estado;
use common\models\seguridad\Menu;
use common\models\seguridad\Modulo;
use common\models\seguridad\UsuarioModulo;
use common\models\seguridad\UsuarioModuloGestionEstadoPoaUnidad;
use Yii;

class ModuloService
{
    public function listarTodo(): array
    {
        $data = Modulo::listAll()
            ->select([
                'IdModulo',
                'Codigo',
                'Nombre',
                'RoutePrefix',
                'DashboardRoute',
                'Color',
                'Icono',
                'Orden',
                'Visible',
                'CodigoEstado',
            ])
            ->asArray()
            ->all();

        return ResponseHelper::success($data, 'Listado de módulos obtenido.');
    }

    public function listarS2(): array
    {
        $data = Modulo::find()
            ->select(['IdModulo', 'Codigo', 'Nombre'])
            ->where(['CodigoEstado' => Estado::ESTADO_VIGENTE])
            ->orderBy(['Orden' => SORT_ASC, 'Nombre' => SORT_ASC])
            ->asArray()
            ->all();

        return ResponseHelper::success($data, 'Listado de módulos obtenido.');
    }

    public function guardar(ModuloForm $form): array
    {
        $codigo = mb_strtoupper(trim($form->codigo), 'UTF-8');
        if (!$this->verificarCodigo('00000000-0000-0000-0000-000000000000', $codigo)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EXISTE'],
                'Ya existe un módulo con ese código.',
                409
            );
        }

        $modelo = new Modulo([
            'Codigo' => $codigo,
            'Nombre' => trim($form->nombre),
            'RoutePrefix' => trim($form->routePrefix) !== '' ? trim($form->routePrefix) : null,
            'DashboardRoute' => trim($form->dashboardRoute) !== '' ? trim($form->dashboardRoute) : null,
            'Color' => trim($form->color),
            'Icono' => trim($form->icono),
            'Orden' => (int)$form->orden,
            'Visible' => (int)$form->visible,
            'CodigoEstado' => Estado::ESTADO_VIGENTE,
            'IdUsuario' => Yii::$app->user->identity->IdUsuario ?? null,
        ]);

        return $this->validarProcesarModelo($modelo);
    }

    public function actualizar(string $id, ModuloForm $form): array
    {
        $modelo = $this->obtenerModeloValidado($id);
        $codigo = mb_strtoupper(trim($form->codigo), 'UTF-8');

        if (!$this->verificarCodigo($id, $codigo)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EXISTE'],
                'Ya existe un módulo con ese código.',
                409
            );
        }

        $modelo->Codigo = $codigo;
        $modelo->Nombre = trim($form->nombre);
        $modelo->RoutePrefix = trim($form->routePrefix) !== '' ? trim($form->routePrefix) : null;
        $modelo->DashboardRoute = trim($form->dashboardRoute) !== '' ? trim($form->dashboardRoute) : null;
        $modelo->Color = trim($form->color);
        $modelo->Icono = trim($form->icono);
        $modelo->Orden = (int)$form->orden;
        $modelo->Visible = (int)$form->visible;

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

        $enUso = Menu::find()
            ->where(['IdModulo' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->exists()
            || UsuarioModulo::find()
                ->where(['IdModulo' => $id])
                ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
                ->exists()
            || UsuarioModuloGestionEstadoPoaUnidad::find()
                ->where(['IdModulo' => $id])
                ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
                ->exists();

        if ($enUso) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EN_USO'],
                'El módulo tiene menús o usuarios asociados.',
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
                'IdModulo',
                'Codigo',
                'Nombre',
                'RoutePrefix',
                'DashboardRoute',
                'Color',
                'Icono',
                'Orden',
                'Visible',
                'CodigoEstado',
            ]),
        ];
    }

    public function verificarCodigo(string $id, string $codigo): bool
    {
        return !Modulo::find()
            ->where(['Codigo' => mb_strtoupper(trim($codigo), 'UTF-8')])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'IdModulo', $id])
            ->exists();
    }

    private function obtenerModeloValidado(string $id): Modulo
    {
        $modelo = Modulo::listOne($id);
        if (!$modelo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontró el módulo solicitado.',
                404
            );
        }
        return $modelo;
    }

    private function validarProcesarModelo(Modulo $modelo): array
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
