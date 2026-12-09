<?php

namespace app\modules\GestionUsuarios\services;

use app\modules\GestionUsuarios\formModels\UsuarioModuloForm;
use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use common\models\Estado;
use common\models\seguridad\Modulo;
use common\models\seguridad\Usuario;
use common\models\seguridad\UsuarioModulo;
use Yii;

class UsuarioModuloService
{
    public function obtenerModulosUsuario(string $idUsuario): array
    {
        $usuario = Usuario::listOne($idUsuario);
        if (!$usuario) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontró el usuario seleccionado.',
                404
            );
        }

        $modulos = Modulo::find()
            ->select(['IdModulo', 'Codigo', 'Nombre', 'RoutePrefix', 'DashboardRoute', 'Color', 'Icono', 'Orden', 'Visible'])
            ->where(['CodigoEstado' => Estado::ESTADO_VIGENTE])
            ->orderBy(['Orden' => SORT_ASC, 'Nombre' => SORT_ASC])
            ->asArray()
            ->all();

        $asignados = UsuarioModulo::find()
            ->select('IdModulo')
            ->where([
                'IdUsuario' => $idUsuario,
                'CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->column();

        $asignadosSet = array_flip(array_map('strtoupper', $asignados));

        foreach ($modulos as &$m) {
            $m['Asignado'] = isset($asignadosSet[strtoupper((string)$m['IdModulo'])]);
        }
        unset($m);

        return ResponseHelper::success([
            'usuario' => [
                'IdUsuario' => $usuario->IdUsuario,
                'CodigoUsuario' => $usuario->CodigoUsuario,
                'Nick' => $usuario->Nick,
                'IdPersona' => $usuario->IdPersona,
            ],
            'modulos' => $modulos,
        ], 'Módulos del usuario obtenidos.');
    }

    public function guardarAsignacion(UsuarioModuloForm $form): array
    {
        $usuario = Usuario::listOne($form->idUsuario);
        if (!$usuario) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontró el usuario seleccionado.',
                404
            );
        }

        $idUsuarioRegistro = (string)(Yii::$app->user->identity->IdUsuario ?? '');
        $modulosSeleccionados = array_values(array_unique(array_filter(array_map(
            static fn($v) => trim((string)$v),
            is_array($form->modulos) ? $form->modulos : []
        ))));

        $tx = Yii::$app->db->beginTransaction();
        try {
            UsuarioModulo::updateAll(
                ['CodigoEstado' => Estado::ESTADO_ELIMINADO],
                ['IdUsuario' => $form->idUsuario]
            );

            foreach ($modulosSeleccionados as $idModulo) {
                $existente = UsuarioModulo::findOne([
                    'IdUsuario' => $form->idUsuario,
                    'IdModulo' => $idModulo,
                ]);

                if ($existente) {
                    $existente->CodigoEstado = Estado::ESTADO_VIGENTE;
                    $existente->Usuario = $idUsuarioRegistro;
                    if (!$existente->validate() || !$existente->save(false)) {
                        throw new ValidationException(
                            Yii::$app->params['ERROR_VALIDACION_MODELO'],
                            $existente->getErrors(),
                            400
                        );
                    }
                } else {
                    $nuevo = new UsuarioModulo([
                        'IdUsuario' => $form->idUsuario,
                        'IdModulo' => $idModulo,
                        'CodigoEstado' => Estado::ESTADO_VIGENTE,
                        'Usuario' => $idUsuarioRegistro,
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
            'data' => ['totalAsignados' => count($modulosSeleccionados)],
        ];
    }
}
