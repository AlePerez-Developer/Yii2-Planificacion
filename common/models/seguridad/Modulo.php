<?php

namespace common\models\seguridad;

use common\models\Estado;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "seguridad.Modulos".
 *
 * @property string $IdModulo
 * @property string $Codigo
 * @property string $Nombre
 * @property string|null $RoutePrefix
 * @property string|null $DashboardRoute
 * @property string $Color
 * @property string $Icono
 * @property int $Orden
 * @property int $Visible
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property Usuario $idUsuario
 * @property Usuario $usuario
 * @property Estado $codigoEstado
 * @property Menu[] $menus
 * @property UsuarioContextoActivo[] $usuarioContextoActivos
 * @property UsuarioModulo[] $usuarioModulos
 * @property UsuarioModuloGestionEstadoPoaUnidad[] $usuarioModuloGestionEstadoPoaUnidades
 */
class Modulo extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'seguridad.Modulos';
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['IdModulo', 'IdUsuario'], 'string', 'max' => 36],
            [['Codigo', 'Nombre', 'Color', 'Icono', 'Orden', 'Visible', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['Orden', 'Visible'], 'integer'],
            [['Visible'], 'in', 'range' => [0, 1]],
            [['FechaHoraRegistro'], 'safe'],
            [['Codigo', 'Color', 'Icono'], 'string', 'max' => 50],
            [['Nombre', 'RoutePrefix', 'DashboardRoute'], 'string', 'max' => 500],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdModulo'], 'unique'],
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
            'IdModulo' => 'Id Módulo',
            'Codigo' => 'Código',
            'Nombre' => 'Nombre',
            'RoutePrefix' => 'Prefijo de Ruta',
            'DashboardRoute' => 'Ruta Dashboard',
            'Color' => 'Color',
            'Icono' => 'Ícono',
            'Orden' => 'Orden',
            'Visible' => 'Visible',
            'CodigoEstado' => 'Código Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuario' => 'Id Usuario',
        ];
    }

    public static function listOne(string $id): ?self
    {
        return self::find()
            ->where(['IdModulo' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    public static function listAll(): ActiveQuery
    {
        return self::find()
            ->where(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->orderBy(['Orden' => SORT_ASC, 'Nombre' => SORT_ASC]);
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

    public function getMenus(): ActiveQuery
    {
        return $this->hasMany(Menu::class, ['IdModulo' => 'IdModulo']);
    }

    public function getUsuarioContextoActivos(): ActiveQuery
    {
        return $this->hasMany(UsuarioContextoActivo::class, ['IdModulo' => 'IdModulo']);
    }

    public function getUsuarioModulos(): ActiveQuery
    {
        return $this->hasMany(UsuarioModulo::class, ['IdModulo' => 'IdModulo']);
    }

    public function getUsuarioModuloGestionEstadoPoaUnidades(): ActiveQuery
    {
        return $this->hasMany(UsuarioModuloGestionEstadoPoaUnidad::class, ['IdModulo' => 'IdModulo']);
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
}
