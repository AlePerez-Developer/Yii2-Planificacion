<?php

namespace app\modules\Planificacion\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use common\models\Estado;
use common\models\seguridad\Usuario;

/**
 * This is the model class for table "pei.DireccionesAdministrativas".
 *
 * @property string $IdDa
 * @property string $Da
 * @property string $Descripcion
 * @property int $UnidadCentral
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 * @property UnidadEjecutora[] $unidadesEjecutoras
 * @property ObjetivoEspecifico[] $objetivosEspecificos
 */
class Da extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'pei.DireccionesAdministrativas';
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['IdDa', 'IdUsuario'], 'string'],
            [['Da', 'Descripcion', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['UnidadCentral'], 'boolean'],
            [['UnidadCentral'], 'default', 'value' => 0],
            [['FechaHoraRegistro'], 'safe'],
            [['Da'], 'string', 'max' => 2],
            [['Descripcion'], 'string', 'max' => 500],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['Da'], 'validateUniqueActiva', 'skipOnError' => true],
            [['IdDa'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
        ];
    }

    /**
     * Válida que no exista otra DA activa con el mismo código.
     *
     * @param string $attribute
     * @used-by rules()
     * @noinspection PhpUnused
     */
    public function validateUniqueActiva(string $attribute): void
    {
        if ($this->CodigoEstado !== 'V') {
            return;
        }

        $id = $this->IdDa == null ? '00000000-0000-0000-0000-000000000000' : $this->IdDa;

        $exists = self::find()
            ->where([
                'Da' => $this->Da,
                'CodigoEstado' => 'V',
            ])
            ->andWhere(['<>', 'IdDa', $id])
            ->exists();

        if ($exists) {
            $this->addError($attribute, 'La unidad ya existe');
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'IdDa' => 'Id Da',
            'Da' => 'Da',
            'Descripcion' => 'Descripcion',
            'UnidadCentral' => 'Unidad Central',
            'CodigoEstado' => 'Codigo Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuario' => 'Id Usuario',
        ];
    }

    /**
     * Busca una DA por id, excluyendo eliminados.
     */
    public static function listOne(string $id): ?Da
    {
        return self::find()
            ->where(['IdDa' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    /**
     * Obtiene todas las DAs no eliminadas.
     */
    public static function listAll(string $search = '%%'): ActiveQuery
    {
        return self::find()
            ->select([
                'IdDa',
                'Da',
                'Descripcion',
                'UnidadCentral',
                'CodigoEstado',
                'IdUsuario',
            ])
            ->where(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['like', 'Descripcion', $search, false])
            ->orderBy(['Da' => SORT_ASC]);
    }

    /**
     * @param string $id
     * return string
     */
    public static function getDa(string $id): string
    {
        return self::find()
            ->where(['IdDa' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->select('Da')
            ->scalar() ?? '';
    }

    /**
     * Alterna el estado del modelo V/C, o lo fija si se envía un código válido.
     */
    public function cambiarEstado(?string $codigoEstado = null): void
    {
        if ($codigoEstado === Estado::ESTADO_VIGENTE || $codigoEstado === Estado::ESTADO_CADUCO) {
            $this->CodigoEstado = $codigoEstado;
            return;
        }

        $this->CodigoEstado = $this->CodigoEstado == Estado::ESTADO_VIGENTE
            ? Estado::ESTADO_CADUCO
            : Estado::ESTADO_VIGENTE;
    }

    /**
     * realiza el soft delete de un registro.
     */
    public function eliminar(): void
    {
        $this->CodigoEstado = Estado::ESTADO_ELIMINADO;
    }

    /**
     * Gets a query for [[CodigoEstado]].
     */
    public function getCodigoEstado(): ActiveQuery
    {
        return $this->hasOne(Estado::class, ['CodigoEstado' => 'CodigoEstado']);
    }

    /**
     * Gets a query for [[IdUsuario]].
     */
    public function getUsuario(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['IdUsuario' => 'IdUsuario']);
    }

    /**
     * Gets a query for [[UnidadesEjecutoras]].
     */
    public function getUnidadesEjecutoras(): ActiveQuery
    {
        return $this->hasMany(UnidadEjecutora::class, ['IdDa' => 'IdDa']);
    }

    /**
     * Gets a query for [[ObjetivosEspecificos]].
     */
    public function getObjetivosEspecificos(): ActiveQuery
    {
        return $this->hasMany(ObjetivoEspecifico::class, ['IdDa' => 'IdDa']);
    }
}