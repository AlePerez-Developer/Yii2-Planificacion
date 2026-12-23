<?php

namespace common\models;

use app\modules\Planificacion\models\Operacion;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

class Estado extends ActiveRecord
{
    const ESTADO_ELIMINADO = 'E';
    const ESTADO_CADUCO = 'C';
    const ESTADO_VIGENTE = 'V';

    public static function tableName()
    {
        return 'Estados';
    }

    public static function getDb()
    {
        return Yii::$app->get('dbAcademica');
    }

    public function getOperaciones(): ActiveQuery
    {
        return $this->hasMany(Operacion::class, ['CodigoEstado' => 'CodigoEstado']);
    }

}