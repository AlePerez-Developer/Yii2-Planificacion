<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use common\models\Usuario;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "ProgramacionIndicadorDa".
 *
 * @property string $IdProgramcion
 * @property string $IdIndicador
 * @property string $IdDa
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $CodigoUsuario
 *
 * @property Estado $codigoEstado
 * @property Usuario $codigoUsuario
 * @property Da $da
 * @property Indicador $indicador
 * @property IndicadorEstrategico $indicadorEstrategico
 */
class ProgramacionIndicadorDa extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'ProgramacionIndicadorDa';
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['IdProgramcion', 'IdIndicador', 'IdDa'], 'string', 'max' => 36],
            [['IdIndicador', 'IdDa', 'CodigoEstado', 'CodigoUsuario'], 'required'],
            [['FechaHoraRegistro'], 'safe'],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['CodigoUsuario'], 'string', 'max' => 3],
            [['IdProgramcion'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdIndicador'], 'exist', 'skipOnError' => true, 'targetClass' => Indicador::class, 'targetAttribute' => ['IdIndicador' => 'IdIndicador']],
            [['CodigoUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['CodigoUsuario' => 'CodigoUsuario']],
            [['IdDa'], 'exist', 'skipOnError' => true, 'targetClass' => Da::class, 'targetAttribute' => ['IdDa' => 'IdDa']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'IdProgramcion' => 'Id Programcion',
            'IdIndicador' => 'Id Indicador',
            'IdDa' => 'Id Da',
            'CodigoEstado' => 'Codigo Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'CodigoUsuario' => 'Codigo Usuario',
        ];
    }

    /**
     * Busca la asignación vigente (no eliminada) por indicador y DA.
     */
    public static function listOne(string $idIndicador, string $idDa): ?self
    {
        return self::find()
            ->where([
                'IdIndicador' => $idIndicador,
                'IdDa' => $idDa,
            ])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    /**
     * Busca la asignación por indicador y DA, incluyendo eliminadas.
     */
    public static function findByIndicadorDa(string $idIndicador, string $idDa): ?self
    {
        return self::findOne([
            'IdIndicador' => $idIndicador,
            'IdDa' => $idDa,
        ]);
    }

    /**
     * Soft delete de la asignación.
     */
    public function eliminar(): void
    {
        $this->CodigoEstado = Estado::ESTADO_ELIMINADO;
    }

    /**
     * Reactiva una asignación previamente eliminada.
     */
    public function restaurar(): void
    {
        $this->CodigoEstado = Estado::ESTADO_VIGENTE;
    }

    /**
     * Gets query for [[CodigoEstado]].
     *
     * @return ActiveQuery
     */
    public function getCodigoEstado(): ActiveQuery
    {
        return $this->hasOne(Estado::class, ['CodigoEstado' => 'CodigoEstado']);
    }

    /**
     * Gets query for [[CodigoUsuario]].
     *
     * @return ActiveQuery
     */
    public function getCodigoUsuario(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['CodigoUsuario' => 'CodigoUsuario']);
    }

    /**
     * Gets query for [[Da]].
     *
     * @return ActiveQuery
     */
    public function getDa(): ActiveQuery
    {
        return $this->hasOne(Da::class, ['IdDa' => 'IdDa']);
    }

    /**
     * Gets query for [[Indicador]].
     *
     * @return ActiveQuery
     */
    public function getIndicador(): ActiveQuery
    {
        return $this->hasOne(Indicador::class, ['IdIndicador' => 'IdIndicador']);
    }

    /**
     * Gets query for [[IndicadorEstrategico]].
     *
     * @return ActiveQuery
     */
    public function getIndicadorEstrategico(): ActiveQuery
    {
        return $this->hasOne(IndicadorEstrategico::class, ['IdIndicador' => 'IdIndicador']);
    }
}
