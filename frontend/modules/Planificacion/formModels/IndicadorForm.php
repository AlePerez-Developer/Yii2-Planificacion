<?php

namespace app\modules\Planificacion\formModels;

use yii\base\Model;

class IndicadorForm extends Model
{
    public string $codigoindicador = '';
    public string $objEspecifico = '';
    public string $actividad = '';
    public string $codigo = '';
    public string $descripcion = '';
    public string $articulacion = '';
    public string $resultado = '';
    public string $tipoindicador = '';
    public string $categoria = '';
    public string $unidad = '';

    public function rules(): array
    {
        return [
            [[
                'codigoindicador', 'objEspecifico', 'actividad', 'codigo', 'descripcion',
                'articulacion', 'resultado', 'tipoindicador', 'categoria', 'unidad',
            ], 'trim'],
            [['codigo'], 'required', 'on' => 'filtro'],
            [['codigoindicador'], 'required', 'on' => ['identidad', 'actualizar']],
            [[
                'objEspecifico', 'actividad', 'codigo', 'descripcion',
                'articulacion', 'resultado', 'tipoindicador', 'categoria', 'unidad',
            ], 'required', 'on' => ['guardar', 'actualizar']],
            [['codigoindicador', 'objEspecifico', 'actividad'], 'integer', 'min' => 0],
            [['codigo'], 'string', 'max' => 20],
            [['descripcion'], 'string', 'max' => 500],
            [['articulacion', 'resultado', 'tipoindicador', 'categoria', 'unidad'], 'string', 'max' => 10],
        ];
    }
}
