<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use common\models\Usuario;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "AsignacionIndicadorProgramaProyectoActividad".
 *
 * @property string $IdAsignacion
 * @property string $IdIndicador
 * @property string $IdProyecto
 * @property string $IdActividad
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $CodigoUsuario
 *
 * @property Estado $codigoEstado
 * @property Usuario $codigoUsuario
 * @property Actividad $actividad
 * @property Indicador $indicador
 * @property IndicadorEstrategico $indicadorEstrategico
 * @property Proyecto $proyecto
 */
class AsignacionIndicadorProgramaProyectoActividad extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'AsignacionIndicadorProgramaProyectoActividad';
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['IdAsignacion', 'IdIndicador', 'IdProyecto', 'IdActividad'], 'string', 'max' => 36],
            [['IdIndicador', 'IdProyecto', 'IdActividad', 'CodigoEstado', 'CodigoUsuario'], 'required'],
            [['FechaHoraRegistro'], 'safe'],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['CodigoUsuario'], 'string', 'max' => 3],
            [['IdAsignacion'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdIndicador'], 'exist', 'skipOnError' => true, 'targetClass' => Indicador::class, 'targetAttribute' => ['IdIndicador' => 'IdIndicador']],
            [['CodigoUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['CodigoUsuario' => 'CodigoUsuario']],
            [['IdProyecto'], 'exist', 'skipOnError' => true, 'targetClass' => Proyecto::class, 'targetAttribute' => ['IdProyecto' => 'IdProyecto']],
            [['IdActividad'], 'exist', 'skipOnError' => true, 'targetClass' => Actividad::class, 'targetAttribute' => ['IdActividad' => 'IdActividad']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'IdAsignacion' => 'Id Asignacion',
            'IdIndicador' => 'Id Indicador',
            'IdProyecto' => 'Id Proyecto',
            'IdActividad' => 'Id Actividad',
            'CodigoEstado' => 'Codigo Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'CodigoUsuario' => 'Codigo Usuario',
        ];
    }

    public static function listOne(string $id): ?self
    {
        return self::find()
            ->where(['IdAsignacion' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    public static function listAll(): ActiveQuery
    {
        return self::find()->alias('A')
            ->select([
                'A.IdAsignacion',
                'A.IdIndicador',
                'A.IdProyecto',
                'A.IdActividad',
                'A.CodigoEstado',
                'A.CodigoUsuario',
                'Ie.Codigo as IndicadorCodigo',
                'I.Descripcion as IndicadorDescripcion',
                'I.Meta as IndicadorMeta',
                'Prg.IdPrograma',
                'Prg.Codigo as ProgramaCodigo',
                'Prg.Descripcion as ProgramaDescripcion',
                'Py.Codigo as ProyectoCodigo',
                'Py.Descripcion as ProyectoDescripcion',
                'Ac.Codigo as ActividadCodigo',
                'Ac.Descripcion as ActividadDescripcion',
            ])
            ->joinWith('indicador I', true, 'INNER JOIN')
            ->joinWith('indicadorEstrategico Ie', true, 'INNER JOIN')
            ->joinWith('proyecto Py', true, 'INNER JOIN')
            ->joinWith('proyecto.programa Prg', true, 'INNER JOIN')
            ->joinWith('actividad Ac', true, 'INNER JOIN')
            ->where(['!=', 'A.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'I.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'Ie.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'Py.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'Prg.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'Ac.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->orderBy([
                'Ie.Codigo' => SORT_ASC,
                'Prg.Codigo' => SORT_ASC,
                'Py.Codigo' => SORT_ASC,
                'Ac.Codigo' => SORT_ASC,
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

    public function getCodigoUsuario(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['CodigoUsuario' => 'CodigoUsuario']);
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

    public function getProyecto(): ActiveQuery
    {
        return $this->hasOne(Proyecto::class, ['IdProyecto' => 'IdProyecto']);
    }
}
