<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use common\models\seguridad\Usuario;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Expression;

/**
 * Modelo para pei.Programaciones_Indicadores_Metas_Llaves.
 *
 * @property string $IdProgramacionMetaLLlave
 * @property string $IdProgramacionMetagestion
 * @property string $IdLlavePresupuestaria
 * @property int|null $Meta
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property ProgramacionIndicadorMetaGestion $programacionMetaGestion
 * @property ProgramacionIndicadorTrimestral $programacionTrimestral
 * @property LlavePresupuestaria $llavePresupuestaria
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 */
class ProgramacionIndicadorMetaLlave extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'pei.Programaciones_Indicadores_Metas_Llaves';
    }

    public function rules(): array
    {
        return [
            [['Meta'], 'default', 'value' => 0],
            [['IdProgramacionMetaLLlave', 'IdProgramacionMetagestion', 'IdLlavePresupuestaria', 'IdUsuario'], 'string', 'max' => 36],
            [['IdProgramacionMetagestion', 'IdLlavePresupuestaria', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['Meta'], 'integer', 'min' => 0],
            [['FechaHoraRegistro'], 'safe'],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdProgramacionMetaLLlave'], 'unique'],
            [['IdProgramacionMetagestion', 'IdLlavePresupuestaria'], 'unique', 'targetAttribute' => ['IdProgramacionMetagestion', 'IdLlavePresupuestaria']],
            [['IdLlavePresupuestaria'], 'exist', 'skipOnError' => true, 'targetClass' => LlavePresupuestaria::class, 'targetAttribute' => ['IdLlavePresupuestaria' => 'IdLlavePresupuestaria']],
            [['IdProgramacionMetagestion'], 'exist', 'skipOnError' => true, 'targetClass' => ProgramacionIndicadorMetaGestion::class, 'targetAttribute' => ['IdProgramacionMetagestion' => 'IdProgramacionMetagestion']],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'IdProgramacionMetaLLlave' => 'Id programación meta llave',
            'IdProgramacionMetagestion' => 'Programación meta gestión',
            'IdLlavePresupuestaria' => 'Llave presupuestaria',
            'Meta' => 'Meta',
            'CodigoEstado' => 'Estado',
            'FechaHoraRegistro' => 'Fecha registro',
            'IdUsuario' => 'Usuario',
        ];
    }

    public static function listOne(string $id): ?self
    {
        return self::findOne(['IdProgramacionMetaLLlave' => $id]);
    }

    /**
     * Listado por gestión PEI (programación anual por llave).
     */
    public static function listAllByGestion(): ActiveQuery
    {
        return self::find()->alias('P')
            ->select([
                'P.IdProgramacionMetaLLlave',
                'P.IdProgramacionMetaLLlave AS IdProgramacionIndicadorGestion',
                'L.Llave',
                'Descripcion' => new Expression("CONCAT(Ld.Da, '-', Lu.Ue, ' ', Lu.Descripcion)"),
                'Meta' => new Expression('ISNULL(P.Meta, 0)'),
                'G.IdGestion',
                'I.IdIndicador',
                'L.IdLlavePresupuestaria',
            ])
            ->innerJoin(['Mg' => ProgramacionIndicadorMetaGestion::tableName()], 'Mg.IdProgramacionMetagestion = P.IdProgramacionMetagestion')
            ->innerJoin(['G' => PlanEstrategicoInstitucionalGestion::tableName()], 'G.IdGestion = Mg.IdGestion')
            ->innerJoin(['I' => IndicadorEstrategico::tableName()], 'I.IdIndicador = Mg.IdIndicador')
            ->innerJoin(['L' => LlavePresupuestaria::tableName()], 'L.IdLlavePresupuestaria = P.IdLlavePresupuestaria')
            ->innerJoin(['Lu' => UnidadEjecutora::tableName()], 'Lu.IdUe = L.IdUe')
            ->innerJoin(['Ld' => Da::tableName()], 'Ld.IdDa = Lu.IdDa')
            ->innerJoin(['Lpy' => Proyecto::tableName()], 'Lpy.IdProyecto = L.IdProyecto')
            ->innerJoin(['La' => Actividad::tableName()], 'La.IdActividad = L.IdActividad')
            ->innerJoin(['Lpr' => Programa::tableName()], 'Lpr.IdPrograma = La.IdPrograma')
            ->where(['!=', 'P.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'G.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->groupBy([
                'P.IdProgramacionMetaLLlave',
                'P.Meta',
                'L.Llave',
                'Ld.Da',
                'Lu.Ue',
                'Lu.Descripcion',
                'G.IdGestion',
                'I.IdIndicador',
                'L.IdLlavePresupuestaria',
            ]);
    }

    public function getProgramacionMetaGestion(): ActiveQuery
    {
        return $this->hasOne(ProgramacionIndicadorMetaGestion::class, ['IdProgramacionMetagestion' => 'IdProgramacionMetagestion']);
    }

    public function getProgramacionTrimestral(): ActiveQuery
    {
        return $this->hasOne(ProgramacionIndicadorTrimestral::class, ['IdProgramacionMetaLLlave' => 'IdProgramacionMetaLLlave']);
    }

    public function getLlavePresupuestaria(): ActiveQuery
    {
        return $this->hasOne(LlavePresupuestaria::class, ['IdLlavePresupuestaria' => 'IdLlavePresupuestaria']);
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