<?php

namespace app\modules\Planificacion\formModels;

use yii\base\Model;

class LlavePresupuestariaForm extends Model
{
    public string $idUe = '';
    public string $idPrograma = '';
    public string $idProyecto = '';
    public string $idActividad = '';
    public string $llave = '';
    public string $descripcion = '';
    public string $fechaInicio = '';

    public function rules(): array
    {
        return [
            [['idUe', 'idPrograma', 'idProyecto', 'idActividad', 'fechaInicio'], 'required'],
            [['idUe', 'idPrograma', 'idProyecto', 'idActividad'], 'string', 'max' => 36],
            [['fechaInicio'], 'safe'],
            [['llave'], 'string', 'max' => 200],
            [['descripcion'], 'string', 'max' => 500],
            [['descripcion'], 'default', 'value' => ''],
        ];
    }
}