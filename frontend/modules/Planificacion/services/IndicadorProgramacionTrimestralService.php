<?php

namespace app\modules\Planificacion\services;

use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use app\modules\Planificacion\formModels\ProgramacionIndicadorTrimestralForm;
use app\modules\Planificacion\models\AsignacionIndicadorProgramaProyectoActividad;
use app\modules\Planificacion\models\Da;
use app\modules\Planificacion\models\IndicadorEstrategico;
use app\modules\Planificacion\models\IndicadorPresupuestario;
use app\modules\Planificacion\models\LlavePresupuestaria;
use app\modules\Planificacion\models\ObjetivoEspecifico;
use app\modules\Planificacion\models\ProgramacionIndicadorMetaGestion;
use app\modules\Planificacion\models\ProgramacionIndicadorMetaLlave;
use app\modules\Planificacion\models\ProgramacionIndicadorTrimestral;
use app\modules\Planificacion\models\Proyecto;
use app\modules\Planificacion\models\UnidadEjecutora;
use common\models\Estado;
use Yii;
use yii\db\Exception;
use yii\db\Expression;

class IndicadorProgramacionTrimestralService
{
    public function obtenerObjetivo(string $idObjEspecifico): array
    {
        $objetivo = ObjetivoEspecifico::listOne($idObjEspecifico);
        if (!$objetivo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontró el objetivo específico.',
                404
            );
        }

        $institucional = $objetivo->objetivosInstitucionales;
        $estrategico = $institucional?->objetivosEstrategicos;
        $gestion = Yii::$app->userContext->gestionActiva();

        return [
            'IdObjEspecifico' => $objetivo->IdObjEspecifico,
            'Codigo' => $objetivo->Codigo,
            'Objetivo' => $objetivo->Objetivo,
            'Compuesto' => $objetivo->Codigo,
            'IdObjInstitucional' => $objetivo->IdObjInstitucional,
            'IdObjEstrategico' => $institucional->IdObjEstrategico ?? '',
            'ObjetivoInstitucional' => $institucional->Objetivo ?? '',
            'ObjetivoEstrategico' => $estrategico->Objetivo ?? '',
            'IdGestion' => (string)($gestion?->IdGestion ?? ''),
            'Gestion' => $gestion?->Gestion ?? '',
        ];
    }

    public function listarIndicadores(string $idObjEspecifico): array
    {
        $objetivo = ObjetivoEspecifico::listOne($idObjEspecifico);
        if (!$objetivo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontró el objetivo específico.',
                404
            );
        }

        $idGestion = $this->idGestionActiva();
        $institucional = $objetivo->objetivosInstitucionales;
        $idObjInstitucional = (string)$objetivo->IdObjInstitucional;
        $idObjEstrategico = (string)($institucional->IdObjEstrategico ?? '');

        $estrategicos = [];
        if ($idObjEstrategico !== '') {
            $estrategicos = IndicadorEstrategico::listAll()
                ->andWhere(['IE.IdObjEstrategico' => $idObjEstrategico])
                ->andWhere(['IE.CodigoEstado' => Estado::ESTADO_VIGENTE])
                ->orderBy(['IE.Codigo' => SORT_ASC])
                ->asArray()
                ->all();
        }

        $presupuestarios = IndicadorPresupuestario::listAll($idGestion)
            ->andWhere(['IP.IdObjInstitucional' => $idObjInstitucional])
            ->andWhere(['IP.CodigoEstado' => Estado::ESTADO_VIGENTE])
            ->orderBy(['IP.Codigo' => SORT_ASC])
            ->asArray()
            ->all();

        $ids = [];
        foreach ($estrategicos as $row) {
            $ids[] = (string)$row['IdIndicador'];
        }
        foreach ($presupuestarios as $row) {
            $ids[] = (string)$row['IdIndicador'];
        }

        $totales = $this->totalesTrimestralesPorIndicador($ids, $idGestion);

        $data = [];
        foreach ($estrategicos as $row) {
            $data[] = $this->mapearIndicador($row, 'estrategico', $totales);
        }
        foreach ($presupuestarios as $row) {
            $data[] = $this->mapearIndicador($row, 'presupuestario', $totales);
        }

        return ResponseHelper::success($data, 'Indicadores del objetivo específico obtenidos.');
    }

    public function listarLlaves(string $idIndicador, string $tipo, string $idObjEspecifico = ''): array
    {
        $idGestion = $this->idGestionActiva();
        $this->validarIndicador($idIndicador, $tipo, $idGestion);

        if ($tipo === 'estrategico') {
            $data = $this->llavesEstrategicas($idIndicador, $idGestion);
        } else {
            $data = $this->llavesPresupuestarias($idIndicador, $idGestion);
        }

        return ResponseHelper::success($data, 'Llaves para programación trimestral obtenidas.');
    }

    /**
     * @throws Exception
     * @throws ValidationException
     */
    public function guardarTrimestre(ProgramacionIndicadorTrimestralForm $form): array
    {
        $idGestion = $this->idGestionActiva();
        $this->validarIndicador($form->idIndicador, $form->tipo, $idGestion);

        $metaLlave = $this->obtenerOCrearMetaLlave($form, $idGestion);
        $this->asegurarMetaLlaveDelIndicador($metaLlave, $form->idIndicador, $idGestion);

        $suma = $form->metaPrimerTrimestre
            + $form->metaSegundoTrimestre
            + $form->metaTercerTrimestre
            + $form->metaCuartoTrimestre;

        if ($form->tipo === 'estrategico') {
            $metaAnual = (int)($metaLlave->Meta ?? 0);
            if ($suma > $metaAnual) {
                throw new ValidationException(
                    Yii::$app->params['ERROR_ENVIO_DATOS'],
                    "La suma trimestral ({$suma}) no puede superar la meta anual de la llave ({$metaAnual}).",
                    400
                );
            }
        }

        $idUsuario = (string)(Yii::$app->user->identity->IdUsuario ?? '');
        $modelo = ProgramacionIndicadorTrimestral::findOrCreate($metaLlave->IdProgramacionMetaLLlave, $idUsuario);
        $modelo->MetaPrimerTrimestre = $form->metaPrimerTrimestre;
        $modelo->MetaSegundoTrimestre = $form->metaSegundoTrimestre;
        $modelo->MetaTercerTrimestre = $form->metaTercerTrimestre;
        $modelo->MetaCuartoTrimestre = $form->metaCuartoTrimestre;
        $modelo->CodigoEstado = Estado::ESTADO_VIGENTE;
        $modelo->IdUsuario = $idUsuario;

        if (!$modelo->validate() || !$modelo->save(false)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_VALIDACION_MODELO'],
                $modelo->getErrors(),
                422
            );
        }

        if ($form->tipo === 'presupuestario') {
            $metaLlave->Meta = $suma;
            $metaLlave->IdUsuario = $idUsuario;
            $metaLlave->save(false);
            $this->recalcularMetaGestion($form->idIndicador, $idGestion);
        }

        $resumen = $this->resumenIndicador($form->idIndicador, $form->tipo, $idGestion);
        $estadoLlave = $this->estadoDesdeTotales(
            $form->tipo === 'estrategico' ? (int)$metaLlave->Meta : $suma,
            $suma
        );

        return ResponseHelper::success([
            'IdProgramacionTrimestral' => $modelo->IdProgramacionTrimestral,
            'IdProgramacionMetaLLlave' => $metaLlave->IdProgramacionMetaLLlave,
            'IdLlavePresupuestaria' => $metaLlave->IdLlavePresupuestaria,
            'TotalTrimestres' => $suma,
            'MetaAnualLlave' => $form->tipo === 'estrategico' ? (int)$metaLlave->Meta : $suma,
            'EstadoLlave' => $estadoLlave,
            'MetaAnual' => $resumen['MetaAnual'],
            'MetaTrimestral' => $resumen['MetaTrimestral'],
            'T1' => $resumen['T1'],
            'T2' => $resumen['T2'],
            'T3' => $resumen['T3'],
            'T4' => $resumen['T4'],
            'EstadoProgramacion' => $resumen['EstadoProgramacion'],
        ], Yii::$app->params['PROCESO_CORRECTO']);
    }

    /**
     * @throws Exception
     * @throws ValidationException
     */
    public function cambiarEstadoLlave(ProgramacionIndicadorTrimestralForm $form): array
    {
        if ($form->tipo !== 'presupuestario') {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'Solo los indicadores presupuestarios permiten agregar o quitar llaves.',
                400
            );
        }

        $idGestion = $this->idGestionActiva();
        $this->validarIndicador($form->idIndicador, $form->tipo, $idGestion);
        $idUsuario = (string)(Yii::$app->user->identity->IdUsuario ?? '');

        $metaGestion = ProgramacionIndicadorMetaGestion::findOrCreate($form->idIndicador, $idGestion);
        if ($metaGestion->isNewRecord) {
            $metaGestion->Meta = 0;
            if (!$metaGestion->save(false)) {
                throw new ValidationException(Yii::$app->params['ERROR_EJECUCION_SQL'], $metaGestion->getErrors(), 500);
            }
        }

        $metaLlave = ProgramacionIndicadorMetaLlave::find()
            ->where([
                'IdProgramacionMetagestion' => $metaGestion->IdProgramacionMetagestion,
                'IdLlavePresupuestaria' => $form->idLlavePresupuestaria,
            ])
            ->one();

        if ($metaLlave && $metaLlave->CodigoEstado !== Estado::ESTADO_ELIMINADO) {
            $metaLlave->CodigoEstado = Estado::ESTADO_ELIMINADO;
            $metaLlave->IdUsuario = $idUsuario;
            $metaLlave->save(false);

            $trimestre = ProgramacionIndicadorTrimestral::listOneByMetaLlave($metaLlave->IdProgramacionMetaLLlave);
            if ($trimestre) {
                $trimestre->eliminar();
                $trimestre->IdUsuario = $idUsuario;
                $trimestre->save(false);
            }

            $this->recalcularMetaGestion($form->idIndicador, $idGestion);
            $resumen = $this->resumenIndicador($form->idIndicador, $form->tipo, $idGestion);

            return ResponseHelper::success(array_merge(['Asignado' => 0], $resumen), 'Llave retirada de la programación.');
        }

        if (!$this->llaveCumpleAippa($form->idIndicador, $form->idLlavePresupuestaria, $idGestion)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'La llave no cumple con la asignación Programa-Proyecto-Actividad del indicador.',
                400
            );
        }

        if (!$metaLlave) {
            $metaLlave = new ProgramacionIndicadorMetaLlave([
                'IdProgramacionMetagestion' => $metaGestion->IdProgramacionMetagestion,
                'IdLlavePresupuestaria' => $form->idLlavePresupuestaria,
                'Meta' => 0,
                'CodigoEstado' => Estado::ESTADO_VIGENTE,
                'IdUsuario' => $idUsuario,
            ]);
        } else {
            $metaLlave->CodigoEstado = Estado::ESTADO_VIGENTE;
            $metaLlave->Meta = 0;
            $metaLlave->IdUsuario = $idUsuario;
        }

        if (($metaLlave->isNewRecord && !$metaLlave->validate()) || !$metaLlave->save(false)) {
            throw new ValidationException(Yii::$app->params['ERROR_VALIDACION_MODELO'], $metaLlave->getErrors(), 422);
        }

        $trimestre = ProgramacionIndicadorTrimestral::findOrCreate($metaLlave->IdProgramacionMetaLLlave, $idUsuario);
        $trimestre->CodigoEstado = Estado::ESTADO_VIGENTE;
        if (!$trimestre->save(false)) {
            throw new ValidationException(Yii::$app->params['ERROR_EJECUCION_SQL'], $trimestre->getErrors(), 500);
        }

        $resumen = $this->resumenIndicador($form->idIndicador, $form->tipo, $idGestion);

        return ResponseHelper::success(array_merge([
            'Asignado' => 1,
            'IdProgramacionMetaLLlave' => $metaLlave->IdProgramacionMetaLLlave,
        ], $resumen), 'Llave programada.');
    }

    private function mapearIndicador(array $row, string $tipo, array $totales): array
    {
        $indicador = $row['indicador'] ?? [];
        $id = (string)($row['IdIndicador'] ?? '');
        $clave = strtoupper($id);
        $metaTrim = (int)($totales[$clave]['MetaTrimestral'] ?? 0);
        if ($tipo === 'presupuestario') {
            $metaAnual = $metaTrim;
        } else {
            $metaAnual = (int)($totales[$clave]['MetaAnual'] ?? 0);
        }

        return [
            'IdIndicador' => $id,
            'Tipo' => $tipo,
            'Codigo' => $row['Codigo'] ?? '',
            'Descripcion' => $indicador['Descripcion'] ?? ($row['Descripcion'] ?? ''),
            'MetaAnual' => $metaAnual,
            'MetaTrimestral' => $metaTrim,
            'T1' => (int)($totales[$clave]['T1'] ?? 0),
            'T2' => (int)($totales[$clave]['T2'] ?? 0),
            'T3' => (int)($totales[$clave]['T3'] ?? 0),
            'T4' => (int)($totales[$clave]['T4'] ?? 0),
            'EstadoProgramacion' => $this->estadoDesdeTotales($metaAnual, $metaTrim),
            'indicador' => $indicador,
            'accionEstrategica' => $row['accionEstrategica'] ?? null,
            'objetivoInstitucional' => $row['objetivoInstitucional'] ?? null,
        ];
    }

    private function llavesEstrategicas(string $idIndicador, string $idGestion): array
    {
        $query = ProgramacionIndicadorMetaLlave::find()
            ->alias('pl')
            ->select([
                'pl.IdProgramacionMetaLLlave',
                'pl.IdLlavePresupuestaria',
                'pl.Meta',
                'L.Llave',
                'Descripcion' => new Expression("CONCAT(Ld.Da, '-', Lu.Ue, ' ', Lu.Descripcion)"),
                't.IdProgramacionTrimestral',
                't.MetaPrimerTrimestre',
                't.MetaSegundoTrimestre',
                't.MetaTercerTrimestre',
                't.MetaCuartoTrimestre',
            ])
            ->innerJoin(['mg' => ProgramacionIndicadorMetaGestion::tableName()], 'mg.IdProgramacionMetagestion = pl.IdProgramacionMetagestion')
            ->innerJoin(['L' => LlavePresupuestaria::tableName()], 'L.IdLlavePresupuestaria = pl.IdLlavePresupuestaria')
            ->innerJoin(['Lu' => UnidadEjecutora::tableName()], 'Lu.IdUe = L.IdUe')
            ->innerJoin(['Ld' => Da::tableName()], 'Ld.IdDa = Lu.IdDa')
            ->leftJoin(
                ['t' => ProgramacionIndicadorTrimestral::tableName()],
                "t.IdProgramacionMetaLLlave = pl.IdProgramacionMetaLLlave AND t.CodigoEstado <> '" . Estado::ESTADO_ELIMINADO . "'"
            )
            ->where([
                'mg.IdIndicador' => $idIndicador,
                'mg.IdGestion' => $idGestion,
            ])
            ->andWhere(['!=', 'pl.CodigoEstado', Estado::ESTADO_ELIMINADO]);

        $rows = $query->orderBy(['L.Llave' => SORT_ASC])->asArray()->all();

        return $this->enriquecerLlaves($rows, 'estrategico', true);
    }

    private function llavesPresupuestarias(string $idIndicador, string $idGestion): array
    {
        $candidatas = LlavePresupuestaria::find()
            ->alias('lp')
            ->select([
                'lp.IdLlavePresupuestaria',
                'lp.Llave',
                'Descripcion' => new Expression("CONCAT(d.Da, '-', ue.Ue, ' ', ue.Descripcion)"),
                'pl.IdProgramacionMetaLLlave',
                'pl.Meta',
                't.IdProgramacionTrimestral',
                't.MetaPrimerTrimestre',
                't.MetaSegundoTrimestre',
                't.MetaTercerTrimestre',
                't.MetaCuartoTrimestre',
            ])
            ->innerJoin(['ue' => UnidadEjecutora::tableName()], 'ue.IdUe = lp.IdUe AND ue.CodigoEstado <> :estUe', [':estUe' => Estado::ESTADO_ELIMINADO])
            ->innerJoin(['d' => Da::tableName()], 'd.IdDa = ue.IdDa')
            ->innerJoin(['pr' => Proyecto::tableName()], 'pr.IdProyecto = lp.IdProyecto AND pr.CodigoEstado <> :estPr', [':estPr' => Estado::ESTADO_ELIMINADO])
            ->innerJoin(
                ['aippa' => AsignacionIndicadorProgramaProyectoActividad::tableName()],
                'aippa.IdIndicador = :idInd AND aippa.IdGestion = :idGes'
                . ' AND aippa.IdProyecto = lp.IdProyecto'
                . ' AND aippa.IdActividad = lp.IdActividad'
                . ' AND aippa.CodigoEstado = :estAippa',
                [
                    ':idInd' => $idIndicador,
                    ':idGes' => $idGestion,
                    ':estAippa' => Estado::ESTADO_VIGENTE,
                ]
            )
            ->leftJoin(
                ['mg' => ProgramacionIndicadorMetaGestion::tableName()],
                'mg.IdIndicador = :idIndMg AND mg.IdGestion = :idGesMg',
                [':idIndMg' => $idIndicador, ':idGesMg' => $idGestion]
            )
            ->leftJoin(
                ['pl' => ProgramacionIndicadorMetaLlave::tableName()],
                "pl.IdProgramacionMetagestion = mg.IdProgramacionMetagestion AND pl.IdLlavePresupuestaria = lp.IdLlavePresupuestaria AND pl.CodigoEstado <> '" . Estado::ESTADO_ELIMINADO . "'"
            )
            ->leftJoin(
                ['t' => ProgramacionIndicadorTrimestral::tableName()],
                "t.IdProgramacionMetaLLlave = pl.IdProgramacionMetaLLlave AND t.CodigoEstado <> '" . Estado::ESTADO_ELIMINADO . "'"
            )
            ->where(['!=', 'lp.CodigoEstado', Estado::ESTADO_ELIMINADO]);

        $candidatas = $candidatas
            ->orderBy(['lp.Llave' => SORT_ASC])
            ->asArray()
            ->all();

        return $this->enriquecerLlaves($candidatas, 'presupuestario', false);
    }

    private function enriquecerLlaves(array $rows, string $tipo, bool $siempreAsignada): array
    {
        foreach ($rows as &$row) {
            $t1 = (int)($row['MetaPrimerTrimestre'] ?? 0);
            $t2 = (int)($row['MetaSegundoTrimestre'] ?? 0);
            $t3 = (int)($row['MetaTercerTrimestre'] ?? 0);
            $t4 = (int)($row['MetaCuartoTrimestre'] ?? 0);
            $suma = $t1 + $t2 + $t3 + $t4;
            $asignada = $siempreAsignada || !empty($row['IdProgramacionMetaLLlave']);
            $metaAnual = $tipo === 'estrategico' ? (int)($row['Meta'] ?? 0) : $suma;
            $row['Asignado'] = $asignada ? 1 : 0;
            $row['MetaPrimerTrimestre'] = $t1;
            $row['MetaSegundoTrimestre'] = $t2;
            $row['MetaTercerTrimestre'] = $t3;
            $row['MetaCuartoTrimestre'] = $t4;
            $row['TotalTrimestres'] = $suma;
            $row['MetaAnual'] = $metaAnual;
            $row['EstadoProgramacion'] = $asignada
                ? $this->estadoDesdeTotales($metaAnual, $suma)
                : 'sin-asignar';
            $row['PuedeQuitar'] = $tipo === 'presupuestario' ? 1 : 0;
        }
        unset($row);

        return $rows;
    }

    private function totalesTrimestralesPorIndicador(array $ids, string $idGestion): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = ProgramacionIndicadorMetaGestion::find()
            ->alias('mg')
            ->select([
                'mg.IdIndicador',
                'MetaAnual' => new Expression('ISNULL(MAX(mg.Meta), 0)'),
                'T1' => new Expression('ISNULL(SUM(ISNULL(t.MetaPrimerTrimestre, 0)), 0)'),
                'T2' => new Expression('ISNULL(SUM(ISNULL(t.MetaSegundoTrimestre, 0)), 0)'),
                'T3' => new Expression('ISNULL(SUM(ISNULL(t.MetaTercerTrimestre, 0)), 0)'),
                'T4' => new Expression('ISNULL(SUM(ISNULL(t.MetaCuartoTrimestre, 0)), 0)'),
                'MetaTrimestral' => new Expression(
                    'ISNULL(SUM(ISNULL(t.MetaPrimerTrimestre,0)+ISNULL(t.MetaSegundoTrimestre,0)+ISNULL(t.MetaTercerTrimestre,0)+ISNULL(t.MetaCuartoTrimestre,0)),0)'
                ),
            ])
            ->leftJoin(
                ['pl' => ProgramacionIndicadorMetaLlave::tableName()],
                "pl.IdProgramacionMetagestion = mg.IdProgramacionMetagestion AND pl.CodigoEstado <> '" . Estado::ESTADO_ELIMINADO . "'"
            )
            ->leftJoin(
                ['t' => ProgramacionIndicadorTrimestral::tableName()],
                "t.IdProgramacionMetaLLlave = pl.IdProgramacionMetaLLlave AND t.CodigoEstado <> '" . Estado::ESTADO_ELIMINADO . "'"
            )
            ->where(['mg.IdIndicador' => $ids, 'mg.IdGestion' => $idGestion])
            ->groupBy(['mg.IdIndicador'])
            ->asArray()
            ->all();

        $map = [];
        foreach ($rows as $row) {
            $map[strtoupper((string)$row['IdIndicador'])] = $row;
        }
        return $map;
    }

    private function recalcularMetaGestion(string $idIndicador, string $idGestion): void
    {
        $metaGestion = ProgramacionIndicadorMetaGestion::listOne($idIndicador, $idGestion);
        if (!$metaGestion) {
            return;
        }

        $suma = (int)ProgramacionIndicadorMetaLlave::find()
            ->where(['IdProgramacionMetagestion' => $metaGestion->IdProgramacionMetagestion])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->sum('Meta');

        $metaGestion->Meta = $suma;
        $metaGestion->save(false);
    }

    private function asegurarMetaLlaveDelIndicador(
        ProgramacionIndicadorMetaLlave $metaLlave,
        string $idIndicador,
        string $idGestion
    ): void {
        $gestion = $metaLlave->programacionMetaGestion;
        if (!$gestion
            || strtoupper((string)$gestion->IdIndicador) !== strtoupper($idIndicador)
            || strtoupper((string)$gestion->IdGestion) !== strtoupper($idGestion)
        ) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'La llave no pertenece al indicador o gestión activa.',
                400
            );
        }
    }

    private function llaveCumpleAippa(string $idIndicador, string $idLlave, string $idGestion): bool
    {
        return LlavePresupuestaria::find()
            ->alias('lp')
            ->innerJoin(['pr' => Proyecto::tableName()], 'pr.IdProyecto = lp.IdProyecto')
            ->innerJoin(
                ['aippa' => AsignacionIndicadorProgramaProyectoActividad::tableName()],
                'aippa.IdIndicador = :idInd AND aippa.IdGestion = :idGes'
                . ' AND aippa.IdProyecto = lp.IdProyecto'
                . ' AND aippa.IdActividad = lp.IdActividad'
                . ' AND aippa.CodigoEstado = :est',
                [
                    ':idInd' => $idIndicador,
                    ':idGes' => $idGestion,
                    ':est' => Estado::ESTADO_VIGENTE,
                ]
            )
            ->where(['lp.IdLlavePresupuestaria' => $idLlave])
            ->andWhere(['!=', 'lp.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->exists();
    }

    private function validarIndicador(string $idIndicador, string $tipo, string $idGestion): void
    {
        if ($tipo === 'presupuestario') {
            $modelo = IndicadorPresupuestario::listOne($idIndicador, $idGestion);
            if (!$modelo) {
                throw new ValidationException(
                    Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                    'Indicador presupuestario no encontrado.',
                    404
                );
            }
            return;
        }

        $modelo = IndicadorEstrategico::listOne($idIndicador);
        if (!$modelo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'Indicador estratégico no encontrado.',
                404
            );
        }
    }

    private function estadoDesdeTotales(int $metaAnual, int $metaTrim): string
    {
        if ($metaAnual <= 0 && $metaTrim <= 0) {
            return 'pendiente';
        }
        if ($metaAnual > 0 && $metaTrim >= $metaAnual) {
            return 'completo';
        }
        if ($metaTrim > 0) {
            return 'parcial';
        }
        return 'pendiente';
    }

    private function obtenerOCrearMetaLlave(
        ProgramacionIndicadorTrimestralForm $form,
        string $idGestion
    ): ProgramacionIndicadorMetaLlave {
        if ($form->idProgramacionMetaLLlave !== '') {
            $metaLlave = ProgramacionIndicadorMetaLlave::listOne($form->idProgramacionMetaLLlave);
            if (!$metaLlave || $metaLlave->CodigoEstado === Estado::ESTADO_ELIMINADO) {
                throw new ValidationException(
                    Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                    'No se encontró la programación de la llave.',
                    404
                );
            }
            return $metaLlave;
        }

        if ($form->tipo !== 'presupuestario' || $form->idLlavePresupuestaria === '') {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'Debe indicar la llave a programar.',
                400
            );
        }

        return $this->asegurarAsignacionPresupuestaria($form, $idGestion);
    }

    private function asegurarAsignacionPresupuestaria(
        ProgramacionIndicadorTrimestralForm $form,
        string $idGestion
    ): ProgramacionIndicadorMetaLlave {
        $idUsuario = (string)(Yii::$app->user->identity->IdUsuario ?? '');
        $metaGestion = ProgramacionIndicadorMetaGestion::findOrCreate($form->idIndicador, $idGestion);
        if ($metaGestion->isNewRecord) {
            $metaGestion->Meta = 0;
            if (!$metaGestion->save(false)) {
                throw new ValidationException(Yii::$app->params['ERROR_EJECUCION_SQL'], $metaGestion->getErrors(), 500);
            }
        }

        $metaLlave = ProgramacionIndicadorMetaLlave::find()
            ->where([
                'IdProgramacionMetagestion' => $metaGestion->IdProgramacionMetagestion,
                'IdLlavePresupuestaria' => $form->idLlavePresupuestaria,
            ])
            ->one();

        if ($metaLlave && $metaLlave->CodigoEstado !== Estado::ESTADO_ELIMINADO) {
            return $metaLlave;
        }

        if (!$this->llaveCumpleAippa($form->idIndicador, $form->idLlavePresupuestaria, $idGestion)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'La llave no cumple con la asignación Programa-Proyecto-Actividad del indicador.',
                400
            );
        }

        if (!$metaLlave) {
            $metaLlave = new ProgramacionIndicadorMetaLlave([
                'IdProgramacionMetagestion' => $metaGestion->IdProgramacionMetagestion,
                'IdLlavePresupuestaria' => $form->idLlavePresupuestaria,
                'Meta' => 0,
                'CodigoEstado' => Estado::ESTADO_VIGENTE,
                'IdUsuario' => $idUsuario,
            ]);
        } else {
            $metaLlave->CodigoEstado = Estado::ESTADO_VIGENTE;
            $metaLlave->IdUsuario = $idUsuario;
        }

        if (($metaLlave->isNewRecord && !$metaLlave->validate()) || !$metaLlave->save(false)) {
            throw new ValidationException(Yii::$app->params['ERROR_VALIDACION_MODELO'], $metaLlave->getErrors(), 422);
        }

        return $metaLlave;
    }

    private function resumenIndicador(string $idIndicador, string $tipo, string $idGestion): array
    {
        $totales = $this->totalesTrimestralesPorIndicador([$idIndicador], $idGestion);
        $clave = strtoupper($idIndicador);
        $metaTrim = (int)($totales[$clave]['MetaTrimestral'] ?? 0);
        if ($tipo === 'presupuestario') {
            $metaAnual = $metaTrim;
        } else {
            $metaAnual = (int)($totales[$clave]['MetaAnual'] ?? 0);
        }

        return [
            'MetaAnual' => $metaAnual,
            'MetaTrimestral' => $metaTrim,
            'T1' => (int)($totales[$clave]['T1'] ?? 0),
            'T2' => (int)($totales[$clave]['T2'] ?? 0),
            'T3' => (int)($totales[$clave]['T3'] ?? 0),
            'T4' => (int)($totales[$clave]['T4'] ?? 0),
            'EstadoProgramacion' => $this->estadoDesdeTotales($metaAnual, $metaTrim),
        ];
    }

    private function idGestionActiva(): string
    {
        $id = (string)(Yii::$app->userContext->contexto()?->IdGestion ?? '');
        if ($id === '') {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'Debe seleccionar una gestión en el contexto activo.',
                400
            );
        }
        return $id;
    }
}
