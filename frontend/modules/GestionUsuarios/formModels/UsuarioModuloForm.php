<?php

namespace app\modules\GestionUsuarios\formModels;

use yii\base\Model;

class UsuarioModuloForm extends Model
{
    public string $idUsuario = '';
    public array $modulos = [];

    public function rules(): array
    {
        return [
            [['idUsuario'], 'required'],
            [['idUsuario'], 'string', 'max' => 36],
            [['modulos'], 'safe'],
        ];
    }
}
