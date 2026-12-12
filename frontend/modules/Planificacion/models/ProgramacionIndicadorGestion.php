<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use common\models\Usuario;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Expression;

/**
 * This is the model class for table "ProgramacioesnInidicadoresGestiones".
 *
 * @property string $IdProgramacionIndicadorGestion
 * @property string $IdIndicadorEstrategico
 * @property string $IdLlavePresupuestaria
 * @property string $IdGestion
 * @property int $MetaProgramada
 * @property string $FechaHoraRegistro
 * @property string $CodigoUsuario
 *
 * @property Usuario $codigoUsuario
 * @property PlanEstrategicoInstitucionalGestion $idGestion
 * @property IndicadorEstrategico $indicadorEstrategico
 * @property LlavePresupuestaria $llavePresupuestaria
 */
class ProgramacionIndicadorGestion extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'ProgramacionesIndicadoresGestiones';
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['IdProgramacionIndicadorGestion', 'IdIndicadorEstrategico', 'IdLlavePresupuestaria', 'IdGestion'], 'string'],
            [['IdIndicadorEstrategico', 'IdLlavePresupuestaria', 'IdGestion', 'CodigoUsuario'], 'required'],
            [['MetaProgramada'], 'integer'],
            [['FechaHoraRegistro'], 'safe'],
            [['CodigoUsuario'], 'string', 'max' => 3],
            [['IdProgramacionIndicadorGestion'], 'unique'],
            [['IdLlavePresupuestaria'], 'exist', 'skipOnError' => true, 'targetClass' => LlavePresupuestaria::class, 'targetAttribute' => ['IdLlavePresupuestaria' => 'IdLlavePresupuestaria']],
            [['CodigoUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['CodigoUsuario' => 'CodigoUsuario']],
            [['IdGestion'], 'exist', 'skipOnError' => true, 'targetClass' => PlanEstrategicoInstitucionalGestion::class, 'targetAttribute' => ['IdGestion' => 'IdGestion']],
            [['IdIndicadorEstrategico'], 'exist', 'skipOnError' => true, 'targetClass' => IndicadorEstrategico::class, 'targetAttribute' => ['IdIndicadorEstrategico' => 'IdIndicador']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'IdProgramacionIndicadorGestio' => 'Id Programacion Indicador Gestio',
            'IdIndicadorEstrategico' => 'Id Indicador Estrategico',
            'IdLlavePresupuestaria' => 'Id Llave Presupuestaria',
            'IdGestion' => 'Id Gestion',
            'MetaProgramada' => 'Meta Programada',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'CodigoUsuario' => 'Codigo Usuario',
        ];
    }

    public static function listAllbyGestion(): ActiveQuery
    {
        return self::find()->alias('P')
            ->select([
                'P.IdProgramacionIndicadorGestion',
                'L.Llave',
                'Descripcion' => new Expression("CONCAT(Ld.Da, '-', Lu.Ue, ' ', Lu.Descripcion)"),
                'P.MetaProgramada as Meta',
                'G.IdGestion',
                'I.IdIndicador',
                'L.IdLlavePresupuestaria',
            ])
            ->joinWith('gestion G', true, 'INNER JOIN')
            ->joinWith('indicadorEstrategico I', true, 'INNER JOIN')
            ->joinWith('llavePresupuestaria L', true, 'INNER JOIN')
            ->joinWith('llavePresupuestaria.unidadEjecutora Lu', true, 'INNER JOIN')
            ->joinWith('llavePresupuestaria.unidadEjecutora.das Ld', true, 'INNER JOIN')
            ->joinWith('llavePresupuestaria.actividad.programa Lpr', true, 'INNER JOIN')
            ->joinWith('llavePresupuestaria.proyecto Lpy', true, 'INNER JOIN')
            ->joinWith('llavePresupuestaria.actividad La', true, 'INNER JOIN')
            ->where(['!=', 'G.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->groupBy([
                'P.IdProgramacionIndicadorGestion',
                'L.Llave',
                'Ld.Da',
                'Lu.Ue',
                'Lu.Descripcion',
                'P.MetaProgramada',
                'G.IdGestion',
                'I.IdIndicador',
                'L.IdLlavePresupuestaria',
            ]);
    }

    public static function listOne(string $id): ?ProgramacionIndicadorGestion
    {
        return self::findOne(['IdProgramacionIndicadorGestion' => $id]);
    }

    /**
     * Gets a query for [[CodigoUsuario]].
     *
     * @return ActiveQuery
     */
    public function getCodigoUsuario(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['CodigoUsuario' => 'CodigoUsuario']);
    }

    /**
     * Gets a query for [[IdGestion]].
     *
     * @return ActiveQuery
     * @noinspection PhpUnused
     */
    public function getGestion(): ActiveQuery
    {
        return $this->hasOne(PlanEstrategicoInstitucionalGestion::class, ['IdGestion' => 'IdGestion']);
    }

    /**
     * Gets a query for [[IdIndicadorEstrategico]].
     *
     * @return ActiveQuery
     * @noinspection PhpUnused
     */
    public function getIndicadorEstrategico(): ActiveQuery
    {
        return $this->hasOne(IndicadorEstrategico::class, ['IdIndicador' => 'IdIndicadorEstrategico']);
    }

    /**
     * Gets a query for [[IdLlavePresupuestaria]].
     *
     * @return ActiveQuery
     * @noinspection PhpUnused
     */
    public function getLlavePresupuestaria(): ActiveQuery
    {
        return $this->hasOne(LlavePresupuestaria::class, ['IdLlavePresupuestaria' => 'IdLlavePresupuestaria']);
    }

    /**
     * Gets query for [[ProgramacionesIndicadoresTrimestres]].
     *
     * @return ActiveQuery
     */
    public function getProgramacionesIndicadoresTrimestres(): ActiveQuery
    {
        return $this->hasMany(
            ProgramacionIndicadorTrimestre::class,
            ['IdProgramacionIndicadorGestion' => 'IdProgramacionIndicadorGestion']
        );
    }
}
