<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use common\models\seguridad\Usuario;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Modelo para pei.Asignaciones_Indicadores_Programas_Proyectos_Actividades.
 *
 * @property string $IdAsignacion
 * @property string $IdIndicador
 * @property string $IdGestion
 * @property string $IdPrograma
 * @property string $IdProyecto
 * @property string $IdActividad
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 * @property Actividad $actividad
 * @property Indicador $indicador
 * @property IndicadorEstrategico $indicadorEstrategico
 * @property IndicadorPresupuestario $indicadorPresupuestario
 * @property Programa $programa
 * @property Proyecto $proyecto
 * @property PlanEstrategicoInstitucionalGestion $gestion
 */
class AsignacionIndicadorProgramaProyectoActividad extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'pei.Asignaciones_Indicadores_Programas_Proyectos_Actividades';
    }

    public function rules(): array
    {
        return [
            [['IdAsignacion', 'IdIndicador', 'IdGestion', 'IdPrograma', 'IdProyecto', 'IdActividad', 'IdUsuario'], 'string', 'max' => 36],
            [['IdIndicador', 'IdGestion', 'IdPrograma', 'IdProyecto', 'IdActividad', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['FechaHoraRegistro'], 'safe'],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdAsignacion'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdIndicador'], 'exist', 'skipOnError' => true, 'targetClass' => Indicador::class, 'targetAttribute' => ['IdIndicador' => 'IdIndicador']],
            [['IdGestion'], 'exist', 'skipOnError' => true, 'targetClass' => PlanEstrategicoInstitucionalGestion::class, 'targetAttribute' => ['IdGestion' => 'IdGestion']],
            [['IdPrograma'], 'exist', 'skipOnError' => true, 'targetClass' => Programa::class, 'targetAttribute' => ['IdPrograma' => 'IdPrograma']],
            [['IdProyecto'], 'exist', 'skipOnError' => true, 'targetClass' => Proyecto::class, 'targetAttribute' => ['IdProyecto' => 'IdProyecto']],
            [['IdActividad'], 'exist', 'skipOnError' => true, 'targetClass' => Actividad::class, 'targetAttribute' => ['IdActividad' => 'IdActividad']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'IdAsignacion' => 'Id Asignación',
            'IdIndicador' => 'Id Indicador',
            'IdGestion' => 'Id Gestión',
            'IdPrograma' => 'Id Programa',
            'IdProyecto' => 'Id Proyecto',
            'IdActividad' => 'Id Actividad',
            'CodigoEstado' => 'Codigo Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuario' => 'Id Usuario',
        ];
    }

    public static function listOne(string $id): ?self
    {
        return self::find()
            ->where(['IdAsignacion' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    public static function listAll(string $idGestion, string $tipo = 'estrategico'): ActiveQuery
    {
        $query = self::find()->alias('A')
            ->select([
                'A.IdAsignacion',
                'A.IdIndicador',
                'A.IdGestion',
                'A.IdPrograma',
                'A.IdProyecto',
                'A.IdActividad',
                'A.CodigoEstado',
                'A.IdUsuario',
                'IndicadorCodigo' => $tipo === 'presupuestario' ? 'Ip.Codigo' : 'Ie.Codigo',
                'I.Descripcion as IndicadorDescripcion',
                'I.Meta as IndicadorMeta',
                'Prg.Codigo as ProgramaCodigo',
                'Prg.Descripcion as ProgramaDescripcion',
                'Py.Codigo as ProyectoCodigo',
                'Py.Descripcion as ProyectoDescripcion',
                'Ac.Codigo as ActividadCodigo',
                'Ac.Descripcion as ActividadDescripcion',
            ])
            ->joinWith('indicador I', true, 'INNER JOIN')
            ->joinWith('programa Prg', true, 'INNER JOIN')
            ->joinWith('proyecto Py', true, 'INNER JOIN')
            ->joinWith('actividad Ac', true, 'INNER JOIN')
            ->where(['A.IdGestion' => $idGestion])
            ->andWhere(['!=', 'A.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'I.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'Prg.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'Py.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'Ac.CodigoEstado', Estado::ESTADO_ELIMINADO]);

        if ($tipo === 'presupuestario') {
            $query->innerJoin(
                ['Ip' => IndicadorPresupuestario::tableName()],
                'Ip.IdIndicador = A.IdIndicador AND Ip.IdGestion = A.IdGestion AND Ip.CodigoEstado <> :estIp',
                [':estIp' => Estado::ESTADO_ELIMINADO]
            )->orderBy([
                'Ip.Codigo' => SORT_ASC,
                'Prg.Codigo' => SORT_ASC,
                'Py.Codigo' => SORT_ASC,
                'Ac.Codigo' => SORT_ASC,
            ]);
        } else {
            $query->innerJoin(
                ['Ie' => IndicadorEstrategico::tableName()],
                'Ie.IdIndicador = A.IdIndicador AND Ie.CodigoEstado <> :estIe',
                [':estIe' => Estado::ESTADO_ELIMINADO]
            )->orderBy([
                'Ie.Codigo' => SORT_ASC,
                'Prg.Codigo' => SORT_ASC,
                'Py.Codigo' => SORT_ASC,
                'Ac.Codigo' => SORT_ASC,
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

    public function getActividad(): ActiveQuery
    {
        return $this->hasOne(Actividad::class, ['IdActividad' => 'IdActividad']);
    }

    public function getIndicador(): ActiveQuery
    {
        return $this->hasOne(Indicador::class, ['IdIndicador' => 'IdIndicador']);
    }

    public function getIndicadorEstrategico(): ActiveQuery
    {
        return $this->hasOne(IndicadorEstrategico::class, ['IdIndicador' => 'IdIndicador']);
    }

    public function getIndicadorPresupuestario(): ActiveQuery
    {
        return $this->hasOne(IndicadorPresupuestario::class, ['IdIndicador' => 'IdIndicador']);
    }

    public function getPrograma(): ActiveQuery
    {
        return $this->hasOne(Programa::class, ['IdPrograma' => 'IdPrograma']);
    }

    public function getProyecto(): ActiveQuery
    {
        return $this->hasOne(Proyecto::class, ['IdProyecto' => 'IdProyecto']);
    }

    public function getGestion(): ActiveQuery
    {
        return $this->hasOne(PlanEstrategicoInstitucionalGestion::class, ['IdGestion' => 'IdGestion']);
    }
}