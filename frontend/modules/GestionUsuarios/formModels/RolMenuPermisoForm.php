<?php

namespace app\modules\GestionUsuarios\formModels;

use yii\base\Model;

class RolMenuPermisoForm extends Model
{
    public string $idRol = '';
    /** @var array<int, array{idMenu: string, idPermiso: string}> */
    public array $asignaciones = [];

    public function rules(): array
    {
        return [
            [['idRol'], 'required'],
            [['idRol'], 'string', 'max' => 36],
            [['asignaciones'], 'safe'],
        ];
    }
}
