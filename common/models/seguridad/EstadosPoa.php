<?php

namespace common\models\seguridad;

use app\modules\Planificacion\models\Operacion;
use common\models\Estado;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "seguridad.EstadosPoa".
 *
 * @property string $IdEstadoPoa
 * @property string $Codigo
 * @property string $Descripcion
 * @property int $EtapaPredeterminada
 * @property int $Orden
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property Usuario $idUsuario
 * @property Usuario $usuario
 * @property Estado $codigoEstado
 * @property UsuarioContextoActivo[] $usuarioContextoActivos
 * @property UsuarioUnidadGestionEstado[] $usuarioUnidadGestionEstados
 * @property UsuarioUnidadMenuPermiso[] $usuarioUnidadMenuPermisos
 * @property UsuarioModuloGestionEstadoPoaUnidad[] $usuarioModuloGestionEstadoPoaUnidades
 */
class EstadosPoa extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'seguridad.EstadosPoa';
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['IdEstadoPoa', 'IdUsuario'], 'string', 'max' => 36],
            [['Codigo', 'Descripcion', 'EtapaPredeterminada', 'Orden', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['EtapaPredeterminada', 'Orden'], 'integer'],
            [['EtapaPredeterminada'], 'in', 'range' => [0, 1]],
            [['FechaHoraRegistro'], 'safe'],
            [['Codigo'], 'string', 'max' => 10],
            [['Descripcion'], 'string', 'max' => 500],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdEstadoPoa'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'IdEstadoPoa' => 'Id Estado POA',
            'Codigo' => 'Código',
            'Descripcion' => 'Descripción',
            'EtapaPredeterminada' => 'Etapa Predeterminada',
            'Orden' => 'Orden',
            'CodigoEstado' => 'Código Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuario' => 'Id Usuario',
        ];
    }

    public static function listOne(string $id): ?self
    {
        return self::find()
            ->where(['IdEstadoPoa' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    public static function listAll(): ActiveQuery
    {
        return self::find()
            ->where(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->orderBy(['Orden' => SORT_ASC, 'Codigo' => SORT_ASC]);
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

    public function getUsuarioContextoActivos(): ActiveQuery
    {
        return $this->hasMany(UsuarioContextoActivo::class, ['IdEstadoPoa' => 'IdEstadoPoa']);
    }

    public function getUsuarioUnidadGestionEstados(): ActiveQuery
    {
        return $this->hasMany(UsuarioUnidadGestionEstado::class, ['IdEstadoPoa' => 'IdEstadoPoa']);
    }

    public function getUsuarioUnidadMenuPermisos(): ActiveQuery
    {
        return $this->hasMany(UsuarioUnidadMenuPermiso::class, ['IdEstadoPoa' => 'IdEstadoPoa']);
    }

    public function getUsuarioModuloGestionEstadoPoaUnidades(): ActiveQuery
    {
        return $this->hasMany(UsuarioModuloGestionEstadoPoaUnidad::class, ['IdEstadoPoa' => 'IdEstadoPoa']);
    }

    public function getIdUsuario(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['IdUsuario' => 'IdUsuario']);
    }

    public function getUsuario(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['IdUsuario' => 'IdUsuario']);
    }

    public function getCodigoEstado(): ActiveQuery
    {
        return $this->hasOne(Estado::class, ['CodigoEstado' => 'CodigoEstado']);
    }

    public function getOperaciones(): ActiveQuery
    {
        return $this->hasMany(Operacion::class, ['IdEstadoPoa' => 'IdEstadoPoa']);
    }
}
