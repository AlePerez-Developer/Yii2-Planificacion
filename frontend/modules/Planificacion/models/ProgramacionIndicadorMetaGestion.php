<?php

namespace app\modules\Planificacion\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Modelo para pei.Programaciones_Indicadores_Metas_Gestiones.
 *
 * @property string $IdProgramacionMetagestion
 * @property string $IdIndicador
 * @property string $IdGestion
 * @property int $Meta
 *
 * @property PlanEstrategicoInstitucionalGestion $gestion
 * @property Indicador $indicador
 * @property IndicadorEstrategico $indicadorEstrategico
 * @property ProgramacionIndicadorMetaLlave[] $metasLlaves
 */
class ProgramacionIndicadorMetaGestion extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'pei.Programaciones_Indicadores_Metas_Gestiones';
    }

    public function rules(): array
    {
        return [
            [['Meta'], 'default', 'value' => 0],
            [['IdProgramacionMetagestion', 'IdIndicador', 'IdGestion'], 'string', 'max' => 36],
            [['IdIndicador', 'IdGestion', 'Meta'], 'required'],
            [['Meta'], 'integer', 'min' => 0],
            [['IdProgramacionMetagestion'], 'unique'],
            [['IdIndicador', 'IdGestion'], 'unique', 'targetAttribute' => ['IdIndicador', 'IdGestion']],
            [['IdGestion'], 'exist', 'skipOnError' => true, 'targetClass' => PlanEstrategicoInstitucionalGestion::class, 'targetAttribute' => ['IdGestion' => 'IdGestion']],
            [['IdIndicador'], 'exist', 'skipOnError' => true, 'targetClass' => Indicador::class, 'targetAttribute' => ['IdIndicador' => 'IdIndicador']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'IdProgramacionMetagestion' => 'Id programación meta gestión',
            'IdIndicador' => 'Indicador',
            'IdGestion' => 'Gestión',
            'Meta' => 'Meta',
        ];
    }

    public static function listOne(string $idIndicador, string $idGestion): ?self
    {
        return self::findOne([
            'IdIndicador' => $idIndicador,
            'IdGestion' => $idGestion,
        ]);
    }

    public static function findOrCreate(string $idIndicador, string $idGestion): self
    {
        $modelo = self::listOne($idIndicador, $idGestion);
        if ($modelo) {
            return $modelo;
        }

        return new self([
            'IdIndicador' => $idIndicador,
            'IdGestion' => $idGestion,
            'Meta' => 0,
        ]);
    }

    public function getGestion(): ActiveQuery
    {
        return $this->hasOne(PlanEstrategicoInstitucionalGestion::class, ['IdGestion' => 'IdGestion']);
    }

    public function getIndicador(): ActiveQuery
    {
        return $this->hasOne(Indicador::class, ['IdIndicador' => 'IdIndicador']);
    }

    public function getIndicadorEstrategico(): ActiveQuery
    {
        return $this->hasOne(IndicadorEstrategico::class, ['IdIndicador' => 'IdIndicador']);
    }

    public function getMetasLlaves(): ActiveQuery
    {
        return $this->hasMany(ProgramacionIndicadorMetaLlave::class, ['IdProgramacionMetagestion' => 'IdProgramacionMetagestion']);
    }
}