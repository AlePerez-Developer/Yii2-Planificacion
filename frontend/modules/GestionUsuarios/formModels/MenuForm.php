<?php

namespace app\modules\GestionUsuarios\formModels;

use yii\base\Model;

class MenuForm extends Model
{
    public string $idModulo = '';
    public string $nombre = '';
    public string $ruta = '';
    public string $icono = 'fas fa-circle';

    public function rules(): array
    {
        return [
            [['idModulo', 'nombre', 'ruta', 'icono'], 'required'],
            [['idModulo', 'nombre', 'ruta', 'icono'], 'trim'],
            [['idModulo'], 'string', 'max' => 36],
            [['nombre', 'ruta'], 'string', 'max' => 500],
            [['icono'], 'string', 'max' => 50],
        ];
    }
}
