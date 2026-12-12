<?php

namespace app\modules\Planificacion\dao;

use app\modules\Planificacion\models\IndicadorPresupuestario;
use app\modules\Planificacion\models\ProgramacionIndicadorMetaGestion;
use common\models\Estado;

class IndicadorPresupuestarioDao
{
    public static function enUso(IndicadorPresupuestario $modelo): bool
    {
        return ProgramacionIndicadorMetaGestion::find()
            ->where(['IdIndicador' => $modelo->IdIndicador])
            ->exists();
    }

    public static function verificarCodigo(
        string $id,
        string $idGestion,
        int $codigo
    ): bool {
        return !IndicadorPresupuestario::find()
            ->where([
                'IdGestion' => $idGestion,
                'Codigo' => $codigo,
                'CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->andWhere(['<>', 'IdIndicador', $id])
            ->exists();
    }
}