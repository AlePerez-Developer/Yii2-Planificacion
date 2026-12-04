<?php

namespace app\modules\Planificacion\formModels;

use yii\base\Model;

class ObjetivoInstitucionalForm extends Model
{
    public string $idObjEstrategico;
    public string $codigo;
    public string $objetivo;
    public string $idGestion;

    public function rules(): array
    {
        return [
            [['idObjEstrategico', 'codigo', 'objetivo', 'idGestion'], 'required'],
            [['idObjEstrategico', 'idGestion'], 'string', 'max' => 36],
            [['codigo'], 'match', 'pattern' => '/^\d{2}$/', 'message' => 'El código debe tener exactamente 2 dígitos.'],
            [['objetivo'], 'string', 'min' => 2, 'max' => 500],
        ];
    }
}