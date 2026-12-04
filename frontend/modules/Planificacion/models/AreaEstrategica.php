<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use common\models\seguridad\Usuario;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use Yii;

/**
 * Modelo para la tabla "pei.AreasEstrategicas".
 *
 * @property string $IdAreaEstrategica
 * @property string $IdPei
 * @property int $Codigo
 * @property string $Descripcion
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 * @property PlanEstrategicoInstitucional $planEstrategicoInstitucional
 * @property PoliticaEstrategica[] $politicasEstrategicas
 */
class AreaEstrategica extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'pei.AreasEstrategicas';
    }

    public function rules(): array
    {
        return [
            [['IdAreaEstrategica', 'IdPei', 'IdUsuario'], 'string'],
            [['IdPei', 'Codigo', 'Descripcion', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['Codigo'], 'integer', 'min' => 1, 'max' => 9],
            [['FechaHoraRegistro'], 'safe'],
            [['IdPei', 'IdAreaEstrategica', 'IdUsuario'], 'string', 'max' => 36],
            [['Descripcion'], 'string', 'max' => 500],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdAreaEstrategica'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
            [['IdPei'], 'exist', 'skipOnError' => true, 'targetClass' => PlanEstrategicoInstitucional::class, 'targetAttribute' => ['IdPei' => 'IdPei']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'IdAreaEstrategica' => 'Id Area Estrategica',
            'IdPei' => 'Id Pei',
            'Codigo' => 'Codigo',
            'Descripcion' => 'Descripcion',
            'CodigoEstado' => 'Codigo Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuario' => 'Id Usuario',
        ];
    }

    public static function listOne(string $id): ?AreaEstrategica
    {
        return self::find()
            ->where(['IdAreaEstrategica' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    public static function listAll(string $search = '%%'): ActiveQuery
    {
        return self::find()->alias('A')
            ->select([
                'A.IdAreaEstrategica',
                'P.IdPei',
                'A.Codigo',
                'A.Descripcion',
                'A.IdUsuario',
                'A.CodigoEstado',
            ])
            ->joinWith('planEstrategicoInstitucional P', true, 'INNER JOIN')
            ->where(['!=', 'A.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andwhere(['like', 'A.Descripcion', $search, false])
            ->andWhere(['!=', 'P.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['A.IdPei' => Yii::$app->contexto->getPei()])
            ->orderBy(['A.Codigo' => SORT_ASC]);
    }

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

    public function eliminar(): void
    {
        $this->CodigoEstado = Estado::ESTADO_ELIMINADO;
    }

    public function getPoliticasEstrategicas(): ActiveQuery
    {
        return $this->hasMany(PoliticaEstrategica::class, ['IdAreaEstrategica' => 'IdAreaEstrategica']);
    }

    public function getPlanEstrategicoInstitucional(): ActiveQuery
    {
        return $this->hasOne(PlanEstrategicoInstitucional::class, ['IdPei' => 'IdPei']);
    }

    /** @noinspection PhpUnused */
    public function getPei(): ActiveQuery
    {
        return $this->getPlanEstrategicoInstitucional();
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