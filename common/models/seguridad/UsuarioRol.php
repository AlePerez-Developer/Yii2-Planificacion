<?php

namespace common\models\seguridad;

use common\models\Estado;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "seguridad.UsuarioRol".
 *
 * @property string $IdUsuario
 * @property string $IdRol
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuarioRegistro
 *
 * @property Usuario $usuario
 * @property Rol $rol
 * @property Estado $codigoEstado
 * @property Usuario $usuarioRegistro
 */
class UsuarioRol extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'seguridad.UsuarioRol';
    }

    /**
     * {@inheritdoc}
     */
    public static function primaryKey(): array
    {
        return ['IdUsuario', 'IdRol'];
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['IdUsuario', 'IdRol', 'IdUsuarioRegistro'], 'string', 'max' => 36],
            [['IdUsuario', 'IdRol', 'CodigoEstado', 'IdUsuarioRegistro'], 'required'],
            [['FechaHoraRegistro'], 'safe'],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdUsuario', 'IdRol'], 'unique', 'targetAttribute' => ['IdUsuario', 'IdRol']],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
            [['IdRol'], 'exist', 'skipOnError' => true, 'targetClass' => Rol::class, 'targetAttribute' => ['IdRol' => 'IdRol']],
            [['IdUsuarioRegistro'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuarioRegistro' => 'IdUsuario']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'IdUsuario' => 'Usuario',
            'IdRol' => 'Rol',
            'CodigoEstado' => 'Código Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuarioRegistro' => 'Usuario Registro',
        ];
    }

    public function getUsuario(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['IdUsuario' => 'IdUsuario']);
    }

    public function getRol(): ActiveQuery
    {
        return $this->hasOne(Rol::class, ['IdRol' => 'IdRol']);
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
