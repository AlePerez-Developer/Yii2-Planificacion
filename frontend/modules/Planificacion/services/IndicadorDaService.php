<?php

namespace app\modules\Planificacion\services;

use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use app\modules\Planificacion\formModels\AsignacionIndicadorDaForm;
use app\modules\Planificacion\models\AsignacionIndicadorDireccionAdministrativa;
use app\modules\Planificacion\models\Da;
use app\modules\Planificacion\models\IndicadorEstrategico;
use app\modules\Planificacion\models\IndicadorPresupuestario;
use app\modules\Planificacion\models\LlavePresupuestaria;
use app\modules\Planificacion\models\ProgramacionIndicadorMetaGestion;
use app\modules\Planificacion\models\ProgramacionIndicadorMetaLlave;
use app\modules\Planificacion\models\ProgramacionIndicadorTrimestral;
use app\modules\Planificacion\models\UnidadEjecutora;
use common\models\Estado;
use Throwable;
use Yii;
use yii\db\Exception;
use yii\db\Expression;
use yii\db\StaleObjectException;

class IndicadorDaService
{
    /**
     * Lista indicadores (estratégicos o presupuestarios) con cantidad de DAs asignadas en la gestión.
     */
    public function listarIndicadores(string $tipo, string $idGestion): array
    {
        $asignacionTable = AsignacionIndicadorDireccionAdministrativa::tableName();

        if ($tipo === AsignacionIndicadorDaForm::TIPO_PRESUPUESTARIO) {
            $data = IndicadorPresupuestario::listAllForGestion($idGestion)
                ->select([
                    'IP.IdIndicador',
                    'Codigo' => 'IP.Codigo',
                    'IP.CodigoEstado',
                    'DasAsignadas' => new Expression(
                        '(SELECT COUNT(*) FROM ' . $asignacionTable
                        . ' aida WHERE aida.IdIndicador = IP.IdIndicador'
                        . ' AND aida.IdGestion = :idGestionDa'
                        . " AND aida.CodigoEstado <> '" . Estado::ESTADO_ELIMINADO . "')"
                    ),
                ])
                ->addSelect([
                    'I.Meta',
                    'I.Descripcion',
                    'I.LineaBase',
                ])
                ->addParams([':idGestionDa' => $idGestion])
                ->orderBy(['IP.Codigo' => SORT_ASC])
                ->asArray()
                ->all();

            foreach ($data as &$row) {
                $row['indicador'] = [
                    'Descripcion' => $row['Descripcion'] ?? '',
                    'Meta' => $row['Meta'] ?? null,
                    'LineaBase' => $row['LineaBase'] ?? null,
                ];
            }
            unset($row);

            return ResponseHelper::success($data, 'Listado de indicadores presupuestarios obtenido.');
        }

        $data = IndicadorEstrategico::listAll()
            ->select([
                'IE.*',
                'DasAsignadas' => new Expression(
                    '(SELECT COUNT(*) FROM ' . $asignacionTable
                    . ' aida WHERE aida.IdIndicador = IE.IdIndicador'
                    . ' AND aida.IdGestion = :idGestionDa'
                    . " AND aida.CodigoEstado <> '" . Estado::ESTADO_ELIMINADO . "')"
                ),
            ])
            ->addParams([':idGestionDa' => $idGestion])
            ->orderBy(['IE.Codigo' => SORT_ASC])
            ->asArray()
            ->all();

        return ResponseHelper::success($data, 'Listado de indicadores estratégicos obtenido.');
    }

    /**
     * @throws ValidationException
     */
    public function listarDasPorIndicador(string $idIndicador, string $idGestion, string $tipo): array
    {
        $this->obtenerIndicadorValidado($idIndicador, $idGestion, $tipo);

        $das = Da::find()
            ->select(['IdDa', 'Da', 'Descripcion', 'CodigoEstado'])
            ->where(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->orderBy(['Da' => SORT_ASC])
            ->asArray()
            ->all();

        $asignadas = AsignacionIndicadorDireccionAdministrativa::find()
            ->select(['IdDa'])
            ->where([
                'IdIndicador' => $idIndicador,
                'IdGestion' => $idGestion,
            ])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->column();
        $asignadasSet = array_flip(array_map(
            static fn($id) => strtoupper(trim((string)$id)),
            $asignadas
        ));

        foreach ($das as &$da) {
            $da['Asignado'] = isset($asignadasSet[strtoupper(trim((string)($da['IdDa'] ?? '')))]) ? 1 : 0;
            $da['Etiqueta'] = trim(($da['Da'] ?? '') . ' - ' . ($da['Descripcion'] ?? ''));
        }
        unset($da);

        return ResponseHelper::success($das, 'Listado de DAs para el indicador obtenido.');
    }

    /**
     * @throws Exception
     * @throws ValidationException
     */
    public function asignar(AsignacionIndicadorDaForm $form): array
    {
        $this->obtenerIndicadorValidado($form->idIndicador, $form->idGestion, $form->tipo);
        $this->obtenerDaValidado($form->idDa);

        $existente = AsignacionIndicadorDireccionAdministrativa::findByIndicadorDaGestion(
            $form->idIndicador,
            $form->idDa,
            $form->idGestion
        );
        if ($existente) {
            if ($existente->CodigoEstado === Estado::ESTADO_ELIMINADO) {
                $existente->restaurar();
                $existente->IdUsuario = Yii::$app->user->identity->IdUsuario ?? $existente->IdUsuario;
                $this->guardarModelo($existente);
            }

            return [
                'message' => Yii::$app->params['PROCESO_CORRECTO'],
                'data' => 1,
            ];
        }

        $modelo = new AsignacionIndicadorDireccionAdministrativa([
            'IdIndicador' => $form->idIndicador,
            'IdGestion' => $form->idGestion,
            'IdDa' => $form->idDa,
            'CodigoEstado' => Estado::ESTADO_VIGENTE,
            'IdUsuario' => Yii::$app->user->identity->IdUsuario ?? null,
        ]);

        $this->guardarModelo($modelo);

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => 1,
        ];
    }

    /**
     * @throws Exception
     * @throws StaleObjectException
     * @throws Throwable
     * @throws ValidationException
     */
    public function eliminar(AsignacionIndicadorDaForm $form): array
    {
        $this->obtenerIndicadorValidado($form->idIndicador, $form->idGestion, $form->tipo);
        $this->obtenerDaValidado($form->idDa);

        $modelo = AsignacionIndicadorDireccionAdministrativa::listOne(
            $form->idIndicador,
            $form->idDa,
            $form->idGestion
        );
        if ($modelo) {
            if ($form->tipo === AsignacionIndicadorDaForm::TIPO_ESTRATEGICO) {
                $this->validarSinProgramacion($form->idIndicador, $form->idDa);
            }
            $modelo->eliminar();
            $this->guardarModelo($modelo);
        }

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => 0,
        ];
    }

    /**
     * @throws ValidationException
     */
    private function validarSinProgramacion(string $idIndicador, string $idDa): void
    {
        $tieneAnual = ProgramacionIndicadorMetaLlave::find()
            ->alias('pl')
            ->innerJoin(
                ['mg' => ProgramacionIndicadorMetaGestion::tableName()],
                'mg.IdProgramacionMetagestion = pl.IdProgramacionMetagestion'
            )
            ->innerJoin(
                ['lp' => LlavePresupuestaria::tableName()],
                'lp.IdLlavePresupuestaria = pl.IdLlavePresupuestaria'
            )
            ->innerJoin(
                ['ue' => UnidadEjecutora::tableName()],
                'ue.IdUe = lp.IdUe'
            )
            ->where([
                'mg.IdIndicador' => $idIndicador,
                'ue.IdDa' => $idDa,
            ])
            ->andWhere(['!=', 'pl.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->exists();

        $tieneTrimestral = ProgramacionIndicadorTrimestral::find()
            ->alias('t')
            ->innerJoin(
                ['pl' => ProgramacionIndicadorMetaLlave::tableName()],
                'pl.IdProgramacionMetaLLlave = t.IdProgramacionMetaLLlave'
            )
            ->innerJoin(
                ['mg' => ProgramacionIndicadorMetaGestion::tableName()],
                'mg.IdProgramacionMetagestion = pl.IdProgramacionMetagestion'
            )
            ->innerJoin(
                ['lp' => LlavePresupuestaria::tableName()],
                'lp.IdLlavePresupuestaria = pl.IdLlavePresupuestaria'
            )
            ->innerJoin(
                ['ue' => UnidadEjecutora::tableName()],
                'ue.IdUe = lp.IdUe'
            )
            ->where([
                'mg.IdIndicador' => $idIndicador,
                'ue.IdDa' => $idDa,
            ])
            ->andWhere(['!=', 'pl.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 't.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->exists();

        if ($tieneAnual || $tieneTrimestral) {
            $detalle = [];
            if ($tieneAnual) {
                $detalle[] = 'programación anual';
            }
            if ($tieneTrimestral) {
                $detalle[] = 'programación trimestral';
            }

            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EN_USO'],
                'No se puede quitar la asignación de la DA porque existe '
                . implode(' y ', $detalle)
                . ' en sus llaves. Primero elimine o reinicie esas programaciones.',
                400
            );
        }
    }

    /**
     * @throws Exception
     * @throws ValidationException
     */
    private function guardarModelo(AsignacionIndicadorDireccionAdministrativa $modelo): void
    {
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
    }

    /**
     * @throws ValidationException
     */
    private function obtenerIndicadorValidado(string $idIndicador, string $idGestion, string $tipo): void
    {
        if ($tipo === AsignacionIndicadorDaForm::TIPO_PRESUPUESTARIO) {
            $modelo = IndicadorPresupuestario::listOne($idIndicador, $idGestion);
            if (!$modelo) {
                throw new ValidationException(
                    Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                    'Indicador presupuestario no encontrado para la gestión activa.',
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

    /**
     * @throws ValidationException
     */
    private function obtenerDaValidado(string $idDa): Da
    {
        $modelo = Da::listOne($idDa);
        if (!$modelo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'Dirección administrativa no encontrada.',
                404
            );
        }
        return $modelo;
    }
}