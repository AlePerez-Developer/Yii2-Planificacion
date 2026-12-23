<?php

namespace app\modules\Planificacion\formModels;

use yii\base\Model;

class CargoForm extends Model
{
    public string $codigocargo = '';
    public string $nombrecargo = '';
    public string $descripcioncargo = '';
    public string $requisitosprincipales = '';
    public string $requisitosopcionales = '';
    public string $sectortrabajo = '';

    public function rules(): array
    {
        return [
            [['codigocargo', 'nombrecargo', 'descripcioncargo', 'requisitosprincipales', 'requisitosopcionales', 'sectortrabajo'], 'trim'],
            [['nombrecargo', 'sectortrabajo'], 'required', 'on' => ['guardar', 'actualizar']],
            [['codigocargo'], 'required', 'on' => ['identidad', 'actualizar']],
            [['codigocargo'], 'string', 'max' => 6],
            [['sectortrabajo'], 'string', 'max' => 3],
            [['nombrecargo'], 'string', 'max' => 150],
            [['descripcioncargo', 'requisitosprincipales', 'requisitosopcionales'], 'string', 'max' => 1000],
            [['codigocargo', 'sectortrabajo'], 'match', 'pattern' => '/^[A-Za-z0-9]*$/'],
        ];
    }
}
