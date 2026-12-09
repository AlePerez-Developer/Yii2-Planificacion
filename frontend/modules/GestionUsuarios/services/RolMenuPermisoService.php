<?php

namespace app\modules\GestionUsuarios\services;

use app\modules\GestionUsuarios\formModels\RolMenuPermisoForm;
use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use common\models\Estado;
use common\models\seguridad\Menu;
use common\models\seguridad\Permiso;
use common\models\seguridad\Rol;
use common\models\seguridad\RolMenuPermiso;
use Yii;

class RolMenuPermisoService
{
    public function obtenerMatrizRol(string $idRol): array
    {
        $rol = Rol::listOne($idRol);
        if (!$rol) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontró el rol seleccionado.',
                404
            );
        }

        $menus = Menu::find()->alias('m')
            ->select([
                'm.IdMenu',
                'm.IdModulo',
                'm.Nombre',
                'm.Ruta',
                'm.Icono',
                'm.CodigoPermiso',
                'ModuloNombre' => 'mo.Nombre',
                'ModuloCodigo' => 'mo.Codigo',
                'ModuloColor' => 'mo.Color',
                'ModuloIcono' => 'mo.Icono',
                'ModuloOrden' => 'mo.Orden',
            ])
            ->joinWith('modulo mo', false, 'INNER JOIN')
            ->where([
                'm.CodigoEstado' => Estado::ESTADO_VIGENTE,
                'mo.CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->orderBy(['mo.Orden' => SORT_ASC, 'mo.Nombre' => SORT_ASC, 'm.Nombre' => SORT_ASC])
            ->asArray()
            ->all();

        $permisos = Permiso::find()
            ->select(['IdPermiso', 'CodigoPermiso', 'Descripcion'])
            ->where(['CodigoEstado' => Estado::ESTADO_VIGENTE])
            ->orderBy(['CodigoPermiso' => SORT_ASC])
            ->asArray()
            ->all();

        $asignados = RolMenuPermiso::find()
            ->select(['IdMenu', 'IdPermiso'])
            ->where([
                'IdRol' => $idRol,
                'CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->asArray()
            ->all();

        return ResponseHelper::success([
            'rol' => [
                'IdRol' => $rol->IdRol,
                'Rol' => $rol->Rol,
            ],
            'menus' => $menus,
            'permisos' => $permisos,
            'asignados' => $asignados,
        ], 'Matriz de permisos obtenida.');
    }

    public function guardarMatriz(RolMenuPermisoForm $form): array
    {
        $rol = Rol::listOne($form->idRol);
        if (!$rol) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontró el rol seleccionado.',
                404
            );
        }

        $idUsuarioRegistro = (string)(Yii::$app->user->identity->IdUsuario ?? '');
        $paresUnicos = [];
        foreach ($form->asignaciones as $item) {
            if (!is_array($item)) {
                continue;
            }
            $idMenu = trim((string)($item['idMenu'] ?? ''));
            $idPermiso = trim((string)($item['idPermiso'] ?? ''));
            if ($idMenu === '' || $idPermiso === '') {
                continue;
            }
            $clave = strtoupper($idMenu . '|' . $idPermiso);
            $paresUnicos[$clave] = ['idMenu' => $idMenu, 'idPermiso' => $idPermiso];
        }

        $tx = Yii::$app->db->beginTransaction();
        try {
            RolMenuPermiso::updateAll(
                ['CodigoEstado' => Estado::ESTADO_ELIMINADO],
                ['IdRol' => $form->idRol]
            );

            foreach ($paresUnicos as $par) {
                $existente = RolMenuPermiso::findOne([
                    'IdRol' => $form->idRol,
                    'IdMenu' => $par['idMenu'],
                    'IdPermiso' => $par['idPermiso'],
                ]);

                if ($existente) {
                    $existente->CodigoEstado = Estado::ESTADO_VIGENTE;
                    $existente->IdUsuarioRegistro = $idUsuarioRegistro;
                    if (!$existente->validate() || !$existente->save(false)) {
                        throw new ValidationException(
                            Yii::$app->params['ERROR_VALIDACION_MODELO'],
                            $existente->getErrors(),
                            400
                        );
                    }
                } else {
                    $nuevo = new RolMenuPermiso([
                        'IdRol' => $form->idRol,
                        'IdMenu' => $par['idMenu'],
                        'IdPermiso' => $par['idPermiso'],
                        'CodigoEstado' => Estado::ESTADO_VIGENTE,
                        'IdUsuarioRegistro' => $idUsuarioRegistro,
                    ]);
                    if (!$nuevo->validate() || !$nuevo->save(false)) {
                        throw new ValidationException(
                            Yii::$app->params['ERROR_VALIDACION_MODELO'],
                            $nuevo->getErrors(),
                            400
                        );
                    }
                }
            }

            $tx->commit();
        } catch (\Throwable $e) {
            $tx->rollBack();
            throw $e;
        }

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => ['totalPermisos' => count($paresUnicos)],
        ];
    }
}
