<?php

namespace app\modules\GestionUsuarios\formModels;

use yii\base\Model;

class MenuForm extends Model
{
    public string $idModulo = '';
    public string $nombre = '';
    public string $ruta = '';
    public string $icono = 'fas fa-circle';
    public string $codigoPermiso = '';

    public function rules(): array
    {
        return [
            [['idModulo', 'nombre', 'icono'], 'required'],
            [['idModulo', 'nombre', 'ruta', 'icono', 'codigoPermiso'], 'trim'],
            [['idModulo'], 'string', 'max' => 36],
            [['nombre', 'ruta'], 'string', 'max' => 500],
            [['icono', 'codigoPermiso'], 'string', 'max' => 50],
        ];
    }
}
