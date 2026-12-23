<?php

namespace app\modules\Planificacion\formModels;

use yii\base\Model;

class OperacionTrimestreForm extends Model
{
    public string $trimestre = '';
    public string $valor = '';

    public function rules(): array
    {
        return [
            [['trimestre', 'valor'], 'required'],
            [['trimestre', 'valor'], 'trim'],
            [['trimestre'], 'in', 'range' => ['1', '2', '3', '4']],
            [['valor'], 'integer', 'min' => 0, 'max' => 100],
        ];
    }

    public function columna(): string
    {
        return match ((int)$this->trimestre) {
            1 => 'PrimerTrimestre',
            2 => 'SegundoTrimestre',
            3 => 'TercerTrimestre',
            4 => 'CuartoTrimestre',
            default => '',
        };
    }
}
