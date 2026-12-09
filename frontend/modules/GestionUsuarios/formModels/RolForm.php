<?php

namespace app\modules\GestionUsuarios\formModels;

use yii\base\Model;

class RolForm extends Model
{
    public string $rol = '';

    public function rules(): array
    {
        return [
            [['rol'], 'required'],
            [['rol'], 'trim'],
            [['rol'], 'string', 'min' => 2, 'max' => 500],
        ];
    }
}
