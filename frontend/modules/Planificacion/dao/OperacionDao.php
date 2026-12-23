<?php

namespace app\modules\Planificacion\dao;

use app\modules\Planificacion\models\Operacion;
use common\models\Estado;

class OperacionDao
{
    public static function codigoDisponible(
        string $idOperacion,
        string $idObjEspecifico,
        string $idLlavePresupuestaria,
        string $idGestion,
        string $idEstadoPoa,
        string $codigo
    ): bool {
        return !Operacion::find()
            ->where([
                'IdObjEspecifico' => $idObjEspecifico,
                'IdLlavePresupuestaria' => $idLlavePresupuestaria,
                'IdGestion' => $idGestion,
                'IdEstadoPoa' => $idEstadoPoa,
                'Codigo' => $codigo,
            ])
            ->andWhere(['<>', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['<>', 'IdOperacion', $idOperacion])
            ->exists();
    }
}
