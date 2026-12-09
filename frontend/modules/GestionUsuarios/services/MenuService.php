<?php

namespace app\modules\GestionUsuarios\services;

use app\modules\GestionUsuarios\formModels\MenuForm;
use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use common\models\Estado;
use common\models\seguridad\Menu;
use common\models\seguridad\RolMenuPermiso;
use Yii;

class MenuService
{
    public function listarTodo(): array
    {
        $rows = Menu::find()->alias('m')
            ->select([
                'm.IdMenu',
                'm.IdModulo',
                'm.Nombre',
                'm.Ruta',
                'm.Icono',
                'm.CodigoPermiso',
                'm.CodigoEstado',
                'ModuloNombre' => 'mo.Nombre',
                'ModuloCodigo' => 'mo.Codigo',
                'ModuloColor' => 'mo.Color',
            ])
            ->joinWith('modulo mo', false, 'LEFT JOIN')
            ->where(['!=', 'm.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->orderBy(['mo.Nombre' => SORT_ASC, 'm.Nombre' => SORT_ASC])
            ->asArray()
            ->all();

        return ResponseHelper::success($rows, 'Listado de menús obtenido.');
    }

    public function guardar(MenuForm $form): array
    {
        $modelo = new Menu([
            'IdModulo' => trim($form->idModulo),
            'Nombre' => trim($form->nombre),
            'Ruta' => trim($form->ruta) !== '' ? trim($form->ruta) : null,
            'Icono' => trim($form->icono),
            'CodigoPermiso' => trim($form->codigoPermiso) !== '' ? mb_strtoupper(trim($form->codigoPermiso), 'UTF-8') : null,
            'CodigoEstado' => Estado::ESTADO_VIGENTE,
            'IdUsuario' => Yii::$app->user->identity->IdUsuario ?? null,
        ]);

        return $this->validarProcesarModelo($modelo);
    }

    public function actualizar(string $id, MenuForm $form): array
    {
        $modelo = $this->obtenerModeloValidado($id);

        $modelo->IdModulo = trim($form->idModulo);
        $modelo->Nombre = trim($form->nombre);
        $modelo->Ruta = trim($form->ruta) !== '' ? trim($form->ruta) : null;
        $modelo->Icono = trim($form->icono);
        $modelo->CodigoPermiso = trim($form->codigoPermiso) !== '' ? mb_strtoupper(trim($form->codigoPermiso), 'UTF-8') : null;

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
            ->where(['IdMenu' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->exists();

        if ($enUso) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EN_USO'],
                'El menú tiene permisos asignados a uno o más roles.',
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
                'IdMenu',
                'IdModulo',
                'Nombre',
                'Ruta',
                'Icono',
                'CodigoPermiso',
                'CodigoEstado',
            ]),
        ];
    }

    private function obtenerModeloValidado(string $id): Menu
    {
        $modelo = Menu::listOne($id);
        if (!$modelo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontró el menú solicitado.',
                404
            );
        }
        return $modelo;
    }

    private function validarProcesarModelo(Menu $modelo): array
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
