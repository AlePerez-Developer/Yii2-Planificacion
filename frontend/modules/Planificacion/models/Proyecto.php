<?php

namespace app\modules\Planificacion\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use common\models\Estado;
use common\models\seguridad\Usuario;

/**
 * This is the model class for table "Proyectos".
 *
 * @property string $IdProyecto
 * @property int $Tipo
 * @property string $Codigo
 * @property string $Descripcion
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 * @property LlavePresupuestaria[] $llavesPresupuestarias
 */
class Proyecto extends ActiveRecord
{
    public const TIPO_FUNCIONAMIENTO = 0;
    public const TIPO_INVERSION = 1;

    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'pei.Proyectos';
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['Codigo', 'Descripcion', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['Tipo'], 'default', 'value' => self::TIPO_FUNCIONAMIENTO],
            [['Tipo'], 'integer'],
            [['Tipo'], 'in', 'range' => [self::TIPO_FUNCIONAMIENTO, self::TIPO_INVERSION]],
            [['IdProyecto', 'IdUsuario'], 'string'],
            [['Codigo'], 'string', 'min' => 4, 'max' => 20],
            [['Codigo'], 'match', 'pattern' => '/^\d+$/', 'message' => 'El código solo puede contener números.'],
            [['Descripcion'], 'string', 'max' => 500],
            [['FechaHoraRegistro'], 'safe'],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['Codigo'], 'validateUniqueActiva', 'skipOnError' => true],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
        ];
    }

    /**
     * Valida que no exista otro proyecto vigente con el mismo código.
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

        $id = $this->IdProyecto == null ? '00000000-0000-0000-0000-000000000000' : $this->IdProyecto;

        $exists = self::find()
            ->where([
                'Codigo' => $this->Codigo,
                'CodigoEstado' => 'V',
            ])
            ->andWhere(['<>', 'IdProyecto', $id])
            ->exists();

        if ($exists) {
            $this->addError($attribute, 'El código de proyecto ya existe');
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'IdProyecto' => 'Id Proyecto',
            'Tipo' => 'Tipo',
            'Codigo' => 'Codigo',
            'Descripcion' => 'Descripcion',
            'CodigoEstado' => 'Codigo Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuario' => 'Id Usuario',
        ];
    }

    public static function etiquetaTipo(mixed $tipo): string
    {
        return (int)$tipo === self::TIPO_INVERSION ? 'Inversión' : 'Funcionamiento';
    }

    /**
     * Busca un proyecto específico por id, excluyendo eliminados
     *
     * @param string $id
     * @return Proyecto|null
     */
    public static function listOne(string $id): ?Proyecto
    {
        return self::find()
            ->where(['IdProyecto' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    /**
     * Obtiene todos los proyectos activos (no eliminados)
     *
     * @param string $search
     * @return ActiveQuery
     */
    public static function listAll(string $search = '%%'): ActiveQuery
    {
        return self::find()->alias('P')
            ->select([
                'P.IdProyecto',
                'P.Tipo',
                'P.Codigo',
                'P.Descripcion',
                'P.CodigoEstado',
                'P.IdUsuario',
            ])
            ->where(['!=', 'P.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['like', 'P.Descripcion', $search, false]);
    }

    /**
     * @param string $id
     * @return string
     */
    public static function getCodigo(string $id): string
    {
        return self::find()
            ->where(['IdProyecto' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->select('Codigo')
            ->scalar() ?? '';
    }

    /**
     * Alterna el estado del modelo V/C, o fuerza un estado si se envía.
     *
     * @param string|null $codigoEstado
     * @return void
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
     *
     * @return void
     */
    public function eliminar(): void
    {
        $this->CodigoEstado = Estado::ESTADO_ELIMINADO;
    }

    /**
     * Gets a query for [[LlavesPresupuestarias]].
     *
     * @return ActiveQuery
     */
    public function getLlavesPresupuestarias(): ActiveQuery
    {
        return $this->hasMany(LlavePresupuestaria::class, ['IdProyecto' => 'IdProyecto']);
    }

    /**
     * Gets a query for [[CodigoEstado]].
     *
     * @return ActiveQuery
     */
    public function getCodigoEstado(): ActiveQuery
    {
        return $this->hasOne(Estado::class, ['CodigoEstado' => 'CodigoEstado']);
    }

    /**
     * Gets a query for [[IdUsuario]].
     *
     * @return ActiveQuery
     */
    public function getUsuario(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['IdUsuario' => 'IdUsuario']);
    }
}
