<?php

namespace common\models\seguridad;

use app\modules\Planificacion\models\PlanEstrategicoInstitucionalGestion;
use app\modules\Planificacion\models\UnidadEjecutora;
use common\models\Estado;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "seguridad.UsuarioModuloGestionEstadoPoaUnidad".
 *
 * @property string $IdRelacion
 * @property string $IdUsuario
 * @property string $IdModulo
 * @property string $IdGestion
 * @property string $IdEstadoPoa
 * @property string $IdUe
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuarioRegistro
 *
 * @property Usuario $usuario
 * @property Modulo $modulo
 * @property PlanEstrategicoInstitucionalGestion $gestion
 * @property EstadosPoa $estadoPoa
 * @property UnidadEjecutora $unidadEjecutora
 * @property Estado $codigoEstado
 * @property Usuario $usuarioRegistro
 */
class UsuarioModuloGestionEstadoPoaUnidad extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'seguridad.UsuarioModuloGestionEstadoPoaUnidad';
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['IdRelacion', 'IdUsuario', 'IdModulo', 'IdGestion', 'IdEstadoPoa', 'IdUe', 'IdUsuarioRegistro'], 'string', 'max' => 36],
            [['IdUsuario', 'IdModulo', 'IdGestion', 'IdEstadoPoa', 'IdUe', 'CodigoEstado', 'IdUsuarioRegistro'], 'required'],
            [['FechaHoraRegistro'], 'safe'],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdRelacion'], 'unique'],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
            [['IdModulo'], 'exist', 'skipOnError' => true, 'targetClass' => Modulo::class, 'targetAttribute' => ['IdModulo' => 'IdModulo']],
            [['IdGestion'], 'exist', 'skipOnError' => true, 'targetClass' => PlanEstrategicoInstitucionalGestion::class, 'targetAttribute' => ['IdGestion' => 'IdGestion']],
            [['IdEstadoPoa'], 'exist', 'skipOnError' => true, 'targetClass' => EstadosPoa::class, 'targetAttribute' => ['IdEstadoPoa' => 'IdEstadoPoa']],
            [['IdUe'], 'exist', 'skipOnError' => true, 'targetClass' => UnidadEjecutora::class, 'targetAttribute' => ['IdUe' => 'IdUe']],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuarioRegistro'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuarioRegistro' => 'IdUsuario']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'IdRelacion' => 'Id Relación',
            'IdUsuario' => 'Usuario',
            'IdModulo' => 'Módulo',
            'IdGestion' => 'Gestión',
            'IdEstadoPoa' => 'Estado POA',
            'IdUe' => 'Unidad Ejecutora',
            'CodigoEstado' => 'Código Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuarioRegistro' => 'Usuario Registro',
        ];
    }

    public static function listOne(string $id): ?self
    {
        return self::find()
            ->where(['IdRelacion' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    public static function listAll(): ActiveQuery
    {
        return self::find()
            ->where(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO]);
    }

    public function cambiarEstado(?string $codigoEstado = null): void
    {
        if ($codigoEstado === Estado::ESTADO_VIGENTE || $codigoEstado === Estado::ESTADO_CADUCO) {
            $this->CodigoEstado = $codigoEstado;
            return;
        }

        $this->CodigoEstado = $this->CodigoEstado === Estado::ESTADO_VIGENTE
            ? Estado::ESTADO_CADUCO
            : Estado::ESTADO_VIGENTE;
    }

    public function eliminar(): void
    {
        $this->CodigoEstado = Estado::ESTADO_ELIMINADO;
    }

    public function getUsuario(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['IdUsuario' => 'IdUsuario']);
    }

    public function getModulo(): ActiveQuery
    {
        return $this->hasOne(Modulo::class, ['IdModulo' => 'IdModulo']);
    }

    public function getGestion(): ActiveQuery
    {
        return $this->hasOne(PlanEstrategicoInstitucionalGestion::class, ['IdGestion' => 'IdGestion']);
    }

    public function getEstadoPoa(): ActiveQuery
    {
        return $this->hasOne(EstadosPoa::class, ['IdEstadoPoa' => 'IdEstadoPoa']);
    }

    public function getUnidadEjecutora(): ActiveQuery
    {
        return $this->hasOne(UnidadEjecutora::class, ['IdUe' => 'IdUe']);
    }

    public function getCodigoEstado(): ActiveQuery
    {
        return $this->hasOne(Estado::class, ['CodigoEstado' => 'CodigoEstado']);
    }

    public function getUsuarioRegistro(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['IdUsuario' => 'IdUsuarioRegistro']);
    }
}
