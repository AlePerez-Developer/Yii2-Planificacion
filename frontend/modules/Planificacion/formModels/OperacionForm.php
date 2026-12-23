<?php

namespace app\modules\Planificacion\formModels;

use app\modules\Planificacion\models\Operacion;
use yii\base\Model;

class OperacionForm extends Model
{
    public string $codigo = '';
    public string $descripcion = '';
    public string $idObjEspecifico = '';
    public string $idLlavePresupuestaria = '';
    public string $idIndicador = '';
    public string $tipoOperacion = '0';

    public function rules(): array
    {
        return [
            [[
                'codigo',
                'descripcion',
                'idObjEspecifico',
                'idLlavePresupuestaria',
                'idIndicador',
                'tipoOperacion',
            ], 'required'],
            [['codigo', 'descripcion', 'idObjEspecifico', 'idLlavePresupuestaria', 'idIndicador', 'tipoOperacion'], 'trim'],
            [['idObjEspecifico', 'idLlavePresupuestaria', 'idIndicador'], 'string', 'max' => 36],
            [['codigo'], 'match', 'pattern' => '/^\d{2}$/', 'message' => 'El código debe tener exactamente dos dígitos.'],
            [['descripcion'], 'string', 'max' => 500],
            [['tipoOperacion'], 'in', 'range' => ['0', '1', 0, 1]],
        ];
    }

    public function tipoOperacion(): int
    {
        return (int)$this->tipoOperacion === Operacion::TIPO_INVERSION
            ? Operacion::TIPO_INVERSION
            : Operacion::TIPO_FUNCIONAMIENTO;
    }
}
