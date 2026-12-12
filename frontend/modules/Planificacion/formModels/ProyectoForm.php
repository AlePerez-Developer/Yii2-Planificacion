<?php

namespace app\modules\Planificacion\formModels;

use yii\base\Model;

/**
 * @property int $tipo
 * @property string $codigo
 * @property string $descripcion
 */
class ProyectoForm extends Model
{
    public $tipo = 0;
    public string $codigo = '';
    public string $descripcion = '';

    public function rules(): array
    {
        return [
            [['tipo', 'codigo', 'descripcion'], 'required'],
            [['tipo'], 'integer'],
            [['tipo'], 'in', 'range' => [0, 1]],
            [['codigo'], 'string', 'min' => 4, 'max' => 20],
            [['codigo'], 'match', 'pattern' => '/^\d+$/', 'message' => 'El código solo puede contener números.'],
            [['descripcion'], 'string', 'max' => 500],
            [['codigo', 'descripcion'], 'trim'],
        ];
    }
}
