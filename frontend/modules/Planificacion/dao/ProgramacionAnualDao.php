<?php

namespace app\modules\Planificacion\dao;

use app\modules\Planificacion\models\ProgramacionIndicadorGestion;
use app\modules\Planificacion\models\ProgramacionIndicadorMetaLlave;
use yii\db\Query;

class ProgramacionAnualDao
{
    public static function enUso(ProgramacionIndicadorGestion $modelo): bool
    {
        return $modelo->getProgramacionesIndicadoresTrimestres()->exists();
    }

    public static function enUsoMetaLlave(ProgramacionIndicadorMetaLlave $modelo): bool
    {
        return (new Query())
            ->from('pei.Programaciones_Indicadores_Trimestrales')
            ->where(['IdProgramacionMetaLLlave' => $modelo->IdProgramacionMetaLLlave])
            ->exists();
    }
}