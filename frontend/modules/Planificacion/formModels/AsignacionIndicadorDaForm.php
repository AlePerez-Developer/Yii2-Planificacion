<?php

namespace app\modules\Planificacion\formModels;

use yii\base\Model;

/**
 * @property string $idIndicador
 * @property string $idDa
 * @property string $idGestion
 * @property string $tipo
 */
class AsignacionIndicadorDaForm extends Model
{
    public const TIPO_ESTRATEGICO = 'estrategico';
    public const TIPO_PRESUPUESTARIO = 'presupuestario';

    public string $idIndicador = '';
    public string $idDa = '';
    public string $idGestion = '';
    public string $tipo = self::TIPO_ESTRATEGICO;

    public function rules(): array
    {
        return [
            [['idIndicador', 'idDa', 'idGestion'], 'required'],
            [['idIndicador', 'idDa', 'idGestion'], 'string', 'max' => 36],
            [['tipo'], 'in', 'range' => [self::TIPO_ESTRATEGICO, self::TIPO_PRESUPUESTARIO]],
            [['idIndicador', 'idDa', 'idGestion', 'tipo'], 'trim'],
        ];
    }
}