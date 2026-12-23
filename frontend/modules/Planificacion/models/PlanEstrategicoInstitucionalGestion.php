<?php

namespace app\modules\Planificacion\models;

use common\models\seguridad\Usuario;
use common\models\Estado;
use yii\db\ActiveRecord;
use yii\db\ActiveQuery;

/**
 * Modelo para la tabla "pei.PlanesEstrategicosInstitucionales_Gestiones".
 *
 * @property string $IdGestion
 * @property string $IdPei
 * @property int $Gestion
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 * @property PlanEstrategicoInstitucional $planEstrategicoInstitucional
 */
class PlanEstrategicoInstitucionalGestion extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'pei.PlanesEstrategicosInstitucionales_Gestiones';
    }

    public function rules(): array
    {
        return [
            [['IdGestion', 'IdPei', 'IdUsuario'], 'string'],
            [['IdPei', 'Gestion', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['Gestion'], 'integer'],
            [['FechaHoraRegistro'], 'safe'],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['CodigoEstado'], 'default', 'value' => Estado::ESTADO_VIGENTE],
            [['IdGestion', 'IdPei', 'IdUsuario'], 'string', 'max' => 36],
            [['IdGestion'], 'unique'],
            [['IdPei', 'Gestion'], 'unique', 'targetAttribute' => ['IdPei', 'Gestion'], 'message' => 'ya existe una programacion de gestion con esos datos'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
            [['IdPei'], 'exist', 'skipOnError' => true, 'targetClass' => PlanEstrategicoInstitucional::class, 'targetAttribute' => ['IdPei' => 'IdPei']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'IdGestion' => 'Id Gestion',
            'IdPei' => 'Id Pei',
            'Gestion' => 'Gestion',
            'CodigoEstado' => 'Codigo Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuario' => 'Id Usuario',
        ];
    }

    /**
     * @return ActiveQuery<PlanEstrategicoInstitucionalGestion>
     */
    public static function listAll(): ActiveQuery
    {
        return self::find()->alias('G')
            ->select([
                'G.IdGestion',
                'G.IdPei',
                'G.Gestion',
            ])
            ->where(['!=', 'G.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->groupBy(['G.IdGestion', 'G.IdPei', 'G.Gestion'])
            ->orderBy(['G.Gestion' => SORT_ASC]);
    }

    /**
     * @noinspection PhpUnused
     */
    public function getPlanEstrategicoInstitucional(): ActiveQuery
    {
        return $this->hasOne(PlanEstrategicoInstitucional::class, ['IdPei' => 'IdPei']);
    }

    /**
     * @noinspection PhpUnused
     */
    public function getIdPei(): ActiveQuery
    {
        return $this->hasOne(PlanEstrategicoInstitucional::class, ['IdPei' => 'IdPei']);
    }

    /**
     * @noinspection PhpUnused
     */
    public function getGestionProgramacion(): ActiveQuery
    {
        return $this->hasMany(ProgramacionIndicadorGestion::class, ['IdGestion' => 'IdGestion']);
    }

    /**
     * @noinspection PhpUnused
     */
    public function getProgramacionesMetasGestiones(): ActiveQuery
    {
        return $this->hasMany(ProgramacionIndicadorMetaGestion::class, ['IdGestion' => 'IdGestion']);
    }

    public function getItemsGestiones(): ActiveQuery
    {
        return $this->hasMany(ItemGestion::class, ['IdGestion' => 'IdGestion']);
    }

    public function getCodigoEstado(): ActiveQuery
    {
        return $this->hasOne(Estado::class, ['CodigoEstado' => 'CodigoEstado']);
    }

    public function getUsuario(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['IdUsuario' => 'IdUsuario']);
    }

    public function getOperaciones(): ActiveQuery
    {
        return $this->hasMany(Operacion::class, ['IdGestion' => 'IdGestion']);
    }
}