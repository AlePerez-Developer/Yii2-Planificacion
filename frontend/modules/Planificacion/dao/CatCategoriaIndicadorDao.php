<?php

namespace app\modules\Planificacion\dao;

use app\modules\Planificacion\models\CatCategoriaIndicador;
use app\modules\Planificacion\models\Indicador;
use common\models\Estado;

class CatCategoriaIndicadorDao
{
    public static function validarId(string $id): bool
    {
        return CatCategoriaIndicador::find()
            ->where(['IdCategoriaIndicador' => $id, 'CodigoEstado' => Estado::ESTADO_VIGENTE])
            ->exists();
    }

    public static function enUso(CatCategoriaIndicador $modelo): bool
    {
        return Indicador::find()
            ->where(['IdCategoriaIndicador' => $modelo->IdCategoriaIndicador])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->exists();
    }
}
