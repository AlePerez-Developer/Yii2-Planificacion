<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use common\models\seguridad\Usuario;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Modelo para pei.Asignaciones_Indicadores_Direcciones_Administrativas.
 *
 * @property string $IdAsignacion
 * @property string $IdIndicador
 * @property string $IdGestion
 * @property string $IdDa
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 * @property Da $da
 * @property Indicador $indicador
 * @property PlanEstrategicoInstitucionalGestion $gestion
 */
class AsignacionIndicadorDireccionAdministrativa extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'pei.Asignaciones_Indicadores_Direcciones_Administrativas';
    }

    public function rules(): array
    {
        return [
            [['IdAsignacion', 'IdIndicador', 'IdGestion', 'IdDa', 'IdUsuario'], 'string', 'max' => 36],
            [['IdIndicador', 'IdGestion', 'IdDa', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['FechaHoraRegistro'], 'safe'],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdAsignacion'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdIndicador'], 'exist', 'skipOnError' => true, 'targetClass' => Indicador::class, 'targetAttribute' => ['IdIndicador' => 'IdIndicador']],
            [['IdGestion'], 'exist', 'skipOnError' => true, 'targetClass' => PlanEstrategicoInstitucionalGestion::class, 'targetAttribute' => ['IdGestion' => 'IdGestion']],
            [['IdDa'], 'exist', 'skipOnError' => true, 'targetClass' => Da::class, 'targetAttribute' => ['IdDa' => 'IdDa']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'IdAsignacion' => 'Id Asignación',
            'IdIndicador' => 'Id Indicador',
            'IdGestion' => 'Id Gestión',
            'IdDa' => 'Id DA',
            'CodigoEstado' => 'Codigo Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuario' => 'Id Usuario',
        ];
    }

    public static function listOne(string $idIndicador, string $idDa, string $idGestion): ?self
    {
        return self::find()
            ->where([
                'IdIndicador' => $idIndicador,
                'IdDa' => $idDa,
                'IdGestion' => $idGestion,
            ])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    public static function findByIndicadorDaGestion(string $idIndicador, string $idDa, string $idGestion): ?self
    {
        return self::findOne([
            'IdIndicador' => $idIndicador,
            'IdDa' => $idDa,
            'IdGestion' => $idGestion,
        ]);
    }

    public function eliminar(): void
    {
        $this->CodigoEstado = Estado::ESTADO_ELIMINADO;
    }

    public function restaurar(): void
    {
        $this->CodigoEstado = Estado::ESTADO_VIGENTE;
    }

    public function getCodigoEstado(): ActiveQuery
    {
        return $this->hasOne(Estado::class, ['CodigoEstado' => 'CodigoEstado']);
    }

    public function getUsuario(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['IdUsuario' => 'IdUsuario']);
    }

    public function getDa(): ActiveQuery
    {
        return $this->hasOne(Da::class, ['IdDa' => 'IdDa']);
    }

    public function getIndicador(): ActiveQuery
    {
        return $this->hasOne(Indicador::class, ['IdIndicador' => 'IdIndicador']);
    }

    public function getGestion(): ActiveQuery
    {
        return $this->hasOne(PlanEstrategicoInstitucionalGestion::class, ['IdGestion' => 'IdGestion']);
    }
}