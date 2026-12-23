<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use common\models\seguridad\Usuario;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Modelo para la tabla "pei.Indicadores".
 *
 * @property string $IdIndicador
 * @property int $Meta
 * @property string $Descripcion
 * @property int $LineaBase
 * @property string $IdTipoResultado
 * @property string $IdCategoriaIndicador
 * @property string $IdUnidadIndicador
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 * @property CatCategoriaIndicador $categoriaIndicador
 * @property CatTipoResultado $tipoResultado
 * @property CatUnidadIndicador $unidadIndicador
 * @property IndicadorEstrategico $indicadorEstrategico
 * @property IndicadorPresupuestario $indicadorPresupuestario
 * @property IndicadorPresupuestario $indicadorPoa
 */
class Indicador extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'pei.Indicadores';
    }

    public function rules(): array
    {
        return [
            [['IdIndicador', 'IdTipoResultado', 'IdCategoriaIndicador', 'IdUnidadIndicador', 'IdUsuario'], 'string'],
            [['Meta', 'Descripcion', 'LineaBase', 'IdTipoResultado', 'IdCategoriaIndicador', 'IdUnidadIndicador', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['Meta', 'LineaBase'], 'integer', 'min' => 0],
            [['FechaHoraRegistro'], 'safe'],
            [['Descripcion'], 'string', 'max' => 500],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdIndicador'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdTipoResultado'], 'exist', 'skipOnError' => true, 'targetClass' => CatTipoResultado::class, 'targetAttribute' => ['IdTipoResultado' => 'IdTipoResultado']],
            [['IdCategoriaIndicador'], 'exist', 'skipOnError' => true, 'targetClass' => CatCategoriaIndicador::class, 'targetAttribute' => ['IdCategoriaIndicador' => 'IdCategoriaIndicador']],
            [['IdUnidadIndicador'], 'exist', 'skipOnError' => true, 'targetClass' => CatUnidadIndicador::class, 'targetAttribute' => ['IdUnidadIndicador' => 'IdUnidadIndicador']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'IdIndicador' => 'Id Indicador',
            'Meta' => 'Meta',
            'Descripcion' => 'Descripcion',
            'LineaBase' => 'Linea Base',
            'IdTipoResultado' => 'Id Tipo Resultado',
            'IdCategoriaIndicador' => 'Id Categoria Indicador',
            'IdUnidadIndicador' => 'Id Unidad Indicador',
            'CodigoEstado' => 'Codigo Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuario' => 'Id Usuario',
        ];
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

    public function getUsuario(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['IdUsuario' => 'IdUsuario']);
    }

    public function getCategoriaIndicador(): ActiveQuery
    {
        return $this->hasOne(CatCategoriaIndicador::class, ['IdCategoriaIndicador' => 'IdCategoriaIndicador']);
    }

    /** @noinspection PhpUnused */
    public function getCatCategoriasIndicadores(): ActiveQuery
    {
        return $this->getCategoriaIndicador();
    }

    public function getTipoResultado(): ActiveQuery
    {
        return $this->hasOne(CatTipoResultado::class, ['IdTipoResultado' => 'IdTipoResultado']);
    }

    /** @noinspection PhpUnused */
    public function getCatTiposResultados(): ActiveQuery
    {
        return $this->getTipoResultado();
    }

    public function getUnidadIndicador(): ActiveQuery
    {
        return $this->hasOne(CatUnidadIndicador::class, ['IdUnidadIndicador' => 'IdUnidadIndicador']);
    }

    /** @noinspection PhpUnused */
    public function getCatUnidadesIndicadores(): ActiveQuery
    {
        return $this->getUnidadIndicador();
    }

    public function getIndicadorEstrategico(): ActiveQuery
    {
        return $this->hasOne(IndicadorEstrategico::class, ['IdIndicador' => 'IdIndicador']);
    }

    /** @noinspection PhpUnused */
    public function getIndicadoresEstrategico(): ActiveQuery
    {
        return $this->getIndicadorEstrategico();
    }

    public function getIndicadorPresupuestario(): ActiveQuery
    {
        return $this->hasOne(IndicadorPresupuestario::class, ['IdIndicador' => 'IdIndicador']);
    }

    /** @noinspection PhpUnused */
    public function getIndicadorPoa(): ActiveQuery
    {
        return $this->getIndicadorPresupuestario();
    }

    public function getOperaciones(): ActiveQuery
    {
        return $this->hasMany(Operacion::class, ['IdIndicador' => 'IdIndicador']);
    }
}