<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use common\models\seguridad\Usuario;
use Yii;
use yii\db\ActiveRecord;
use yii\db\ActiveQuery;

/**
 * @property string $IdObjInstitucional
 * @property string $IdObjEstrategico
 * @property string $Codigo
 * @property string $Objetivo
 * @property string $IdGestion
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property ObjetivoEstrategico $objetivosEstrategicos
 * @property PlanEstrategicoInstitucionalGestion $planEstrategicoInstitucionalGestion
 * @property ObjetivoEspecifico[] $objetivosEspecificos
 */
class ObjetivoInstitucional extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'pei.ObjetivosInstitucionales';
    }

    public function rules(): array
    {
        return [
            [['IdObjEstrategico', 'Codigo', 'Objetivo', 'IdGestion', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['IdObjInstitucional', 'IdObjEstrategico', 'IdGestion', 'IdUsuario'], 'string', 'max' => 36],
            [['Codigo'], 'string', 'length' => 2],
            [['Codigo'], 'match', 'pattern' => '/^[0-9]{2}$/', 'message' => 'El código debe estar compuesto por exactamente dos números (ej. 01, 15, 99).'],
            [['Objetivo'], 'string', 'max' => 500],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['FechaHoraRegistro'], 'safe'],
            [['Codigo'], 'validateUniqueActiva', 'skipOnError' => true],
            [['IdObjInstitucional'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
            [['IdObjEstrategico'], 'exist', 'skipOnError' => true, 'targetClass' => ObjetivoEstrategico::class, 'targetAttribute' => ['IdObjEstrategico' => 'IdObjEstrategico']],
            [['IdGestion'], 'exist', 'skipOnError' => true, 'targetClass' => PlanEstrategicoInstitucionalGestion::class, 'targetAttribute' => ['IdGestion' => 'IdGestion']],
        ];
    }

    public function validateUniqueActiva(string $attribute): void
    {
        if ($this->CodigoEstado !== Estado::ESTADO_VIGENTE) {
            return;
        }

        $id = $this->IdObjInstitucional ?: '00000000-0000-0000-0000-000000000000';

        $exists = self::find()
            ->where([
                'Codigo' => $this->Codigo,
                'IdGestion' => $this->IdGestion,
                'IdObjEstrategico' => $this->IdObjEstrategico,
                'CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->andWhere(['<>', 'IdObjInstitucional', $id])
            ->exists();

        if ($exists) {
            $this->addError($attribute, 'El código de objetivo institucional ya existe.');
        }
    }

    public static function listOne(string $id): ?ObjetivoInstitucional
    {
        return self::findOne(['IdObjInstitucional' => $id, ['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO]]);
    }

    public static function listAll(): ActiveQuery
    {
        $contexto = Yii::$app->userContext->contexto();

        return self::find()->alias('Oi')
            ->select([
                'Oi.IdObjInstitucional',
                'Oi.IdObjEstrategico',
                "CONCAT(a.Codigo,p.Codigo,O.Codigo, '-', Oi.Codigo) AS Compuesto",
                'Oi.Codigo',
                'Oi.Objetivo',
                'Oi.IdGestion',
                'Oi.CodigoEstado',
                'Oi.IdUsuario',
            ])
            ->joinWith('objetivosEstrategicos O', true, 'INNER JOIN')
            ->joinWith('objetivosEstrategicos.areaEstrategica a', true, 'INNER JOIN')
            ->joinWith('objetivosEstrategicos.politicaEstrategica p', true, 'INNER JOIN')
            ->joinWith('peiGestion g', true, 'INNER JOIN')
            ->where(['<>', 'Oi.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'objetivosEstrategicos.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['Oi.IdGestion' => $contexto?->IdGestion])
            ->groupBy([
                'Oi.IdObjInstitucional', 'Oi.Codigo', 'Oi.Objetivo', 'Oi.IdGestion', 'Oi.CodigoEstado', 'Oi.IdUsuario',
                'Oi.IdObjEstrategico', 'O.Codigo', 'a.Codigo', 'p.Codigo',
            ]);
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

    public function getCodigoEstado(): ActiveQuery
    {
        return $this->hasOne(Estado::class, ['CodigoEstado' => 'CodigoEstado']);
    }

    public function getUsuario(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['IdUsuario' => 'IdUsuario']);
    }

    /** @noinspection PhpUnused */
    public function getCodigoUsuario(): ActiveQuery
    {
        return $this->getUsuario();
    }

    public function getObjetivosEstrategicos(): ActiveQuery
    {
        return $this->hasOne(ObjetivoEstrategico::class, ['IdObjEstrategico' => 'IdObjEstrategico']);
    }

    public function getPlanEstrategicoInstitucionalGestion(): ActiveQuery
    {
        return $this->hasOne(PlanEstrategicoInstitucionalGestion::class, ['IdGestion' => 'IdGestion']);
    }

    /** @noinspection PhpUnused */
    public function getPeiGestion(): ActiveQuery
    {
        return $this->getPlanEstrategicoInstitucionalGestion();
    }

    public function getObjetivosEspecificos(): ActiveQuery
    {
        return $this->hasMany(ObjetivoEspecifico::class, ['IdObjInstitucional' => 'IdObjInstitucional']);
    }
}