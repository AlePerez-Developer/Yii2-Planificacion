<?php

namespace app\modules\Planificacion\formModels;

use yii\base\Model;

/**
 * @property string $idIndicador
 * @property string $idPrograma
 * @property string $idProyecto
 * @property string $idActividad
 */
class AsignacionIndicadorProgramaProyectoActividadForm extends Model
{
    public string $idIndicador = '';
    public string $idPrograma = '';
    public string $idProyecto = '';
    public string $idActividad = '';

    public function rules(): array
    {
        return [
            [['idIndicador', 'idPrograma', 'idProyecto', 'idActividad'], 'required'],
            [['idIndicador', 'idPrograma', 'idProyecto', 'idActividad'], 'string', 'max' => 36],
            [['idIndicador', 'idPrograma', 'idProyecto', 'idActividad'], 'trim'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'idIndicador' => 'Indicador estratégico',
            'idPrograma' => 'Programa',
            'idProyecto' => 'Proyecto',
            'idActividad' => 'Actividad',
        ];
    }
}
