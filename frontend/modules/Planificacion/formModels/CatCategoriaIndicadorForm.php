<?php

namespace app\modules\Planificacion\formModels;

use yii\base\Model;

class CatCategoriaIndicadorForm extends Model
{
    public string $descripcion = '';

    public function rules(): array
    {
        return [
            [['descripcion'], 'trim'],
            [['descripcion'], 'required', 'message' => 'Debe ingresar la descripción.'],
            [['descripcion'], 'string', 'min' => 2, 'max' => 250],
        ];
    }
}
