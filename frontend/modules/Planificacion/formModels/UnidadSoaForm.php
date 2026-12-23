<?php

namespace app\modules\Planificacion\formModels;

use yii\base\Model;

class UnidadSoaForm extends Model
{
    public string $codigounidad = '';
    public string $nombreunidad = '';
    public string $nombrecorto = '';
    public string $unidadpadre = '';

    public function rules(): array
    {
        return [
            [['codigounidad', 'nombreunidad', 'nombrecorto', 'unidadpadre'], 'trim'],
            [['nombreunidad', 'nombrecorto', 'unidadpadre'], 'required', 'on' => ['guardar', 'actualizar']],
            [['codigounidad'], 'required', 'on' => ['identidad', 'actualizar']],
            [['codigounidad', 'unidadpadre'], 'string', 'max' => 6],
            [['nombreunidad'], 'string', 'max' => 150],
            [['nombrecorto'], 'string', 'max' => 100],
            [['codigounidad', 'unidadpadre'], 'match', 'pattern' => '/^[A-Za-z0-9]*$/'],
        ];
    }
}
