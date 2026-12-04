<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Modelo para la tabla "pei.IndicadoresEstrategicos".
 *
 * @property string $IdIndicador
 * @property string $IdObjEstrategico
 * @property string $IdAccionEstrategica
 * @property int $Codigo
 * @property string $CodigoEstado
 *
 * @property Estado $codigoEstado
 * @property Indicador $indicador
 * @property ObjetivoEstrategico $objetivoEstrategico
 * @property AccionEstrategica $accionEstrategica
 * @property IndicadorEstrategicoProgramacionGestion[] $indicadorEstrategicoProgramacionGestiones
 */
class IndicadorEstrategico extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'pei.IndicadoresEstrategicos';
    }

    public function rules(): array
    {
        return [
            [['IdIndicador', 'IdObjEstrategico', 'IdAccionEstrategica', 'Codigo', 'CodigoEstado'], 'required'],
            [['IdIndicador', 'IdObjEstrategico', 'IdAccionEstrategica'], 'string'],
            [['Codigo'], 'integer', 'min' => 0],
            [['Codigo'], 'validateUniqueActiva', 'skipOnError' => true],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdIndicador'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdIndicador'], 'exist', 'skipOnError' => true, 'targetClass' => Indicador::class, 'targetAttribute' => ['IdIndicador' => 'IdIndicador']],
            [['IdObjEstrategico'], 'exist', 'skipOnError' => true, 'targetClass' => ObjetivoEstrategico::class, 'targetAttribute' => ['IdObjEstrategico' => 'IdObjEstrategico']],
            [['IdAccionEstrategica'], 'exist', 'skipOnError' => true, 'targetClass' => AccionEstrategica::class, 'targetAttribute' => ['IdAccionEstrategica' => 'IdAccionEstrategica']],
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

        $id = $this->IdIndicador ?? '00000000-0000-0000-0000-000000000000';

        $exists = self::find()
            ->where([
                'Codigo' => $this->Codigo,
                'IdObjEstrategico' => $this->IdObjEstrategico,
                'CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->andWhere(['<>', 'IdIndicador', $id])
            ->exists();

        if ($exists) {
            $this->addError($attribute, 'El código de indicador estratégico ya existe para el objetivo seleccionado.');
        }
    }

    public function attributeLabels(): array
    {
        return [
            'IdIndicador' => 'Id Indicador',
            'IdObjEstrategico' => 'Id Obj Estrategico',
            'IdAccionEstrategica' => 'Id Accion Estrategica',
            'Codigo' => 'Codigo',
            'CodigoEstado' => 'Codigo Estado',
        ];
    }

    public static function listOne(string $id): ?IndicadorEstrategico
    {
        return self::find()
            ->where(['IdIndicador' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->with('indicador')
            ->one();
    }

    public static function listOneArray(string $id): array
    {
        $modelo = self::listOne($id);
        if (!$modelo || !$modelo->indicador) {
            return [];
        }

        $indicador = $modelo->indicador;

        return [
            'IdIndicador' => $modelo->IdIndicador,
            'IdObjEstrategico' => $modelo->IdObjEstrategico,
            'IdTipoResultado' => $indicador->IdTipoResultado,
            'IdCategoriaIndicador' => $indicador->IdCategoriaIndicador,
            'IdUnidadIndicador' => $indicador->IdUnidadIndicador,
            'IdAccionEstrategica' => $modelo->IdAccionEstrategica,
            'Codigo' => $modelo->Codigo,
            'Meta' => $indicador->Meta,
            'Descripcion' => $indicador->Descripcion,
            'LineaBase' => $indicador->LineaBase,
        ];
    }

    public static function listAll(): ActiveQuery
    {
        return self::find()->alias('IE')
            ->joinWith([
                'indicador I',
                'objetivoEstrategico O' => function (ActiveQuery $q) {
                    $q->joinWith([
                        'politicaEstrategica Pe' => function (ActiveQuery $q2) {
                            $q2->joinWith('areaEstrategica Ae');
                        },
                    ]);
                },
                'accionEstrategica Ac',
                'indicador.categoriaIndicador C',
                'indicador.tipoResultado T',
                'indicador.unidadIndicador U',
            ])
            ->where(['!=', 'IE.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'I.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'O.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'Pe.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'Ae.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'C.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'T.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'U.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'Ac.CodigoEstado', Estado::ESTADO_ELIMINADO]);
    }

    public static function listAllSimple(): ActiveQuery
    {
        return self::find()->alias('IE')
            ->select([
                'I.IdIndicador',
                'IE.Codigo',
                'I.Meta',
                'I.Descripcion',
                'I.LineaBase',
                'IE.CodigoEstado',
                'I.IdUsuario',
            ])
            ->joinWith('indicador I', true, 'INNER JOIN')
            ->where(['!=', 'I.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'IE.CodigoEstado', Estado::ESTADO_ELIMINADO]);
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

    public function getCodigoEstado(): ActiveQuery
    {
        return $this->hasOne(Estado::class, ['CodigoEstado' => 'CodigoEstado']);
    }

    public function getIndicador(): ActiveQuery
    {
        return $this->hasOne(Indicador::class, ['IdIndicador' => 'IdIndicador']);
    }

    public function getObjetivoEstrategico(): ActiveQuery
    {
        return $this->hasOne(ObjetivoEstrategico::class, ['IdObjEstrategico' => 'IdObjEstrategico']);
    }

    /** @noinspection PhpUnused */
    public function getObjetivosEstrategicos(): ActiveQuery
    {
        return $this->getObjetivoEstrategico();
    }

    public function getAccionEstrategica(): ActiveQuery
    {
        return $this->hasOne(AccionEstrategica::class, ['IdAccionEstrategica' => 'IdAccionEstrategica']);
    }

    /** @noinspection PhpUnused */
    public function getAccionesEstrategicas(): ActiveQuery
    {
        return $this->getAccionEstrategica();
    }

    public function getProgramacionesIndicadoresGestiones(): ActiveQuery
    {
        return $this->hasMany(ProgramacionIndicadorGestion::class, ['IdIndicadorEstrategico' => 'IdIndicador']);
    }

    public function getProgramacionesMetasGestiones(): ActiveQuery
    {
        return $this->hasMany(ProgramacionIndicadorMetaGestion::class, ['IdIndicador' => 'IdIndicador']);
    }

    public function getIndicadorEstrategicoProgramacionGestiones(): ActiveQuery
    {
        return $this->hasMany(IndicadorEstrategicoProgramacionGestion::class, ['IdIndicadorEstrategico' => 'IdIndicador']);
    }

    public function getAsignacionesIndicadoresDas(): ActiveQuery
    {
        return $this->hasMany(AsignacionIndicadorDireccionAdministrativa::class, ['IdIndicador' => 'IdIndicador']);
    }
}