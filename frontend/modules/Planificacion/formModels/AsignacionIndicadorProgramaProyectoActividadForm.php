<?php

namespace app\modules\Planificacion\formModels;

use yii\base\Model;

/**
 * @property string $idIndicador
 * @property string $idGestion
 * @property string $idPrograma
 * @property string $idProyecto
 * @property string $idActividad
 * @property string $tipo
 */
class AsignacionIndicadorProgramaProyectoActividadForm extends Model
{
    public const TIPO_ESTRATEGICO = 'estrategico';
    public const TIPO_PRESUPUESTARIO = 'presupuestario';

    public string $idIndicador = '';
    public string $idGestion = '';
    public string $idPrograma = '';
    public string $idProyecto = '';
    public string $idActividad = '';
    public string $tipo = self::TIPO_ESTRATEGICO;

    public function rules(): array
    {
        return [
            [['idIndicador', 'idGestion', 'idPrograma', 'idProyecto', 'idActividad'], 'required'],
            [['idIndicador', 'idGestion', 'idPrograma', 'idProyecto', 'idActividad'], 'string', 'max' => 36],
            [['tipo'], 'in', 'range' => [self::TIPO_ESTRATEGICO, self::TIPO_PRESUPUESTARIO]],
            [['idIndicador', 'idGestion', 'idPrograma', 'idProyecto', 'idActividad', 'tipo'], 'trim'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'idIndicador' => 'Indicador',
            'idPrograma' => 'Programa',
            'idProyecto' => 'Proyecto',
            'idActividad' => 'Actividad',
        ];
    }
}
