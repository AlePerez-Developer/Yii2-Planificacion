<?php

namespace app\modules\Planificacion\formModels;

use yii\base\Model;

class ItemForm extends Model
{
    public string $nroitem = '';
    public string $itemplanillas = '';
    public string $itemrrhh = '';
    public string $codigocargo = '';
    public string $codigocargodependencia = '';
    public string $codigounidad = '';
    public string $sectortrabajo = '';

    public function rules(): array
    {
        return [
            [['nroitem', 'itemplanillas', 'itemrrhh', 'codigocargo', 'codigocargodependencia', 'codigounidad', 'sectortrabajo'], 'trim'],
            [['itemplanillas', 'itemrrhh', 'codigocargo', 'codigocargodependencia', 'codigounidad'], 'required', 'on' => ['guardar', 'actualizar']],
            [['nroitem'], 'required', 'on' => ['identidad', 'actualizar']],
            [['sectortrabajo'], 'required', 'on' => 'sector'],
            [['nroitem', 'itemplanillas', 'itemrrhh'], 'string', 'max' => 20],
            [['codigocargo', 'codigocargodependencia', 'codigounidad'], 'string', 'max' => 6],
            [['sectortrabajo'], 'string', 'max' => 3],
            [['nroitem', 'codigocargo', 'codigocargodependencia', 'codigounidad', 'sectortrabajo'], 'match', 'pattern' => '/^[A-Za-z0-9]*$/'],
        ];
    }
}
