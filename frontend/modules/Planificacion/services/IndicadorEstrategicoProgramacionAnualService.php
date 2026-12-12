<?php

namespace app\modules\Planificacion\services;

use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\models\ProgramacionIndicadorMetaGestion;
use app\modules\Planificacion\models\ProgramacionIndicadorMetaLlave;
use app\modules\Planificacion\models\AsignacionIndicadorDireccionAdministrativa;
use app\modules\Planificacion\models\AsignacionIndicadorProgramaProyectoActividad;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use app\modules\Planificacion\models\IndicadorEstrategico;
use app\modules\Planificacion\models\LlavePresupuestaria;
use app\modules\Planificacion\models\Proyecto;
use app\modules\Planificacion\models\UnidadEjecutora;
use app\modules\Planificacion\dao\ProgramacionAnualDao;
use app\modules\Planificacion\models\PlanEstrategicoInstitucionalGestion;
use yii\db\Expression;
use yii\db\StaleObjectException;
use common\models\Estado;
use yii\db\Exception;
use Throwable;
use Yii;

class IndicadorEstrategicoProgramacionAnualService
{
    private LlavePresupuestariaService $serviceLlavePresupuestaria;

    public function __construct(LlavePresupuestariaService $serviceLlavePresupuestaria)
    {
        $this->serviceLlavePresupuestaria = $serviceLlavePresupuestaria;
    }

    public function listarTodo(string $idGestion): array
    {
        $data = ProgramacionIndicadorMetaLlave::listAllByGestion()
            ->andWhere(['G.IdGestion' => $idGestion])
            ->asArray()
            ->all();
        return ResponseHelper::success($data, 'Listado de PEIs obtenido.');
    }

    public function listarUno(string $id): ?ProgramacionIndicadorMetaLlave
    {
        return ProgramacionIndicadorMetaLlave::listOne($id);
    }

    public function listarIndicadoresbyObjConProgramacion(string $id): array
    {
        $idPei = Yii::$app->contexto->getPei();

        $data = IndicadorEstrategico::listAll()
            ->andWhere(['IE.IdObjEstrategico' => $id])
            ->orderBy(['IE.Codigo' => SORT_ASC])
            ->asArray()
            ->all();

        $sumasProgramadas = ProgramacionIndicadorMetaLlave::find()
            ->alias('pl')
            ->select([
                'mg.IdIndicador',
                'MetaProgramada' => new Expression('ISNULL(SUM(pl.Meta), 0)'),
            ])
            ->innerJoin(['mg' => ProgramacionIndicadorMetaGestion::tableName()], 'mg.IdProgramacionMetagestion = pl.IdProgramacionMetagestion')
            ->innerJoin(['ie' => IndicadorEstrategico::tableName()], 'ie.IdIndicador = mg.IdIndicador')
            ->where(['ie.IdObjEstrategico' => $id])
            ->andWhere(['<>', 'pl.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->groupBy(['mg.IdIndicador'])
            ->asArray()
            ->all();

        $mapProgramada = [];
        foreach ($sumasProgramadas as $item) {
            $mapProgramada[$item['IdIndicador']] = (int)$item['MetaProgramada'];
        }

        $metasGlobales = ProgramacionIndicadorMetaGestion::find()
            ->alias('mg')
            ->select([
                'mg.IdIndicador',
                'MetaGlobal' => new Expression('ISNULL(SUM(mg.Meta), 0)'),
            ])
            ->innerJoin(['g' => PlanEstrategicoInstitucionalGestion::tableName()], 'g.IdGestion = mg.IdGestion')
            ->where(['g.IdPei' => $idPei])
            ->andWhere(['<>', 'g.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->groupBy(['mg.IdIndicador'])
            ->asArray()
            ->all();

        $mapGlobal = [];
        foreach ($metasGlobales as $item) {
            $mapGlobal[$item['IdIndicador']] = (int)$item['MetaGlobal'];
        }

        foreach ($data as &$row) {
            $row['MetaGlobal'] = $mapGlobal[$row['IdIndicador']] ?? 0;
            $row['Meta'] = $row['MetaGlobal'];
            $row['MetaProgramada'] = $mapProgramada[$row['IdIndicador']] ?? 0;
        }
        unset($row);

        return ResponseHelper::success($data, 'Listado de Indicadores Estrategicos por Objetivo obtenido.');
    }

    public function listarGestionesbyPei(string $id, string $idIndicadorEstrategico): array
    {
        $data = PlanEstrategicoInstitucionalGestion::listAll()
            ->addSelect([
                'MetaProgramada' => new Expression('ISNULL(SUM(pl.Meta), 0)'),
                'MetaGlobal' => new Expression('ISNULL(MAX(mg.Meta), 0)'),
            ])
            ->leftJoin(
                ['mg' => ProgramacionIndicadorMetaGestion::tableName()],
                'mg.IdGestion = G.IdGestion AND mg.IdIndicador = :idIndicadorMeta',
                [':idIndicadorMeta' => $idIndicadorEstrategico]
            )
            ->leftJoin(
                ['pl' => ProgramacionIndicadorMetaLlave::tableName()],
                'pl.IdProgramacionMetagestion = mg.IdProgramacionMetagestion AND pl.CodigoEstado <> :estadoEliminadoPl',
                [':estadoEliminadoPl' => Estado::ESTADO_ELIMINADO]
            )
            ->andWhere(['G.IdPei' => $id])
            ->groupBy(['G.IdGestion', 'G.IdPei', 'G.Gestion'])
            ->orderBy(['G.Gestion' => SORT_ASC])
            ->asArray()
            ->all();

        return ResponseHelper::success($data, 'Listado de gestiones obtenido.');
    }

    /**
     * @throws ValidationException
     */
    public function listarProgramacionbyGestion(int $codigoIndicador, int $gestion, string $pei): array
    {
        $idIndicador = $this->obtenerIdIndicador($codigoIndicador, $pei);
        $idGestion = $this->obtenerIdGestion($gestion, $pei);

        $data = ProgramacionIndicadorMetaLlave::listAllByGestion()
            ->andWhere(['I.IdIndicador' => $idIndicador])
            ->andWhere(['G.IdGestion' => $idGestion])
            ->asArray()
            ->all();

        return ResponseHelper::success($data, 'Listado de programaciones obtenido.');
    }

    /**
     * @throws ValidationException
     */
    public function listarLlavesPresupuestarias(int $codigoIndicador, int $gestion, string $pei): array
    {
        $idIndicador = $this->obtenerIdIndicador($codigoIndicador, $pei);
        $idGestion = $this->obtenerIdGestion($gestion, $pei);

        $tieneDas = AsignacionIndicadorDireccionAdministrativa::find()
            ->where([
                'IdIndicador' => $idIndicador,
                'IdGestion' => $idGestion,
            ])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->exists();

        if (!$tieneDas) {
            return ResponseHelper::success([], 'El indicador no tiene DAs asignadas.');
        }

        $data = $this->serviceLlavePresupuestaria->listAllbyProgramacion($idIndicador, $idGestion);
        return ResponseHelper::success($data, 'Listado de llaves presupuestarias obtenido.');
    }

    /**
     * @throws Exception
     * @throws StaleObjectException
     * @throws ValidationException
     * @throws Throwable
     */
    public function cambiarEstado($idLlavePresupuestaria, $codigoIndicador, $gestion, $pei): array
    {
        $idIndicadorEstrategico = $this->obtenerIdIndicador($codigoIndicador, $pei);
        $idGestion = $this->obtenerIdGestion($gestion, $pei);
        $data = 0;

        $modelo = $this->obtenerModelo(
            $idIndicadorEstrategico,
            $idGestion,
            $idLlavePresupuestaria
        );

        if ($modelo !== null) {
            if (ProgramacionAnualDao::enUsoMetaLlave($modelo)) {
                throw new ValidationException(
                    Yii::$app->params['ERROR_REGISTRO_EN_USO'],
                    'No se puede eliminar la programación anual porque existe programación trimestral. Primero reinicie la programación trimestral.',
                    400
                );
            }
            $modelo->delete();
        } else {
            $this->validarLlaveAsignable($idIndicadorEstrategico, $idLlavePresupuestaria, $idGestion);

            $metaGestion = ProgramacionIndicadorMetaGestion::findOrCreate($idIndicadorEstrategico, $idGestion);
            if ($metaGestion->isNewRecord && !$metaGestion->save(false)) {
                throw new ValidationException(
                    Yii::$app->params['ERROR_EJECUCION_SQL'],
                    $metaGestion->getErrors(),
                    500
                );
            }

            $modelo = new ProgramacionIndicadorMetaLlave([
                'IdProgramacionMetagestion' => $metaGestion->IdProgramacionMetagestion,
                'IdLlavePresupuestaria' => $idLlavePresupuestaria,
                'Meta' => 0,
                'CodigoEstado' => Estado::ESTADO_VIGENTE,
                'IdUsuario' => Yii::$app->user->identity->IdUsuario ?? null,
            ]);
            $data = 1;
            if (!$modelo->save()) {
                throw new ValidationException(
                    Yii::$app->params['ERROR_EJECUCION_SQL'],
                    $modelo->getErrors(),
                    500
                );
            }
        }

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => $data,
        ];
    }

    /**
     * @throws StaleObjectException
     * @throws Throwable
     * @throws ValidationException
     */
    public function quitarProgramacion(string $idProgramacion): array
    {
        $modelo = ProgramacionIndicadorMetaLlave::findOne($idProgramacion);

        if (!$modelo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'Programación no encontrada.',
                404
            );
        }

        if (ProgramacionAnualDao::enUsoMetaLlave($modelo)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EN_USO'],
                'No se puede eliminar la programación anual porque existe programación trimestral. Primero reinicie la programación trimestral.',
                400
            );
        }

        $modelo->delete();

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => '',
        ];
    }

    /**
     * @throws Exception
     * @throws ValidationException
     */
    public function guardarMeta(string $idProgramacion, int $meta): array
    {
        $modelo = $this->obtenerModeloValidado($idProgramacion);

        $metaProgramada = filter_var($meta, FILTER_VALIDATE_INT);
        if ($metaProgramada === false || $metaProgramada < 0) {
            throw new ValidationException(Yii::$app->params['ERROR_ENVIO_DATOS'], 'Meta programada invalida.', 400);
        }

        $this->validarMetaContraGlobal($modelo, $metaProgramada);

        $modelo->Meta = $metaProgramada;
        $modelo->IdUsuario = Yii::$app->user->identity->IdUsuario ?? $modelo->IdUsuario;

        return $this->validarProcesarModelo($modelo);
    }

    /**
     * @throws ValidationException
     */
    public function calcularMeta(string $codigo, string $pei): array
    {
        $idIndicadorEstrategico = $this->obtenerIdIndicador((int)$codigo, $pei);
        $total = $this->sumarMetasIndicador($idIndicadorEstrategico);

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => $total,
        ];
    }

    /**
     * @throws ValidationException
     */
    public function calcularMetaGestion(string $idIndicadorEstrategico, int $gestion, string $pei): array
    {
        $idGestion = $this->obtenerIdGestion($gestion, $pei);
        $total = $this->sumarMetasIndicadorGestion($idIndicadorEstrategico, $idGestion);

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => $total,
        ];
    }

    private function obtenerModelo(
        string $idIndicadorEstrategico,
        string $idGestion,
        string $idLlavePresupuestaria
    ): ?ProgramacionIndicadorMetaLlave {
        $metaGestion = ProgramacionIndicadorMetaGestion::listOne($idIndicadorEstrategico, $idGestion);
        if (!$metaGestion) {
            return null;
        }

        return ProgramacionIndicadorMetaLlave::find()
            ->where([
                'IdProgramacionMetagestion' => $metaGestion->IdProgramacionMetagestion,
                'IdLlavePresupuestaria' => $idLlavePresupuestaria,
            ])
            ->andWhere(['<>', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    /**
     * @throws ValidationException
     */
    private function obtenerModeloValidado(string $id): ProgramacionIndicadorMetaLlave
    {
        $model = $this->listarUno($id);
        if (!$model) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontro el registro buscado',
                404
            );
        }
        return $model;
    }

    /**
     * @throws Exception
     * @throws ValidationException
     */
    public function validarProcesarModelo(ProgramacionIndicadorMetaLlave $model): array
    {
        if (!$model->validate()) {
            throw new ValidationException(
                Yii::$app->params['ERROR_VALIDACION_MODELO'],
                $model->getErrors(),
                500
            );
        }

        if (!$model->save(false)) {
            Yii::error(
                "Error al guardar la programación anual {$model->IdProgramacionMetaLLlave}",
                __METHOD__
            );
            throw new ValidationException(
                Yii::$app->params['ERROR_EJECUCION_SQL'],
                $model->getErrors(),
                500
            );
        }

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => '',
        ];
    }

    /**
     * @throws ValidationException
     */
    private function validarLlaveAsignable(string $idIndicador, string $idLlavePresupuestaria, string $idGestion): void
    {
        $llave = LlavePresupuestaria::find()
            ->alias('lp')
            ->innerJoin(
                ['Un' => UnidadEjecutora::tableName()],
                'Un.IdUe = lp.IdUe AND Un.CodigoEstado <> :estadoEliminado',
                [':estadoEliminado' => Estado::ESTADO_ELIMINADO]
            )
            ->innerJoin(
                ['pida' => AsignacionIndicadorDireccionAdministrativa::tableName()],
                'pida.IdDa = Un.IdDa AND pida.IdIndicador = :idIndicador AND pida.IdGestion = :idGestionPida'
                . ' AND pida.CodigoEstado <> :estadoEliminadoPida',
                [
                    ':idIndicador' => $idIndicador,
                    ':idGestionPida' => $idGestion,
                    ':estadoEliminadoPida' => Estado::ESTADO_ELIMINADO,
                ]
            )
            ->innerJoin(
                ['pr' => Proyecto::tableName()],
                'pr.IdProyecto = lp.IdProyecto AND pr.CodigoEstado <> :estadoEliminadoPr',
                [':estadoEliminadoPr' => Estado::ESTADO_ELIMINADO]
            )
            ->innerJoin(
                ['aippa' => AsignacionIndicadorProgramaProyectoActividad::tableName()],
                'aippa.IdIndicador = :idIndicadorAippa'
                . ' AND aippa.IdGestion = :idGestionAippa'
                . ' AND aippa.IdProyecto = lp.IdProyecto'
                . ' AND aippa.IdActividad = lp.IdActividad'
                . ' AND aippa.CodigoEstado <> :estadoEliminadoAippa',
                [
                    ':idIndicadorAippa' => $idIndicador,
                    ':idGestionAippa' => $idGestion,
                    ':estadoEliminadoAippa' => Estado::ESTADO_ELIMINADO,
                ]
            )
            ->where(['lp.IdLlavePresupuestaria' => $idLlavePresupuestaria])
            ->andWhere(['!=', 'lp.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();

        if (!$llave) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'La llave no cumple con las asignaciones de DA y Programa/Proyecto/Actividad del indicador estratégico.',
                400
            );
        }
    }

    /**
     * @throws ValidationException
     */
    private function validarMetaContraGlobal(ProgramacionIndicadorMetaLlave $modelo, int $nuevaMeta): void
    {
        $metaGestion = $modelo->programacionMetaGestion;
        if (!$metaGestion) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'No existe programación global para la gestión.',
                400
            );
        }

        $topeGestion = (int)$metaGestion->Meta;

        $sumaGestion = (int)(ProgramacionIndicadorMetaLlave::find()
            ->alias('pl')
            ->where(['pl.IdProgramacionMetagestion' => $metaGestion->IdProgramacionMetagestion])
            ->andWhere(['<>', 'pl.IdProgramacionMetaLLlave', $modelo->IdProgramacionMetaLLlave])
            ->andWhere(['<>', 'pl.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->sum('pl.Meta') ?? 0);

        $totalGestion = $sumaGestion + $nuevaMeta;

        if ($totalGestion > $topeGestion) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                "La meta programada ($totalGestion) excede la meta global de la gestión ($topeGestion).",
                400
            );
        }

        $idPei = Yii::$app->contexto->getPei();
        $topeGlobal = (int)(ProgramacionIndicadorMetaGestion::find()
            ->alias('mg')
            ->innerJoin(['g' => PlanEstrategicoInstitucionalGestion::tableName()], 'g.IdGestion = mg.IdGestion')
            ->where(['mg.IdIndicador' => $metaGestion->IdIndicador])
            ->andWhere(['g.IdPei' => $idPei])
            ->andWhere(['<>', 'g.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->sum('mg.Meta') ?? 0);

        $sumaTotal = $this->sumarMetasIndicador($metaGestion->IdIndicador)
            - (int)($modelo->Meta ?? 0);

        $totalIndicador = $sumaTotal + $nuevaMeta;
        if ($totalIndicador > $topeGlobal) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                "La meta programada ($totalIndicador) excede la meta global del indicador ($topeGlobal).",
                400
            );
        }
    }

    private function sumarMetasIndicador(string $idIndicador): int
    {
        return (int)ProgramacionIndicadorMetaLlave::find()
            ->alias('pl')
            ->innerJoin(['mg' => ProgramacionIndicadorMetaGestion::tableName()], 'mg.IdProgramacionMetagestion = pl.IdProgramacionMetagestion')
            ->where(['mg.IdIndicador' => $idIndicador])
            ->andWhere(['<>', 'pl.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->sum('pl.Meta') ?? 0;
    }

    private function sumarMetasIndicadorGestion(string $idIndicador, string $idGestion): int
    {
        $metaGestion = ProgramacionIndicadorMetaGestion::listOne($idIndicador, $idGestion);
        if (!$metaGestion) {
            return 0;
        }

        return (int)ProgramacionIndicadorMetaLlave::find()
            ->where(['IdProgramacionMetagestion' => $metaGestion->IdProgramacionMetagestion])
            ->andWhere(['<>', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->sum('Meta') ?? 0;
    }

    /**
     * @throws ValidationException
     */
    private function obtenerIdIndicador(int $codigo, string $pei): string
    {
        /** @var IndicadorEstrategico|null $modelo */
        $modelo = IndicadorEstrategico::listAllSimple()
            ->joinWith('objetivoEstrategico O', false, 'INNER JOIN')
            ->andWhere(['!=', 'O.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['IE.Codigo' => $codigo])
            ->andWhere(['O.IdPei' => $pei])
            ->one();

        if (!$modelo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'El codigo de Indicador estrategico no es valido en el contexto',
                500
            );
        }

        return $modelo->IdIndicador;
    }

    /**
     * @throws ValidationException
     */
    private function obtenerIdGestion(int $gestion, string $pei): string
    {
        /** @var PlanEstrategicoInstitucionalGestion|null $modelo */
        $modelo = PlanEstrategicoInstitucionalGestion::listAll()
            ->andWhere(['G.Gestion' => $gestion])
            ->andWhere(['G.IdPei' => $pei])
            ->one();

        if (!$modelo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'Gestion invalida para el PEI actual.',
                400
            );
        }

        return $modelo->IdGestion;
    }
}