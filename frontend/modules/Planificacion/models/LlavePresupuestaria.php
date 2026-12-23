<?php

namespace app\modules\Planificacion\models;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use common\models\Estado;
use common\models\seguridad\Usuario;
use yii\db\Expression;

/**
 * Modelo para la tabla "pei.LlavesPresupuestarias".
 *
 * @property string $IdLlavePresupuestaria
 * @property string $IdUe
 * @property string $IdProyecto
 * @property string $IdActividad
 * @property string $Llave
 * @property string $Descripcion
 * @property string $FechaInicio
 * @property string|null $FechaFin
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property UnidadEjecutora $unidadEjecutora
 * @property Proyecto $proyecto
 * @property Actividad $actividad
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 * @property ProgramacionIndicadorGestion[] $programacionesIndicadoresGestiones
 */
class LlavePresupuestaria extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'pei.LlavesPresupuestarias';
    }

    public function rules(): array
    {
        return [
            [['IdLlavePresupuestaria', 'IdUe', 'IdProyecto', 'IdActividad', 'IdUsuario'], 'string', 'max' => 36],
            [['IdUe', 'IdProyecto', 'IdActividad', 'Llave', 'FechaInicio', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['Descripcion'], 'default', 'value' => ''],
            [['FechaInicio', 'FechaFin', 'FechaHoraRegistro'], 'safe'],
            [['Llave'], 'string', 'max' => 200],
            [['Descripcion'], 'string', 'max' => 500],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdLlavePresupuestaria'], 'unique'],
            [['IdUe'], 'exist', 'skipOnError' => true, 'targetClass' => UnidadEjecutora::class, 'targetAttribute' => ['IdUe' => 'IdUe']],
            [['IdProyecto'], 'exist', 'skipOnError' => true, 'targetClass' => Proyecto::class, 'targetAttribute' => ['IdProyecto' => 'IdProyecto']],
            [['IdActividad'], 'exist', 'skipOnError' => true, 'targetClass' => Actividad::class, 'targetAttribute' => ['IdActividad' => 'IdActividad']],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'IdLlavePresupuestaria' => 'Id Llave',
            'IdUe' => 'Unidad ejecutora',
            'IdProyecto' => 'Proyecto',
            'IdActividad' => 'Actividad',
            'Llave' => 'Llave',
            'Descripcion' => 'Descripción',
            'FechaInicio' => 'Fecha inicio',
            'FechaFin' => 'Fecha fin',
            'CodigoEstado' => 'Estado',
            'FechaHoraRegistro' => 'Fecha registro',
            'IdUsuario' => 'Usuario',
        ];
    }

    public static function listAll(): ActiveQuery
    {
        return self::find()
            ->alias('LP')
            ->select([
                'LP.IdLlavePresupuestaria',
                'LP.Llave',
                'LP.Descripcion',
                'LP.FechaInicio',
                'LP.FechaFin',
                'LP.IdUe',
                'Un.Ue',
                'Un.Descripcion as UnidadDescripcion',
                'Da.Da',
                new Expression("CONCAT(Da.Da, '-', Un.Ue) AS [[Compuesto]]"),
                'Pr.IdPrograma',
                'Py.IdProyecto',
                'Ac.IdActividad',
                'LP.CodigoEstado',
                'LP.IdUsuario',
            ])
            ->joinWith('unidadEjecutora Un', true, 'INNER JOIN')
            ->joinWith('unidadEjecutora.da Da', true, 'INNER JOIN')
            ->joinWith('actividad.programa Pr', true, 'INNER JOIN')
            ->joinWith('proyecto Py', true, 'INNER JOIN')
            ->joinWith('actividad Ac', true, 'INNER JOIN')
            ->where(['!=', 'LP.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'Un.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->orderBy([
                'Da.Da' => SORT_ASC,
                'Un.Ue' => SORT_ASC,
                'LP.Llave' => SORT_ASC,
            ]);
    }

    public static function listOne(string $id): ?LlavePresupuestaria
    {
        return self::find()
            ->where(['IdLlavePresupuestaria' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    public static function listOneComplete(string $id): array|ActiveRecord|null
    {
        $modelo = self::find()->alias('Ll')
            ->joinWith('actividad.programa Pr', true, 'INNER JOIN')
            ->where(['IdLlavePresupuestaria' => $id])
            ->andWhere(['!=', 'Ll.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();

        if (!$modelo) {
            return null;
        }

        return [
            'IdUe' => $modelo->IdUe,
            'IdPrograma' => $modelo->actividad->programa->IdPrograma ?? null,
            'IdProyecto' => $modelo->IdProyecto,
            'IdActividad' => $modelo->IdActividad,
            'FechaInicio' => $modelo->FechaInicio,
            'Descripcion' => $modelo->Descripcion,
            'Llave' => $modelo->Llave,
        ];
    }

    /**
     * Lista llaves para programación anual, restringidas a DAs asignadas al indicador.
     */
    public static function listAllbyProgramacion(string $idIndicadorEstrategico, string $idGestion): array
    {
        return self::find()
            ->alias('lp')
            ->select([
                'lp.IdLlavePresupuestaria',
                'lp.Llave',
                'Descripcion' => new Expression("CONCAT(Da.Da, '-', Un.Ue, ' ', Un.Descripcion)"),
                'Da.Da',
                'Da.IdDa',
                'Estado' => new Expression("
                    CASE
                        WHEN pml.IdProgramacionMetaLLlave IS NOT NULL
                        THEN 1
                        ELSE 0
                    END
                "),
            ])
            ->innerJoin(
                ['Un' => UnidadEjecutora::tableName()],
                'Un.IdUe = lp.IdUe AND Un.CodigoEstado <> :estadoEliminado',
                [':estadoEliminado' => Estado::ESTADO_ELIMINADO]
            )
            ->innerJoin(
                ['Da' => Da::tableName()],
                'Da.IdDa = Un.IdDa AND Da.CodigoEstado <> :estadoEliminadoDa',
                [':estadoEliminadoDa' => Estado::ESTADO_ELIMINADO]
            )
            ->innerJoin(
                ['pida' => AsignacionIndicadorDireccionAdministrativa::tableName()],
                'pida.IdDa = Un.IdDa AND pida.IdIndicador = :idIndicadorDa AND pida.IdGestion = :idGestionDa'
                . ' AND pida.CodigoEstado <> :estadoEliminadoPida',
                [
                    ':idIndicadorDa' => $idIndicadorEstrategico,
                    ':idGestionDa' => $idGestion,
                    ':estadoEliminadoPida' => Estado::ESTADO_ELIMINADO,
                ]
            )
            ->innerJoin(
                ['pr' => Proyecto::tableName()],
                'pr.IdProyecto = lp.IdProyecto AND pr.CodigoEstado <> :estadoEliminadoPr',
                [':estadoEliminadoPr' => Estado::ESTADO_ELIMINADO]
            )
            ->innerJoin(
                ['aippa' => AsignacionIndicadorProgramaProyectoActividad::tableName()],
                'aippa.IdIndicador = :idIndicadorAippa'
                . ' AND aippa.IdGestion = :idGestionAippa'
                . ' AND aippa.IdProyecto = lp.IdProyecto'
                . ' AND aippa.IdActividad = lp.IdActividad'
                . ' AND aippa.CodigoEstado <> :estadoEliminadoAippa',
                [
                    ':idIndicadorAippa' => $idIndicadorEstrategico,
                    ':idGestionAippa' => $idGestion,
                    ':estadoEliminadoAippa' => Estado::ESTADO_ELIMINADO,
                ]
            )
            ->leftJoin(
                ['mg' => ProgramacionIndicadorMetaGestion::tableName()],
                'mg.IdIndicador = :idIndicador AND mg.IdGestion = :idGestion',
                [
                    ':idIndicador' => $idIndicadorEstrategico,
                    ':idGestion' => $idGestion,
                ]
            )
            ->leftJoin(
                ['pml' => ProgramacionIndicadorMetaLlave::tableName()],
                'pml.IdLlavePresupuestaria = lp.IdLlavePresupuestaria
                    AND pml.IdProgramacionMetagestion = mg.IdProgramacionMetagestion
                    AND pml.CodigoEstado <> :estadoEliminadoProg',
                [':estadoEliminadoProg' => Estado::ESTADO_ELIMINADO]
            )
            ->where(['!=', 'lp.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->orderBy(['Da.Da' => SORT_ASC, 'lp.Llave' => SORT_ASC])
            ->asArray()
            ->all();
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

    public function finalizar(): void
    {
        $this->FechaFin = date('d-m-Y H:i:s');
    }

    public function getUnidadEjecutora(): ActiveQuery
    {
        return $this->hasOne(UnidadEjecutora::class, ['IdUe' => 'IdUe']);
    }

    public function getProyecto(): ActiveQuery
    {
        return $this->hasOne(Proyecto::class, ['IdProyecto' => 'IdProyecto']);
    }

    public function getActividad(): ActiveQuery
    {
        return $this->hasOne(Actividad::class, ['IdActividad' => 'IdActividad']);
    }

    public function getCodigoEstado(): ActiveQuery
    {
        return $this->hasOne(Estado::class, ['CodigoEstado' => 'CodigoEstado']);
    }

    public function getUsuario(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['IdUsuario' => 'IdUsuario']);
    }

    public function getProgramacionesIndicadoresGestiones(): ActiveQuery
    {
        return $this->hasMany(ProgramacionIndicadorGestion::class, ['IdLlavePresupuestaria' => 'IdLlavePresupuestaria']);
    }

    public function getOperaciones(): ActiveQuery
    {
        return $this->hasMany(Operacion::class, ['IdLlavePresupuestaria' => 'IdLlavePresupuestaria']);
    }
}