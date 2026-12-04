<?php

namespace app\modules\Planificacion\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use common\models\Estado;
use common\models\seguridad\Usuario;

/**
 * Modelo para la tabla "pei.PlanesEstrategicosInstitucionales".
 *
 * @property string $IdPei
 * @property string $Descripcion
 * @property string $FechaAprobacion
 * @property int $GestionInicio
 * @property int $GestionFin
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property ObjetivoEstrategico[] $objetivosEstrategicos
 * @property AreaEstrategica[] $areasEstrategicas
 * @property PlanEstrategicoInstitucionalGestion[] $gestiones
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 */
class PlanEstrategicoInstitucional extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'pei.PlanesEstrategicosInstitucionales';
    }

    public function rules(): array
    {
        return [
            [['FechaAprobacion', 'GestionInicio', 'GestionFin', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['GestionInicio', 'GestionFin'], 'integer'],
            [['IdPei', 'IdUsuario'], 'string'],
            [['FechaHoraRegistro', 'FechaAprobacion'], 'safe'],
            [['IdPei', 'IdUsuario'], 'string', 'max' => 36],
            [['Descripcion'], 'string', 'max' => 500],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdPei'], 'unique'],
            [['GestionInicio'], 'validateUniqueInicio', 'skipOnError' => true],
            [['GestionFin'], 'validateUniqueFin', 'skipOnError' => true],
            [['GestionInicio'], 'number', 'min' => 2000, 'tooSmall' => 'la Gestion de inicio debe ser mayor al año 2000'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
        ];
    }

    /**
     * Válida que la gestion de inicio sea unica en los registros vigentes.
     *
     * @used-by rules()
     * @noinspection PhpUnused
     */
    public function validateUniqueInicio(string $attribute): void
    {
        if ($this->CodigoEstado !== 'V') {
            return;
        }

        $id = $this->IdPei == null ? '00000000-0000-0000-0000-000000000000' : $this->IdPei;

        $exists = self::find()
            ->where([
                'GestionInicio' => $this->GestionInicio,
                'CodigoEstado' => 'V',
            ])
            ->andWhere(['<>', 'IdPei', $id])
            ->exists();

        if ($exists) {
            $this->addError($attribute, 'Gestion inicio debe ser unico');
        }
    }

    /**
     * Válida que la gestion de fin sea unica en los registros vigentes.
     *
     * @used-by rules()
     * @noinspection PhpUnused
     */
    public function validateUniqueFin(string $attribute): void
    {
        if ($this->CodigoEstado !== 'V') {
            return;
        }

        $id = $this->IdPei == null ? '00000000-0000-0000-0000-000000000000' : $this->IdPei;

        $exists = self::find()
            ->where([
                'GestionFin' => $this->GestionFin,
                'CodigoEstado' => 'V',
            ])
            ->andWhere(['<>', 'IdPei', $id])
            ->exists();

        if ($exists) {
            $this->addError($attribute, 'Gestion fin debe ser unico');
        }
    }

    public function attributeLabels(): array
    {
        return [
            'IdPei' => 'Identificador de pei',
            'Descripcion' => 'Descripcion pei',
            'FechaAprobacion' => 'Fecha Aprobacion',
            'GestionInicio' => 'Gestion Inicio',
            'GestionFin' => 'Gestion Fin',
            'CodigoEstado' => 'Codigo Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuario' => 'Id Usuario',
        ];
    }

    public static function listOne(string $id): ?self
    {
        return self::find()
            ->where(['IdPei' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    public static function listAll(): ActiveQuery
    {
        return self::find()
            ->select([
                'IdPei',
                'Descripcion',
                'FechaAprobacion',
                'GestionInicio',
                'GestionFin',
                'CodigoEstado',
                'IdUsuario',
            ])
            ->where(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->orderBy(['FechaHoraRegistro' => SORT_ASC]);
    }

    public function cambiarEstado(): void
    {
        $this->CodigoEstado = $this->CodigoEstado == Estado::ESTADO_VIGENTE
            ? Estado::ESTADO_CADUCO
            : Estado::ESTADO_VIGENTE;
    }

    public function eliminar(): void
    {
        $this->CodigoEstado = Estado::ESTADO_ELIMINADO;
    }

    public function getObjetivosEstrategicos(): ActiveQuery
    {
        return $this->hasMany(ObjetivoEstrategico::class, ['IdPei' => 'IdPei']);
    }

    /**
     * @noinspection PhpUnused
     */
    public function getAreasEstrategicas(): ActiveQuery
    {
        return $this->hasMany(AreaEstrategica::class, ['IdPei' => 'IdPei']);
    }

    /**
     * @noinspection PhpUnused
     */
    public function getGestiones(): ActiveQuery
    {
        return $this->hasMany(PlanEstrategicoInstitucionalGestion::class, ['IdPei' => 'IdPei']);
    }

    public function getCodigoEstado(): ActiveQuery
    {
        return $this->hasOne(Estado::class, ['CodigoEstado' => 'CodigoEstado']);
    }

    public function getUsuario(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['IdUsuario' => 'IdUsuario']);
    }
}