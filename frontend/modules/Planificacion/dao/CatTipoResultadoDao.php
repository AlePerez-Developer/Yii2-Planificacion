<?php

namespace app\modules\Planificacion\dao;

use app\modules\Planificacion\models\CatTipoResultado;
use app\modules\Planificacion\models\Indicador;
use common\models\Estado;

class CatTipoResultadoDao
{
    public static function validarId(string $id): bool
    {
        return CatTipoResultado::find()
            ->where(['IdTipoResultado' => $id, 'CodigoEstado' => Estado::ESTADO_VIGENTE])
            ->exists();
    }

    public static function enUso(CatTipoResultado $modelo): bool
    {
        return Indicador::find()
            ->where(['IdTipoResultado' => $modelo->IdTipoResultado])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->exists();
    }
}
