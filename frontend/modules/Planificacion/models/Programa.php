<?php

namespace app\modules\Planificacion\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use common\models\Estado;
use common\models\seguridad\Usuario;

/**
 * This is the model class for table "pei.Programas".
 *
 * @property string $IdPrograma
 * @property string $Codigo
 * @property string $Descripcion
 * @property string $CodigoEstado
 * @property string|null $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 * @property Actividad[] $actividades
 * @property Proyecto[] $proyectos
 */
class Programa extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'pei.Programas';
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['IdPrograma', 'IdUsuario'], 'string'],
            [['Codigo', 'Descripcion', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['IdPrograma'], 'string', 'max' => 36],
            [['Codigo'], 'match', 'pattern' => '/^\d{3}$/', 'message' => 'Debe contener exactamente 3 dígitos (ej: 023).'],
            [['Descripcion'], 'string', 'max' => 500],
            [['FechaHoraRegistro'], 'safe'],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdPrograma'], 'unique'],
            [['Codigo'], 'validateUniqueActiva', 'skipOnError' => true],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
        ];
    }

    /**
     * Válida que no exista otro programa vigente con el mismo código.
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

        $id = $this->IdPrograma == null ? '00000000-0000-0000-0000-000000000000' : $this->IdPrograma;

        $exists = self::find()
            ->where([
                'Codigo' => $this->Codigo,
                'CodigoEstado' => 'V',
            ])
            ->andWhere(['<>', 'IdPrograma', $id])
            ->exists();

        if ($exists) {
            $this->addError($attribute, 'El Codigo  de Programa ya existe');
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'IdPrograma' => 'Id Programa',
            'Codigo' => 'Codigo',
            'Descripcion' => 'Descripcion',
            'CodigoEstado' => 'Codigo Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuario' => 'Id Usuario',
        ];
    }

    /**
     * Busca un programa por id, excluyendo eliminados.
     */
    public static function listOne(string $id): ?Programa
    {
        return self::find()
            ->where(['IdPrograma' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    /**
     * Obtiene todos los programas no eliminados.
     */
    public static function listAll(string $search = '%%'): ActiveQuery
    {
        return self::find()
            ->select([
                'IdPrograma',
                'Codigo',
                'Descripcion',
                'CodigoEstado',
                'IdUsuario',
            ])
            ->where(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['like', 'Descripcion', $search, false])
            ->orderBy(['Codigo' => SORT_ASC]);
    }

    /**
     * @param string $id
     * @return string
     */
    public static function getCodigo(string $id): string
    {
        return self::find()
            ->where(['IdPrograma' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->select('Codigo')
            ->scalar() ?? '';
    }

    /**
     * Alterna el estado del modelo V/C, o fuerza un estado si se envía.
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
     * Gets a query for [[Actividades]].
     */
    public function getActividades(): ActiveQuery
    {
        return $this->hasMany(Actividad::class, ['IdPrograma' => 'IdPrograma']);
    }

    /**
     * Gets a query for [[Proyectos]].
     */
    public function getProyectos(): ActiveQuery
    {
        return $this->hasMany(Proyecto::class, ['IdPrograma' => 'IdPrograma']);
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
}