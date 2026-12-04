<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use common\models\seguridad\Usuario;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Modelo para la tabla "pei.ObjetivosEstrategicos".
 *
 * @property string $IdObjEstrategico
 * @property string $IdPei
 * @property string $IdPoliticaEstrategica
 * @property int $Codigo
 * @property string $Objetivo
 * @property string $Producto
 * @property string $Indicador_Descripcion
 * @property string $Indicador_Formula
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property PoliticaEstrategica $politicaEstrategica
 * @property AreaEstrategica $areaEstrategica
 * @property PlanEstrategicoInstitucional $pei
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 * @property ObjetivoInstitucional[] $objetivosInstitucionales
 * @property IndicadorEstrategico[] $indicadoresEstrategicos
 */
class ObjetivoEstrategico extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'pei.ObjetivosEstrategicos';
    }

    public function rules(): array
    {
        return [
            [['IdObjEstrategico', 'IdPei', 'IdPoliticaEstrategica', 'IdUsuario'], 'string'],
            [['IdPoliticaEstrategica', 'Codigo', 'Objetivo', 'Producto', 'Indicador_Descripcion', 'Indicador_Formula', 'IdPei', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['FechaHoraRegistro'], 'safe'],
            [['Codigo'], 'integer', 'min' => 1],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['Objetivo', 'Producto', 'Indicador_Descripcion', 'Indicador_Formula'], 'string', 'max' => 500],
            [['Codigo'], 'validateUniqueActiva', 'skipOnError' => true],
            [['IdObjEstrategico'], 'unique'],
            [['IdPoliticaEstrategica'], 'exist', 'skipOnError' => true, 'targetClass' => PoliticaEstrategica::class, 'targetAttribute' => ['IdPoliticaEstrategica' => 'IdPoliticaEstrategica']],
            [['IdPei'], 'exist', 'skipOnError' => true, 'targetClass' => PlanEstrategicoInstitucional::class, 'targetAttribute' => ['IdPei' => 'IdPei']],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
        ];
    }

    /**
     * @param string $attribute
     * @used-by rules()
     * @noinspection PhpUnused
     */
    public function validateUniqueActiva(string $attribute): void
    {
        if ($this->CodigoEstado !== Estado::ESTADO_VIGENTE) {
            return;
        }

        $id = $this->IdObjEstrategico ?? '00000000-0000-0000-0000-000000000000';

        $exists = self::find()
            ->where([
                'Codigo' => $this->Codigo,
                'IdPei' => $this->IdPei,
                'IdPoliticaEstrategica' => $this->IdPoliticaEstrategica,
                'CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->andWhere(['<>', 'IdObjEstrategico', $id])
            ->exists();

        if ($exists) {
            $this->addError($attribute, 'El código de objetivo estratégico ya existe para el PEI y la política seleccionados.');
        }
    }

    public function attributeLabels(): array
    {
        return [
            'IdObjEstrategico' => 'Id Obj Estrategico',
            'IdPei' => 'Id Pei',
            'IdPoliticaEstrategica' => 'Id Politica Estrategica',
            'Codigo' => 'Codigo',
            'Objetivo' => 'Objetivo',
            'Producto' => 'Producto',
            'Indicador_Descripcion' => 'Indicador Descripcion',
            'Indicador_Formula' => 'Indicador Formula',
            'CodigoEstado' => 'Codigo Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuario' => 'Id Usuario',
        ];
    }

    public static function listOne(string $id): ?ObjetivoEstrategico
    {
        return self::find()
            ->where(['IdObjEstrategico' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    public static function listAll(string $search = ''): ActiveQuery
    {
        $query = self::find()->alias('O')
            ->select([
                'O.IdObjEstrategico',
                "CONCAT(Ae.Codigo, Pe.Codigo, O.Codigo) AS Compuesto",
                'O.Codigo',
                'O.Objetivo',
                'O.Producto',
                'O.Indicador_Descripcion',
                'O.Indicador_Formula',
                'O.CodigoEstado',
                'O.IdUsuario',
                'O.IdPei',
                'O.IdPoliticaEstrategica',
            ])
            ->joinWith([
                'pei P',
                'politicaEstrategica Pe' => function (ActiveQuery $q) {
                    $q->joinWith(['areaEstrategica Ae']);
                },
            ], true, 'INNER JOIN')
            ->where(['!=', 'O.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'P.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'Pe.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'Ae.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['O.IdPei' => Yii::$app->contexto->getPei()]);

        if ($search !== '') {
            $query->andWhere([
                'or',
                ['like', "CONCAT(Ae.Codigo, Pe.Codigo, O.Codigo)", $search],
                ['like', 'O.Objetivo', $search],
            ]);
        }

        return $query;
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

    public function getObjetivosInstitucionales(): ActiveQuery
    {
        return $this->hasMany(ObjetivoInstitucional::class, ['IdObjEstrategico' => 'IdObjEstrategico']);
    }

    public function getIndicadoresEstrategicos(): ActiveQuery
    {
        return $this->hasMany(IndicadorEstrategico::class, ['IdObjEstrategico' => 'IdObjEstrategico']);
    }

    public function getPei(): ActiveQuery
    {
        return $this->hasOne(PlanEstrategicoInstitucional::class, ['IdPei' => 'IdPei']);
    }

    public function getPoliticaEstrategica(): ActiveQuery
    {
        return $this->hasOne(PoliticaEstrategica::class, ['IdPoliticaEstrategica' => 'IdPoliticaEstrategica']);
    }

    /** Área estratégica vía política (no hay IdAreaEstrategica en la tabla). */
    public function getAreaEstrategica(): ActiveQuery
    {
        return $this->hasOne(AreaEstrategica::class, ['IdAreaEstrategica' => 'IdAreaEstrategica'])
            ->via('politicaEstrategica');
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