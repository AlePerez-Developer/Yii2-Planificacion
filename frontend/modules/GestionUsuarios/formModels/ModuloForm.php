<?php

namespace app\modules\GestionUsuarios\formModels;

use yii\base\Model;

class ModuloForm extends Model
{
    public string $codigo = '';
    public string $nombre = '';
    public string $routePrefix = '';
    public string $dashboardRoute = '';
    public string $color = '#2563eb';
    public string $icono = 'fas fa-cube';
    public int $orden = 1;
    public int $visible = 1;

    public function rules(): array
    {
        return [
            [['codigo', 'nombre', 'color', 'icono', 'orden', 'visible'], 'required'],
            [['codigo', 'nombre', 'routePrefix', 'dashboardRoute', 'color', 'icono'], 'trim'],
            [['codigo', 'color', 'icono'], 'string', 'max' => 50],
            [['nombre', 'routePrefix', 'dashboardRoute'], 'string', 'max' => 500],
            [['orden'], 'integer', 'min' => 0],
            [['visible'], 'integer'],
            [['visible'], 'in', 'range' => [0, 1]],
        ];
    }
}
