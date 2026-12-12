<?php

namespace app\modules\Planificacion\services;

use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use app\modules\Planificacion\formModels\ProgramacionIndicadorMetaGestionForm;
use app\modules\Planificacion\models\IndicadorEstrategico;
use app\modules\Planificacion\models\PlanEstrategicoInstitucionalGestion;
use app\modules\Planificacion\models\ProgramacionIndicadorGestion;
use app\modules\Planificacion\models\ProgramacionIndicadorMetaGestion;
use app\modules\Planificacion\models\ProgramacionIndicadorMetaLlave;
use app\modules\Planificacion\models\ProgramacionIndicadorTrimestre;
use common\models\Estado;
use Yii;
use yii\db\Exception;
use yii\db\Expression;
use yii\db\Query;

class ProgramacionIndicadorMetaGestionService
{
    public function listarIndicadores(): array
    {
        $idPei = Yii::$app->contexto->getPei();

        $data = IndicadorEstrategico::listAll()
            ->andWhere(['O.IdPei' => $idPei])
            ->orderBy(['IE.Codigo' => SORT_ASC])
            ->asArray()
            ->all();

        $sumas = ProgramacionIndicadorMetaGestion::find()
            ->alias('pg')
            ->select([
                'pg.IdIndicador',
                'MetaProgramada' => new Expression('ISNULL(SUM(pg.Meta), 0)'),
            ])
            ->innerJoin(['g' => PlanEstrategicoInstitucionalGestion::tableName()], 'g.IdGestion = pg.IdGestion')
            ->where(['g.IdPei' => $idPei])
            ->andWhere(['<>', 'g.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->groupBy(['pg.IdIndicador'])
            ->asArray()
            ->all();

        $map = [];
        foreach ($sumas as $suma) {
            $map[strtoupper(trim((string)$suma['IdIndicador']))] = (int)$suma['MetaProgramada'];
        }

        foreach ($data as &$row) {
            $clave = strtoupper(trim((string)($row['IdIndicador'] ?? '')));
            $row['MetaProgramada'] = $map[$clave] ?? 0;
        }
        unset($row);

        return ResponseHelper::success($data, 'Listado de indicadores estratégicos obtenido.');
    }

    /**
     * @throws ValidationException
     */
    public function listarGestionesPorIndicador(string $idIndicador): array
    {
        $indicador = $this->obtenerIndicadorValidado($idIndicador);
        $idPei = Yii::$app->contexto->getPei();
        if ($idPei === '') {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'No se ha definido el PEI activo.',
                400
            );
        }

        $gestiones = PlanEstrategicoInstitucionalGestion::listAll()
            ->andWhere(['G.IdPei' => $idPei])
            ->orderBy(['G.Gestion' => SORT_ASC])
            ->asArray()
            ->all();

        $programadas = ProgramacionIndicadorMetaGestion::find()
            ->select(['IdGestion', 'IdProgramacionMetagestion', 'Meta'])
            ->where(['IdIndicador' => $idIndicador])
            ->asArray()
            ->all();

        $porGestion = [];
        foreach ($programadas as $item) {
            $porGestion[$item['IdGestion']] = $item;
        }

        $metaIndicador = (int)($indicador->indicador->Meta ?? 0);
        $totalProgramado = 0;

        foreach ($gestiones as &$gestion) {
            $prog = $porGestion[$gestion['IdGestion']] ?? null;
            $meta = $prog ? (int)$prog['Meta'] : 0;
            $totalProgramado += $meta;
            $gestion['Meta'] = $meta;
            $gestion['IdProgramacionMetagestion'] = $prog['IdProgramacionMetagestion'] ?? null;
            $gestion['IdProgramcion'] = $gestion['IdProgramacionMetagestion'];
            $gestion['TieneProgramacion'] = $prog ? 1 : 0;
        }
        unset($gestion);

        return ResponseHelper::success([
            'metaIndicador' => $metaIndicador,
            'metaProgramada' => $totalProgramado,
            'pendiente' => max(0, $metaIndicador - $totalProgramado),
            'gestiones' => $gestiones,
        ], 'Listado de gestiones obtenido.');
    }

    /**
     * @throws Exception
     * @throws ValidationException
     */
    public function guardarMeta(ProgramacionIndicadorMetaGestionForm $form): array
    {
        $indicador = $this->obtenerIndicadorValidado($form->idIndicador);
        $gestion = $this->obtenerGestionValidada($form->idGestion);

        $metaNueva = (int)$form->meta;
        if ($metaNueva < 0) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'La meta no puede ser negativa.',
                400
            );
        }

        $metaIndicador = (int)($indicador->indicador->Meta ?? 0);
        $sumaOtras = (int)ProgramacionIndicadorMetaGestion::find()
            ->where(['IdIndicador' => $form->idIndicador])
            ->andWhere(['<>', 'IdGestion', $form->idGestion])
            ->sum('Meta');

        if (($sumaOtras + $metaNueva) > $metaIndicador) {
            $disponible = max(0, $metaIndicador - $sumaOtras);
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'La meta programada supera la meta del indicador. Disponible: ' . $this->formatoMeta($disponible) . '.',
                400
            );
        }

        $modelo = ProgramacionIndicadorMetaGestion::listOne($form->idIndicador, $form->idGestion);
        $metaActual = $modelo ? (int)$modelo->Meta : 0;

        if ($metaNueva < $metaActual) {
            $this->validarReduccionMeta($form->idIndicador, $form->idGestion);
        }

        if (!$modelo) {
            $modelo = new ProgramacionIndicadorMetaGestion([
                'IdIndicador' => $form->idIndicador,
                'IdGestion' => $gestion->IdGestion,
            ]);
        }

        $modelo->Meta = $metaNueva;

        if (!$modelo->validate()) {
            throw new ValidationException(
                Yii::$app->params['ERROR_VALIDACION_MODELO'],
                $modelo->getErrors(),
                500
            );
        }

        if (!$modelo->save(false)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_EJECUCION_SQL'],
                $modelo->getErrors(),
                500
            );
        }

        $metaProgramada = (int)ProgramacionIndicadorMetaGestion::find()
            ->alias('pg')
            ->innerJoin(['g' => PlanEstrategicoInstitucionalGestion::tableName()], 'g.IdGestion = pg.IdGestion')
            ->where(['pg.IdIndicador' => $form->idIndicador])
            ->andWhere(['g.IdPei' => Yii::$app->contexto->getPei()])
            ->andWhere(['<>', 'g.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->sum('pg.Meta');

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => [
                'idProgramacionMetagestion' => $modelo->IdProgramacionMetagestion,
                'idProgramcion' => $modelo->IdProgramacionMetagestion,
                'meta' => $metaNueva,
                'metaIndicador' => $metaIndicador,
                'metaProgramada' => $metaProgramada,
                'pendiente' => max(0, $metaIndicador - $metaProgramada),
                'completo' => $metaProgramada >= $metaIndicador && $metaIndicador > 0,
            ],
        ];
    }

    /**
     * @throws ValidationException
     */
    private function validarReduccionMeta(string $idIndicador, string $idGestion): void
    {
        $tieneAnual = ProgramacionIndicadorMetaLlave::find()
            ->alias('pl')
            ->innerJoin(['mg' => ProgramacionIndicadorMetaGestion::tableName()], 'mg.IdProgramacionMetagestion = pl.IdProgramacionMetagestion')
            ->where([
                'mg.IdIndicador' => $idIndicador,
                'mg.IdGestion' => $idGestion,
            ])
            ->andWhere(['<>', 'pl.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->exists();

        $tieneTrimestralNueva = (new Query())
            ->from(['t' => 'pei.Programaciones_Indicadores_Trimestrales'])
            ->innerJoin(['pl' => ProgramacionIndicadorMetaLlave::tableName()], 'pl.IdProgramacionMetaLLlave = t.IdProgramacionMetaLLlave')
            ->innerJoin(['mg' => ProgramacionIndicadorMetaGestion::tableName()], 'mg.IdProgramacionMetagestion = pl.IdProgramacionMetagestion')
            ->where([
                'mg.IdIndicador' => $idIndicador,
                'mg.IdGestion' => $idGestion,
            ])
            ->exists();

        $tieneTrimestralLegacy = ProgramacionIndicadorTrimestre::find()
            ->alias('t')
            ->innerJoin(
                ['p' => ProgramacionIndicadorGestion::tableName()],
                'p.IdProgramacionIndicadorGestion = t.IdProgramacionIndicadorGestion'
            )
            ->where([
                'p.IdIndicadorEstrategico' => $idIndicador,
                'p.IdGestion' => $idGestion,
            ])
            ->exists();

        if ($tieneAnual || $tieneTrimestralNueva || $tieneTrimestralLegacy) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EN_USO'],
                'No se puede reducir la programación global porque ya existe programación anual y/o trimestral. Primero elimine o reinicie esas programaciones.',
                400
            );
        }
    }

    /**
     * @throws ValidationException
     */
    private function obtenerIndicadorValidado(string $idIndicador): IndicadorEstrategico
    {
        $modelo = IndicadorEstrategico::listOne($idIndicador);
        if (!$modelo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'Indicador estratégico no encontrado.',
                404
            );
        }
        return $modelo;
    }

    /**
     * @throws ValidationException
     */
    private function obtenerGestionValidada(string $idGestion): PlanEstrategicoInstitucionalGestion
    {
        $modelo = PlanEstrategicoInstitucionalGestion::find()
            ->where(['IdGestion' => $idGestion])
            ->andWhere(['<>', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();

        if (!$modelo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'Gestión no encontrada.',
                404
            );
        }

        if ($modelo->IdPei !== Yii::$app->contexto->getPei()) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'La gestión no pertenece al PEI activo.',
                400
            );
        }

        return $modelo;
    }

    private function formatoMeta(int $valor): string
    {
        return (string)$valor;
    }
}