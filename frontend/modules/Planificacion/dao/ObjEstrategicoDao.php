<?php
namespace app\modules\Planificacion\dao;

use app\modules\Planificacion\models\ObjetivoEstrategico;
use common\models\Estado;
use Yii;

class ObjEstrategicoDao
{
    static function enUso(ObjetivoEstrategico $objetivo): bool
    {
        return $objetivo->getObjetivosInstitucionales()->exists() || $objetivo->getIndicadoresEstrategicos()->exists();
    }

    static function verificarCodigo(string $id, string $idPoliticaEstrategica, int $codigo): bool
    {
        $model = ObjetivoEstrategico::find()
            ->where([
                'Codigo' => $codigo,
                'CodigoEstado' => Estado::ESTADO_VIGENTE,
                'IdPei' => Yii::$app->contexto->getPei(),
                'IdPoliticaEstrategica' => $idPoliticaEstrategica,
            ])
            ->andWhere(['!=', 'IdObjEstrategico', $id])
            ->one();

        return !$model;
    }

    static function validarId(string $id): bool
    {
        return ObjetivoEstrategico::find()
            ->where([
                'IdPei' => Yii::$app->contexto->getPei(),
                'IdObjEstrategico' => $id,
                'CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->exists();
    }
}