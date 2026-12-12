<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Modelo para pei.IndicadoresPresupuestarios (antes Indicadores POA).
 *
 * @property string $IdIndicador
 * @property string $IdObjInstitucional
 * @property string $IdGestion
 * @property int $Codigo
 * @property string $CodigoEstado
 *
 * @property Estado $codigoEstado
 * @property PlanEstrategicoInstitucionalGestion $gestion
 * @property Indicador $indicador
 * @property ObjetivoInstitucional $objetivoInstitucional
 */
class IndicadorPresupuestario extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'pei.IndicadoresPresupuestarios';
    }

    public function rules(): array
    {
        return [
            [['IdIndicador', 'IdObjInstitucional', 'IdGestion', 'Codigo', 'CodigoEstado'], 'required'],
            [['IdIndicador', 'IdObjInstitucional', 'IdGestion'], 'string', 'max' => 36],
            [['Codigo'], 'integer', 'min' => 0],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdIndicador'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdIndicador'], 'exist', 'skipOnError' => true, 'targetClass' => Indicador::class, 'targetAttribute' => ['IdIndicador' => 'IdIndicador']],
            [['IdObjInstitucional'], 'exist', 'skipOnError' => true, 'targetClass' => ObjetivoInstitucional::class, 'targetAttribute' => ['IdObjInstitucional' => 'IdObjInstitucional']],
            [['IdGestion'], 'exist', 'skipOnError' => true, 'targetClass' => PlanEstrategicoInstitucionalGestion::class, 'targetAttribute' => ['IdGestion' => 'IdGestion']],
        ];
    }

    public static function listOne(string $id, string $idGestion): ?self
    {
        return self::find()
            ->where([
                'IdIndicador' => $id,
                'IdGestion' => $idGestion,
            ])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->with('indicador')
            ->one();
    }

    public static function listOneArray(string $id, string $idGestion): ?array
    {
        $modelo = self::listOne($id, $idGestion);
        if (!$modelo || !$modelo->indicador) {
            return null;
        }

        $indicador = $modelo->indicador;

        return [
            'IdIndicador' => $modelo->IdIndicador,
            'IdObjInstitucional' => $modelo->IdObjInstitucional,
            'IdGestion' => $modelo->IdGestion,
            'IdTipoResultado' => $indicador->IdTipoResultado,
            'IdCategoriaIndicador' => $indicador->IdCategoriaIndicador,
            'IdUnidadIndicador' => $indicador->IdUnidadIndicador,
            'Codigo' => $modelo->Codigo,
            'Meta' => $indicador->Meta,
            'Descripcion' => $indicador->Descripcion,
            'LineaBase' => $indicador->LineaBase,
            'CodigoEstado' => $modelo->CodigoEstado,
        ];
    }

    public static function listAll(string $idGestion): ActiveQuery
    {
        return self::listAllForGestion($idGestion);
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

    public static function listAllForGestion(string $idGestion): ActiveQuery
    {
        return self::find()->alias('IP')
            ->joinWith([
                'indicador I',
                'objetivoInstitucional Oi',
            ])
            ->with([
                'indicador.unidadIndicador',
                'indicador.tipoResultado',
                'indicador.categoriaIndicador',
            ])
            ->where(['IP.IdGestion' => $idGestion])
            ->andWhere(['!=', 'IP.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'I.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'Oi.CodigoEstado', Estado::ESTADO_ELIMINADO]);
    }

    public static function listAllSimpleForGestion(string $idGestion): ActiveQuery
    {
        return self::find()->alias('IP')
            ->select([
                'I.IdIndicador',
                'IP.Codigo',
                'I.Meta',
                'I.Descripcion',
                'I.LineaBase',
                'IP.CodigoEstado',
                'I.IdUsuario',
            ])
            ->joinWith('indicador I', true, 'INNER JOIN')
            ->where(['IP.IdGestion' => $idGestion])
            ->andWhere(['!=', 'I.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'IP.CodigoEstado', Estado::ESTADO_ELIMINADO]);
    }

    public function getCodigoEstado(): ActiveQuery
    {
        return $this->hasOne(Estado::class, ['CodigoEstado' => 'CodigoEstado']);
    }

    public function getGestion(): ActiveQuery
    {
        return $this->hasOne(PlanEstrategicoInstitucionalGestion::class, ['IdGestion' => 'IdGestion']);
    }

    public function getIndicador(): ActiveQuery
    {
        return $this->hasOne(Indicador::class, ['IdIndicador' => 'IdIndicador']);
    }

    public function getObjetivoInstitucional(): ActiveQuery
    {
        return $this->hasOne(ObjetivoInstitucional::class, ['IdObjInstitucional' => 'IdObjInstitucional']);
    }
}