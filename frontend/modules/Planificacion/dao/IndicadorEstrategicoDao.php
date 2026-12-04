<?php
namespace app\modules\Planificacion\dao;

use app\modules\Planificacion\models\IndicadorEstrategico;
use common\models\Estado;

class IndicadorEstrategicoDao
{
    static function enUso(IndicadorEstrategico $modelo): bool
    {
        return $modelo->getProgramacionesIndicadoresGestiones()->exists();
    }

    static function verificarCodigo(string $id, string $idObjEstrategico, int $codigo): bool
    {
        $modelo = IndicadorEstrategico::find()
            ->where([
                'Codigo' => $codigo,
                'IdObjEstrategico' => $idObjEstrategico,
                'CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->andWhere(['!=', 'IdIndicador', $id])
            ->one();

        return !$modelo;
    }

    static function validarId(string $id, string $idObjEstrategico): bool
    {
        return IndicadorEstrategico::find()
            ->where([
                'IdObjEstrategico' => $idObjEstrategico,
                'IdIndicador' => $id,
                'CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->exists();
    }
}