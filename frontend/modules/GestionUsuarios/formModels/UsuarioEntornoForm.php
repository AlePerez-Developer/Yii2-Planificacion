<?php

namespace app\modules\GestionUsuarios\formModels;

use yii\base\Model;

class UsuarioEntornoForm extends Model
{
    public string $idUsuario = '';
    public string $idModulo = '';
    public string $idGestion = '';
    public string $idEstadoPoa = '';
    public string $idUe = '';

    public function rules(): array
    {
        return [
            [['idUsuario', 'idModulo', 'idGestion', 'idEstadoPoa', 'idUe'], 'required'],
            [['idUsuario', 'idModulo', 'idGestion', 'idEstadoPoa', 'idUe'], 'trim'],
            [['idUsuario', 'idModulo', 'idGestion', 'idEstadoPoa', 'idUe'], 'string', 'max' => 36],
        ];
    }
}
