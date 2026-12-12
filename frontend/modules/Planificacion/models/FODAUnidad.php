<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use common\models\seguridad\Usuario;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "FODAUnidad".
 *
 * @property string $IdFoda
 * @property string $IdDa
 * @property string $IdGestion
 * @property string $Descripcion
 * @property string $Tipo
 * @property string $Incidencia
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 * @property Da $da
 * @property PlanEstrategicoInstitucionalGestion $gestion
 */
class FODAUnidad extends ActiveRecord
{
    public const TIPO_FORTALEZA = 'Fortaleza';
    public const TIPO_DEBILIDAD = 'Debilidad';
    public const TIPO_OPORTUNIDAD = 'Oportunidad';
    public const TIPO_AMENAZA = 'Amenaza';

    public const INCIDENCIA_ALTA = 'Alta';
    public const INCIDENCIA_MEDIA = 'Media';
    public const INCIDENCIA_BAJA = 'Baja';

    public static function tableName(): string
    {
        return 'FODAUnidad';
    }

    public static function tipos(): array
    {
        return [
            self::TIPO_FORTALEZA => self::TIPO_FORTALEZA,
            self::TIPO_OPORTUNIDAD => self::TIPO_OPORTUNIDAD,
            self::TIPO_DEBILIDAD => self::TIPO_DEBILIDAD,
            self::TIPO_AMENAZA => self::TIPO_AMENAZA,
        ];
    }

    public static function incidencias(): array
    {
        return [
            self::INCIDENCIA_ALTA => self::INCIDENCIA_ALTA,
            self::INCIDENCIA_BAJA => self::INCIDENCIA_BAJA,
            self::INCIDENCIA_MEDIA => self::INCIDENCIA_MEDIA,
        ];
    }

    public function rules(): array
    {
        return [
            [['IdDa', 'IdGestion', 'Descripcion', 'Tipo', 'Incidencia', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['IdFoda', 'IdDa', 'IdGestion', 'IdUsuario'], 'string', 'max' => 36],
            [['FechaHoraRegistro'], 'safe'],
            [['Descripcion'], 'string', 'max' => 500],
            [['Tipo', 'Incidencia'], 'string', 'max' => 50],
            [['Tipo'], 'in', 'range' => array_values(self::tipos())],
            [['Incidencia'], 'in', 'range' => array_values(self::incidencias())],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdFoda'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
            [['IdDa'], 'exist', 'skipOnError' => true, 'targetClass' => Da::class, 'targetAttribute' => ['IdDa' => 'IdDa']],
            [['IdGestion'], 'exist', 'skipOnError' => true, 'targetClass' => PlanEstrategicoInstitucionalGestion::class, 'targetAttribute' => ['IdGestion' => 'IdGestion']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'IdFoda' => 'Id Foda',
            'IdDa' => 'Id Da',
            'IdGestion' => 'Id Gestion',
            'Descripcion' => 'Descripcion',
            'Tipo' => 'Tipo',
            'Incidencia' => 'Incidencia',
            'CodigoEstado' => 'Codigo Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuario' => 'Id Usuario',
        ];
    }

    public static function listAll(string $idDa, string $idGestion): ActiveQuery
    {
        return self::find()->alias('F')
            ->where([
                'F.IdDa' => $idDa,
                'F.IdGestion' => $idGestion,
            ])
            ->andWhere(['<>', 'F.CodigoEstado', Estado::ESTADO_ELIMINADO]);
    }

    public function cambiarEstado(): void
    {
        $this->CodigoEstado = $this->CodigoEstado === Estado::ESTADO_VIGENTE
            ? Estado::ESTADO_CADUCO
            : Estado::ESTADO_VIGENTE;
    }

    public function eliminar(): void
    {
        $this->CodigoEstado = Estado::ESTADO_ELIMINADO;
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

    public function getGestion(): ActiveQuery
    {
        return $this->hasOne(PlanEstrategicoInstitucionalGestion::class, ['IdGestion' => 'IdGestion']);
    }
}
