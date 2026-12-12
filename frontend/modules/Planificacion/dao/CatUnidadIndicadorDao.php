<?php

namespace app\modules\Planificacion\dao;

use app\modules\Planificacion\models\CatUnidadIndicador;
use app\modules\Planificacion\models\Indicador;
use common\models\Estado;

class CatUnidadIndicadorDao
{
    public static function validarId(string $id): bool
    {
        return CatUnidadIndicador::find()
            ->where(['IdUnidadIndicador' => $id, 'CodigoEstado' => Estado::ESTADO_VIGENTE])
            ->exists();
    }

    public static function enUso(CatUnidadIndicador $modelo): bool
    {
        return Indicador::find()
            ->where(['IdUnidadIndicador' => $modelo->IdUnidadIndicador])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->exists();
    }
}
