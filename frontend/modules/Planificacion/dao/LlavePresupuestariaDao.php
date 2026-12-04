<?php

namespace app\modules\Planificacion\dao;

use app\modules\Planificacion\models\LlavePresupuestaria;
use common\models\Estado;

class LlavePresupuestariaDao
{
    public static function enUso(LlavePresupuestaria $modelo): bool
    {
        return false;
    }

    public static function verificarCodigo(
        string $id,
        string $idUe,
        string $idProyecto,
        string $idActividad
    ): bool {
        $model = LlavePresupuestaria::find()->where([
            'IdUe' => $idUe,
            'IdProyecto' => $idProyecto,
            'IdActividad' => $idActividad,
            'CodigoEstado' => Estado::ESTADO_VIGENTE,
        ])
            ->andWhere(['!=', 'IdLlavePresupuestaria', $id])
            ->exists();

        return !$model;
    }
}