<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use Yii;

/**
 * This is the model class for table "IndicadoresPoa".
 *
 * @property string $IdIndicador
 * @property string $IdObjInstitucional
 * @property string $IdGestion
 * @property int $Codigo
 * @property string $CodigoEstado
 *
 * @property Estado $codigoEstado
 * @property PlanEstrategicoInstitucionalGestion $idGestion
 * @property Indicador $idIndicador
 * @property ObjetivoInstitucional $idObjInstitucional
 */
class IndicadorPoa extends \yii\db\ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return 'IndicadoresPoa';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['IdIndicador', 'IdObjInstitucional', 'IdGestion', 'Codigo', 'CodigoEstado'], 'required'],
            [['IdIndicador', 'IdObjInstitucional', 'IdGestion'], 'string'],
            [['Codigo'], 'integer'],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdIndicador'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdIndicador'], 'exist', 'skipOnError' => true, 'targetClass' => Indicador::class, 'targetAttribute' => ['IdIndicador' => 'IdIndicador']],
            [['IdObjInstitucional'], 'exist', 'skipOnError' => true, 'targetClass' => ObjetivoInstitucional::class, 'targetAttribute' => ['IdObjInstitucional' => 'IdObjInstitucional']],
            [['IdGestion'], 'exist', 'skipOnError' => true, 'targetClass' => PlanEstrategicoInstitucionalGestion::class, 'targetAttribute' => ['IdGestion' => 'IdGestion']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'IdIndicador' => 'Id Indicador',
            'IdObjInstitucional' => 'Id Obj Institucional',
            'IdGestion' => 'Id Gestion',
            'Codigo' => 'Codigo',
            'CodigoEstado' => 'Codigo Estado',
        ];
    }

    /**
     * Gets query for [[CodigoEstado]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCodigoEstado()
    {
        return $this->hasOne(Estado::class, ['CodigoEstado' => 'CodigoEstado']);
    }

    /**
     * Gets query for [[IdGestion]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getIdGestion()
    {
        return $this->hasOne(PlanEstrategicoInstitucionalGestion::class, ['IdGestion' => 'IdGestion']);
    }

    /**
     * Gets query for [[IdIndicador]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getIdIndicador()
    {
        return $this->hasOne(Indicador::class, ['IdIndicador' => 'IdIndicador']);
    }

    /**
     * Gets query for [[IdObjInstitucional]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getIdObjInstitucional()
    {
        return $this->hasOne(ObjetivoInstitucional::class, ['IdObjInstitucional' => 'IdObjInstitucional']);
    }
}
