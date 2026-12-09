<?php

namespace common\models\seguridad;

use common\models\Estado;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "seguridad.RolMenuPermiso".
 *
 * @property string $IdRol
 * @property string $IdMenu
 * @property string $IdPermiso
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuarioRegistro
 *
 * @property Rol $rol
 * @property Menu $menu
 * @property Permiso $permiso
 * @property Estado $codigoEstado
 * @property Usuario $usuarioRegistro
 */
class RolMenuPermiso extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'seguridad.RolMenuPermiso';
    }

    /**
     * {@inheritdoc}
     */
    public static function primaryKey(): array
    {
        return ['IdRol', 'IdMenu', 'IdPermiso'];
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['IdRol', 'IdMenu', 'IdPermiso', 'IdUsuarioRegistro'], 'string', 'max' => 36],
            [['IdRol', 'IdMenu', 'IdPermiso', 'CodigoEstado', 'IdUsuarioRegistro'], 'required'],
            [['FechaHoraRegistro'], 'safe'],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdRol', 'IdMenu', 'IdPermiso'], 'unique', 'targetAttribute' => ['IdRol', 'IdMenu', 'IdPermiso']],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuarioRegistro'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuarioRegistro' => 'IdUsuario']],
            [['IdRol'], 'exist', 'skipOnError' => true, 'targetClass' => Rol::class, 'targetAttribute' => ['IdRol' => 'IdRol']],
            [['IdMenu'], 'exist', 'skipOnError' => true, 'targetClass' => Menu::class, 'targetAttribute' => ['IdMenu' => 'IdMenu']],
            [['IdPermiso'], 'exist', 'skipOnError' => true, 'targetClass' => Permiso::class, 'targetAttribute' => ['IdPermiso' => 'IdPermiso']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'IdRol' => 'Rol',
            'IdMenu' => 'Menú',
            'IdPermiso' => 'Permiso',
            'CodigoEstado' => 'Código Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuarioRegistro' => 'Usuario Registro',
        ];
    }

    public function getRol(): ActiveQuery
    {
        return $this->hasOne(Rol::class, ['IdRol' => 'IdRol']);
    }

    public function getMenu(): ActiveQuery
    {
        return $this->hasOne(Menu::class, ['IdMenu' => 'IdMenu']);
    }

    public function getPermiso(): ActiveQuery
    {
        return $this->hasOne(Permiso::class, ['IdPermiso' => 'IdPermiso']);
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
