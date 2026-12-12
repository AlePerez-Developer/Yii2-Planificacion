<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use common\models\seguridad\Usuario;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Modelo para la tabla "cat.CategoriasIndicadores".
 *
 * @property string $IdCategoriaIndicador
 * @property string $Descripcion
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 * @property Indicador[] $indicadores
 */
class CatCategoriaIndicador extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'cat.CategoriasIndicadores';
    }

    public function rules(): array
    {
        return [
            [['IdCategoriaIndicador', 'IdUsuario'], 'string'],
            [['Descripcion', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['FechaHoraRegistro'], 'safe'],
            [['Descripcion'], 'string', 'max' => 250],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdCategoriaIndicador'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'IdCategoriaIndicador' => 'Id Categoria Indicador',
            'Descripcion' => 'Descripcion',
            'CodigoEstado' => 'Codigo Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuario' => 'Id Usuario',
        ];
    }

    public static function listOne(string $id): ?CatCategoriaIndicador
    {
        return self::find()
            ->where(['IdCategoriaIndicador' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    public static function listAll(string $search = '%%'): ActiveQuery
    {
        return self::find()->alias('U')
            ->select([
                'U.IdCategoriaIndicador',
                'U.Descripcion',
                'U.IdUsuario',
                'U.CodigoEstado',
            ])
            ->where(['!=', 'U.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andFilterWhere(['like', 'U.Descripcion', $search, false])
            ->orderBy(['U.IdCategoriaIndicador' => SORT_ASC]);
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

    public function getIndicadores(): ActiveQuery
    {
        return $this->hasMany(Indicador::class, ['IdCategoriaIndicador' => 'IdCategoriaIndicador']);
    }
}
