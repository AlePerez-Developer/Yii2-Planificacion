<?php

namespace app\modules\GestionUsuarios\formModels;

use yii\base\Model;

class PermisoForm extends Model
{
    public string $codigoPermiso = '';
    public string $descripcion = '';

    public function rules(): array
    {
        return [
            [['codigoPermiso', 'descripcion'], 'required'],
            [['codigoPermiso', 'descripcion'], 'trim'],
            [['codigoPermiso'], 'string', 'max' => 50],
            [['descripcion'], 'string', 'max' => 500],
        ];
    }
}
