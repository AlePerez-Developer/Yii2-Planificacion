<?php

namespace app\modules\Planificacion\formModels;

use yii\base\Model;

class ProgramacionIndicadorTrimestralForm extends Model
{
    public string $idIndicador = '';
    public string $tipo = '';
    public string $idObjEspecifico = '';
    public string $idProgramacionMetaLLlave = '';
    public string $idLlavePresupuestaria = '';
    public int $metaPrimerTrimestre = 0;
    public int $metaSegundoTrimestre = 0;
    public int $metaTercerTrimestre = 0;
    public int $metaCuartoTrimestre = 0;

    public function rules(): array
    {
        return [
            [['idIndicador', 'tipo'], 'required'],
            [['idIndicador', 'idObjEspecifico', 'idProgramacionMetaLLlave', 'idLlavePresupuestaria'], 'string', 'max' => 36],
            [['tipo'], 'in', 'range' => ['estrategico', 'presupuestario']],
            [[
                'metaPrimerTrimestre',
                'metaSegundoTrimestre',
                'metaTercerTrimestre',
                'metaCuartoTrimestre',
            ], 'filter', 'filter' => 'intval'],
            [[
                'metaPrimerTrimestre',
                'metaSegundoTrimestre',
                'metaTercerTrimestre',
                'metaCuartoTrimestre',
            ], 'integer', 'min' => 0],
        ];
    }
}
