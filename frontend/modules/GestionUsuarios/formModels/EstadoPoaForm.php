<?php

namespace app\modules\GestionUsuarios\formModels;

use yii\base\Model;

class EstadoPoaForm extends Model
{
    public string $codigo = '';
    public string $descripcion = '';
    public int $etapaPredeterminada = 0;
    public int $orden = 1;

    public function rules(): array
    {
        return [
            [['codigo', 'descripcion', 'etapaPredeterminada', 'orden'], 'required'],
            [['codigo', 'descripcion'], 'trim'],
            [['codigo'], 'string', 'max' => 10],
            [['descripcion'], 'string', 'max' => 500],
            [['orden'], 'integer', 'min' => 0],
            [['etapaPredeterminada'], 'integer'],
            [['etapaPredeterminada'], 'in', 'range' => [0, 1]],
        ];
    }
}
