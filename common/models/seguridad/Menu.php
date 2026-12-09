<?php

namespace common\models\seguridad;

use common\models\Estado;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "seguridad.Menus".
 *
 * @property string $IdMenu
 * @property string $IdModulo
 * @property string $Nombre
 * @property string|null $Ruta
 * @property string $Icono
 * @property string|null $CodigoPermiso
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property Modulo $idModulo
 * @property Modulo $modulo
 * @property Usuario $idUsuario
 * @property Usuario $usuario
 * @property Estado $codigoEstado
 * @property RolMenuPermiso[] $rolMenuPermisos
 * @property UsuarioUnidadMenuPermiso[] $usuarioUnidadMenuPermisos
 */
class Menu extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'seguridad.Menus';
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['IdMenu', 'IdModulo', 'IdUsuario'], 'string', 'max' => 36],
            [['IdModulo', 'Nombre', 'Icono', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['FechaHoraRegistro'], 'safe'],
            [['Nombre', 'Ruta'], 'string', 'max' => 500],
            [['Icono', 'CodigoPermiso'], 'string', 'max' => 50],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdMenu'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
            [['IdModulo'], 'exist', 'skipOnError' => true, 'targetClass' => Modulo::class, 'targetAttribute' => ['IdModulo' => 'IdModulo']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'IdMenu' => 'Id Menú',
            'IdModulo' => 'Módulo',
            'Nombre' => 'Nombre',
            'Ruta' => 'Ruta',
            'Icono' => 'Ícono',
            'CodigoPermiso' => 'Código Permiso',
            'CodigoEstado' => 'Código Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuario' => 'Id Usuario',
        ];
    }

    public static function listOne(string $id): ?self
    {
        return self::find()
            ->where(['IdMenu' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    public static function listAll(): ActiveQuery
    {
        return self::find()
            ->where(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->orderBy(['Nombre' => SORT_ASC]);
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

    public function getIdModulo(): ActiveQuery
    {
        return $this->hasOne(Modulo::class, ['IdModulo' => 'IdModulo']);
    }

    public function getModulo(): ActiveQuery
    {
        return $this->hasOne(Modulo::class, ['IdModulo' => 'IdModulo']);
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

    public function getRolMenuPermisos(): ActiveQuery
    {
        return $this->hasMany(RolMenuPermiso::class, ['IdMenu' => 'IdMenu']);
    }

    public function getUsuarioUnidadMenuPermisos(): ActiveQuery
    {
        return $this->hasMany(UsuarioUnidadMenuPermiso::class, ['IdMenu' => 'IdMenu']);
    }
}
