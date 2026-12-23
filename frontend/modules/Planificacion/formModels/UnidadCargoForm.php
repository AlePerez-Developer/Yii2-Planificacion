<?php

namespace app\modules\Planificacion\formModels;

use yii\base\Model;

class UnidadCargoForm extends Model
{
    public string $unidad = '';
    public string $cargo = '';
    public string $codigounidad = '';
    public string $codigocargo = '';

    public function rules(): array
    {
        return [
            [['unidad', 'cargo', 'codigounidad', 'codigocargo'], 'trim'],
            [['unidad', 'cargo'], 'required', 'on' => 'guardar'],
            [['codigounidad', 'codigocargo'], 'required', 'on' => 'identidad'],
            [['unidad', 'cargo', 'codigounidad', 'codigocargo'], 'string', 'max' => 6],
            [['unidad', 'cargo', 'codigounidad', 'codigocargo'], 'match', 'pattern' => '/^[A-Za-z0-9]*$/'],
        ];
    }
}
