<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use common\models\Usuario;
use common\models\seguridad\EstadosPoa;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Expression;

class Operacion extends ActiveRecord
{
    public const TIPO_FUNCIONAMIENTO = 'Funcionamiento';
    public const TIPO_INVERSION = 'Inversion';

    public static function tableName(): string
    {
        return 'Poa.Operaciones';
    }

    public function rules(): array
    {
        return [
            [['Descripcion'], 'default', 'value' => null],
            [[
                'Codigo',
                'IdObjEspecifico',
                'IdUnidadEjecutora',
                'IdGestion',
                'IdIndicador',
                'IdLlavePresupuestaria',
                'PrimerTrimestre',
                'SegundoTrimestre',
                'TercerTrimestre',
                'CuartoTrimestre',
                'TipoOperacion',
                'IdEstadoPoa',
                'CodigoEstado',
                'CodigoUsuario',
            ], 'required'],
            [['IdOperacion', 'IdObjEspecifico', 'IdUnidadEjecutora', 'IdGestion', 'IdIndicador', 'IdLlavePresupuestaria', 'IdEstadoPoa'], 'string', 'max' => 36],
            [['PrimerTrimestre', 'SegundoTrimestre', 'TercerTrimestre', 'CuartoTrimestre'], 'integer', 'min' => 0],
            [['PrimerTrimestre'], 'validateTotalTrimestral'],
            [['FechaHoraRegistro'], 'safe'],
            [['Codigo'], 'match', 'pattern' => '/^\d{2}$/', 'message' => 'El código debe tener exactamente dos dígitos.'],
            [['Descripcion'], 'string', 'max' => 300],
            [['TipoOperacion'], 'in', 'range' => [self::TIPO_FUNCIONAMIENTO, self::TIPO_INVERSION]],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['CodigoUsuario'], 'string', 'max' => 3],
            [['IdOperacion'], 'unique'],
            [['CodigoEstado'], 'exist', 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdIndicador'], 'exist', 'targetClass' => Indicador::class, 'targetAttribute' => ['IdIndicador' => 'IdIndicador']],
            [['CodigoUsuario'], 'exist', 'targetClass' => Usuario::class, 'targetAttribute' => ['CodigoUsuario' => 'CodigoUsuario']],
            [['IdObjEspecifico'], 'exist', 'targetClass' => ObjetivoEspecifico::class, 'targetAttribute' => ['IdObjEspecifico' => 'IdObjEspecifico']],
            [['IdUnidadEjecutora'], 'exist', 'targetClass' => UnidadEjecutora::class, 'targetAttribute' => ['IdUnidadEjecutora' => 'IdUnidadEjecutora']],
            [['IdGestion'], 'exist', 'targetClass' => PlanEstrategicoInstitucionalGestion::class, 'targetAttribute' => ['IdGestion' => 'IdGestion']],
            [['IdLlavePresupuestaria'], 'exist', 'targetClass' => LlavePresupuestaria::class, 'targetAttribute' => ['IdLlavePresupuestaria' => 'IdLlavePresupuestaria']],
            [['IdEstadoPoa'], 'exist', 'targetClass' => EstadosPoa::class, 'targetAttribute' => ['IdEstadoPoa' => 'IdEstadoPoa']],
        ];
    }

    public function validateTotalTrimestral(string $attribute): void
    {
        $total = (int)$this->PrimerTrimestre
            + (int)$this->SegundoTrimestre
            + (int)$this->TercerTrimestre
            + (int)$this->CuartoTrimestre;

        if ($total > 100) {
            $this->addError($attribute, 'La programación trimestral acumulada no puede superar 100.');
        }
    }

    public static function listAll(
        string $idUnidadEjecutora,
        string $idGestion,
        string $idEstadoPoa
    ): ActiveQuery {
        return self::find()->alias('O')
            ->select([
                'O.*',
                'ObjetivoCodigo' => 'OE.Codigo',
                'ObjetivoDescripcion' => 'OE.Objetivo',
                'IndicadorDescripcion' => 'I.Descripcion',
                'IndicadorCodigo' => new Expression('COALESCE(IP.Codigo, IE.Codigo)'),
                'IndicadorTipo' => new Expression(
                    "CASE WHEN IP.IdIndicador IS NOT NULL THEN 'POA' ELSE 'Estratégico' END"
                ),
                'Llave' => 'LP.Llave',
                'UnidadDescripcion' => 'Un.Descripcion',
                'ProgramaCodigo' => 'Pr.Codigo',
                'ProgramaDescripcion' => 'Pr.Descripcion',
                'ProyectoCodigo' => 'Py.Codigo',
                'ProyectoDescripcion' => 'Py.Descripcion',
                'ActividadCodigo' => 'Ac.Codigo',
                'ActividadDescripcion' => 'Ac.Descripcion',
            ])
            ->innerJoin(['OE' => ObjetivoEspecifico::tableName()], 'OE.IdObjEspecifico = O.IdObjEspecifico')
            ->innerJoin(['I' => Indicador::tableName()], 'I.IdIndicador = O.IdIndicador')
            ->leftJoin(['IP' => IndicadorPoa::tableName()], 'IP.IdIndicador = O.IdIndicador')
            ->leftJoin(['IE' => IndicadorEstrategico::tableName()], 'IE.IdIndicador = O.IdIndicador')
            ->innerJoin(['LP' => LlavePresupuestaria::tableName()], 'LP.IdLlavePresupuestaria = O.IdLlavePresupuestaria')
            ->innerJoin(['Un' => UnidadEjecutora::tableName()], 'Un.IdUnidadEjecutora = LP.IdUnidadEjecutora')
            ->innerJoin(['Py' => Proyecto::tableName()], 'Py.IdProyecto = LP.IdProyecto')
            ->innerJoin(['Pr' => Programa::tableName()], 'Pr.IdPrograma = Py.IdPrograma')
            ->innerJoin(['Ac' => Actividad::tableName()], 'Ac.IdActividad = LP.IdActividad')
            ->where([
                'O.IdUnidadEjecutora' => $idUnidadEjecutora,
                'O.IdGestion' => $idGestion,
                'O.IdEstadoPoa' => $idEstadoPoa,
            ])
            ->andWhere(['<>', 'O.CodigoEstado', Estado::ESTADO_ELIMINADO]);
    }

    public function cambiarEstado(): void
    {
        $this->CodigoEstado = $this->CodigoEstado === Estado::ESTADO_VIGENTE
            ? Estado::ESTADO_CADUCO
            : Estado::ESTADO_VIGENTE;
    }

    public function eliminar(): void
    {
        $this->CodigoEstado = Estado::ESTADO_ELIMINADO;
    }

    public function getObjetivoEspecifico(): ActiveQuery
    {
        return $this->hasOne(ObjetivoEspecifico::class, ['IdObjEspecifico' => 'IdObjEspecifico']);
    }

    public function getUnidadEjecutora(): ActiveQuery
    {
        return $this->hasOne(UnidadEjecutora::class, ['IdUnidadEjecutora' => 'IdUnidadEjecutora']);
    }

    public function getGestion(): ActiveQuery
    {
        return $this->hasOne(PlanEstrategicoInstitucionalGestion::class, ['IdGestion' => 'IdGestion']);
    }

    public function getIndicador(): ActiveQuery
    {
        return $this->hasOne(Indicador::class, ['IdIndicador' => 'IdIndicador']);
    }

    public function getEstadoPoa(): ActiveQuery
    {
        return $this->hasOne(EstadosPoa::class, ['IdEstadoPoa' => 'IdEstadoPoa']);
    }

    public function getLlavePresupuestaria(): ActiveQuery
    {
        return $this->hasOne(LlavePresupuestaria::class, ['IdLlavePresupuestaria' => 'IdLlavePresupuestaria']);
    }

    public function getItemsGestionesOperaciones(): ActiveQuery
    {
        return $this->hasMany(ItemGestionOperacion::class, ['IdOperacion' => 'IdOperacion']);
    }
}
