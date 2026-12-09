<?php

namespace app\modules\GestionUsuarios\formModels;

use yii\base\Model;

class UsuarioForm extends Model
{
    public string $idPersona = '';
    public string $codigoUsuario = '';
    public string $nick = '';
    public string $tokenPortal = '';
    public string $ultimoAcceso = '';

    public function rules(): array
    {
        return [
            [['idPersona', 'codigoUsuario', 'nick', 'tokenPortal'], 'required'],
            [['idPersona', 'codigoUsuario', 'nick', 'tokenPortal', 'ultimoAcceso'], 'trim'],
            [['idPersona', 'codigoUsuario'], 'string', 'max' => 50],
            [['nick', 'tokenPortal', 'ultimoAcceso'], 'string', 'max' => 500],
        ];
    }
}
