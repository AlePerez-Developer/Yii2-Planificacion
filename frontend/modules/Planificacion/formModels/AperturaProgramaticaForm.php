<?php

namespace app\modules\Planificacion\formModels;

use yii\base\Model;

class AperturaProgramaticaForm extends Model
{
    public string $codigoAperturaProgramatica = '';
    public string $unidad = '';
    public string $programa = '';
    public string $proyecto = '';
    public string $actividad = '';
    public string $organizacional = '';
    public string $descripcion = '';

    public function rules(): array
    {
        return [
            [['codigoAperturaProgramatica', 'unidad', 'programa', 'proyecto', 'actividad', 'organizacional', 'descripcion'], 'trim'],
            [['unidad', 'programa', 'proyecto', 'actividad', 'organizacional', 'descripcion'], 'required', 'on' => ['guardar', 'actualizar']],
            [['codigoAperturaProgramatica'], 'required', 'on' => ['identidad', 'actualizar']],
            [['codigoAperturaProgramatica', 'unidad', 'programa', 'proyecto', 'actividad', 'organizacional'], 'integer', 'min' => 0],
            [['descripcion'], 'string', 'max' => 250],
        ];
    }
}
