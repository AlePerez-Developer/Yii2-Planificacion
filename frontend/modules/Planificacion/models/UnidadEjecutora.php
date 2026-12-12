<?php

namespace app\modules\Planificacion\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use common\models\Estado;
use common\models\seguridad\Usuario;
use yii\db\Expression;

/**
 * This is the model class for table "pei.UnidadesEjecutoras".
 *
 * @property string $IdUe
 * @property string $IdDa
 * @property string $Ue
 * @property string $Descripcion
 * @property bool $Organizacional
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 * @property Da $da
 * @property LlavePresupuestaria[] $llavesPresupuestarias
 */
class UnidadEjecutora extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'pei.UnidadesEjecutoras';
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['IdUe', 'IdDa', 'IdUsuario'], 'string', 'max' => 36],
            [['IdDa', 'Ue', 'Descripcion', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['Organizacional'], 'boolean'],
            [['Organizacional'], 'default', 'value' => 0],
            [['Ue'], 'validateUniqueActiva', 'skipOnError' => true],
            [['FechaHoraRegistro'], 'safe'],
            [['Ue'], 'string', 'max' => 3],
            [['Ue'], 'match', 'pattern' => '/^\d{3}$/', 'message' => 'La Unidad Ejecutora debe contener exactamente 3 dígitos numéricos.'],
            [['Descripcion'], 'string', 'max' => 500],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdUe'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
            [['IdDa'], 'exist', 'skipOnError' => true, 'targetClass' => Da::class, 'targetAttribute' => ['IdDa' => 'IdDa']],
        ];
    }

    /**
     * Válida que no exista otra Ue activa con el mismo IdDa
     *
     * @param string $attribute
     * @used-by      rules()
     * @noinspection PhpUnused
     */
    public function validateUniqueActiva(string $attribute): void
    {
        if ($this->CodigoEstado !== 'V') {
            return;
        }

        $id = $this->IdUe == null ? '00000000-0000-0000-0000-000000000000' : $this->IdUe;

        $exists = self::find()
            ->where([
                'Ue' => $this->Ue,
                'IdDa' => $this->IdDa,
                'CodigoEstado' => 'V',
            ])
            ->andWhere(['<>', 'IdUe', $id])
            ->exists();

        if ($exists) {
            $this->addError($attribute, 'La Ue ya existe en la Da');
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'IdUe' => 'Id Ue',
            'IdDa' => 'Id Da',
            'Ue' => 'Ue',
            'Descripcion' => 'Descripcion',
            'Organizacional' => 'Organizacional',
            'CodigoEstado' => 'Codigo Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuario' => 'Id Usuario',
        ];
    }

    /**
     * Busca una UE por id, excluyendo eliminados.
     */
    public static function listOne(string $id): ?UnidadEjecutora
    {
        return self::find()
            ->where(['IdUe' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    /**
     * Obtiene todas las unidades ejecutoras activas (no eliminadas)
     */
    public static function listAll(string $search = ""): ActiveQuery
    {
        return self::find()->alias('u')
            ->select([
                'u.IdUe',
                'd.IdDa',
                'u.Ue',
                'u.Descripcion',
                'u.Organizacional',
                'u.CodigoEstado',
                'u.IdUsuario',
                'd.Da',
                new Expression("CONCAT(d.Da, '-', u.Ue) AS [[Compuesto]]"),
            ])
            ->joinWith('da d', true, 'INNER JOIN')
            ->where(['!=', 'u.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andFilterWhere(['like', 'u.Descripcion', $search, false])
            ->groupBy([
                'u.IdUe',
                'd.IdDa',
                'd.Da',
                'u.Ue',
                'u.Descripcion',
                'u.Organizacional',
                'u.CodigoEstado',
                'u.IdUsuario',
            ])
            ->orderBy([
                'd.Da' => SORT_ASC,
                'u.Ue' => SORT_ASC,
            ]);
    }

    public function esUnidadPadre(): bool
    {
        return $this->Ue === '000';
    }

    public function usaIngresosGlobales(): bool
    {
        $codigoDa = (string)($this->da->Da ?? '');
        return (int)$codigoDa >= 4;
    }

    public static function hijasVigentes(string $idDa): array
    {
        return self::find()
            ->where([
                'IdDa' => $idDa,
                'CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->andWhere(['<>', 'Ue', '000'])
            ->orderBy(['Ue' => SORT_ASC])
            ->all();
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

    public function getLlavesPresupuestarias(): ActiveQuery
    {
        return $this->hasMany(LlavePresupuestaria::class, ['IdUe' => 'IdUe']);
    }
}