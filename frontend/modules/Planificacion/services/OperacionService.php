<?php

namespace app\modules\Planificacion\services;

use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\helpers\PoaEdicionHelper;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use app\modules\Planificacion\dao\OperacionDao;
use app\modules\Planificacion\formModels\OperacionForm;
use app\modules\Planificacion\formModels\OperacionTrimestreForm;
use app\modules\Planificacion\models\AsignacionIndicadorProgramaProyectoActividad;
use app\modules\Planificacion\models\Actividad;
use app\modules\Planificacion\models\Da;
use app\modules\Planificacion\models\Indicador;
use app\modules\Planificacion\models\IndicadorEstrategico;
use app\modules\Planificacion\models\IndicadorPresupuestario;
use app\modules\Planificacion\models\LlavePresupuestaria;
use app\modules\Planificacion\models\ObjetivoEspecifico;
use app\modules\Planificacion\models\Operacion;
use app\modules\Planificacion\models\Programa;
use app\modules\Planificacion\models\ProgramacionIndicadorMetaGestion;
use app\modules\Planificacion\models\ProgramacionIndicadorMetaLlave;
use app\modules\Planificacion\models\Proyecto;
use app\modules\Planificacion\models\UnidadEjecutora;
use common\models\Estado;
use Yii;
use yii\db\ActiveQuery;
use yii\db\Expression;

class OperacionService
{
    public function listarTodo(UnidadEjecutora $unidad, string $idGestion, string $idEstadoPoa): array
    {
        $data = Operacion::listAll($unidad, $idGestion, $idEstadoPoa)
            ->orderBy(['LP.Llave' => SORT_ASC, 'O.Codigo' => SORT_ASC])
            ->asArray()
            ->all();

        return ResponseHelper::success($data, 'Operaciones obtenidas.');
    }

    public function listarLlaves(UnidadEjecutora $unidad, string $idGestion): array
    {
        $query = LlavePresupuestaria::find()->alias('LP')
            ->select([
                'id' => 'LP.IdLlavePresupuestaria',
                'text' => 'LP.Llave',
                'unidad' => new Expression("CONCAT(Da.Da, '-', Un.Ue, ' ', Un.Descripcion)"),
                'programa' => new Expression("CONCAT(Pr.Codigo, ' - ', Pr.Descripcion)"),
                'proyecto' => new Expression("CONCAT(Py.Codigo, ' - ', Py.Descripcion)"),
                'actividad' => new Expression("CONCAT(Ac.Codigo, ' - ', Ac.Descripcion)"),
            ])
            ->innerJoin(['Un' => UnidadEjecutora::tableName()], 'Un.IdUe = LP.IdUe')
            ->innerJoin(['Da' => Da::tableName()], 'Da.IdDa = Un.IdDa')
            ->innerJoin(['Py' => Proyecto::tableName()], 'Py.IdProyecto = LP.IdProyecto')
            ->innerJoin(['Ac' => Actividad::tableName()], 'Ac.IdActividad = LP.IdActividad')
            ->innerJoin(['Pr' => Programa::tableName()], 'Pr.IdPrograma = Ac.IdPrograma')
            ->where(['LP.CodigoEstado' => Estado::ESTADO_VIGENTE])
            ->andWhere(['exists', $this->programacionDeLlave($idGestion)]);

        Operacion::aplicarAlcanceLlave($query, $unidad, 'LP', 'Un');

        $data = $query
            ->orderBy(['LP.Llave' => SORT_ASC])
            ->asArray()
            ->all();

        return ResponseHelper::success($data);
    }

    public function listarIndicadoresProgramados(string $idLlave, string $idGestion, UnidadEjecutora $unidad): array
    {
        if ($idLlave === '') {
            return ResponseHelper::success([]);
        }

        $this->asegurarLlaveEnAlcance($idLlave, $unidad);
        $llave = LlavePresupuestaria::findOne($idLlave);
        if ($llave === null) {
            return ResponseHelper::success([]);
        }

        $unicos = [];
        foreach (array_merge(
            $this->indicadoresPorMetaLlave($idLlave, $idGestion),
            $this->indicadoresPorAsignacion($llave, $idGestion)
        ) as $fila) {
            $id = (string)$fila['id'];
            if (!isset($unicos[$id])) {
                $unicos[$id] = $fila;
            }
        }

        $data = array_values($unicos);
        usort($data, static function (array $a, array $b): int {
            $tipo = strcmp((string)$a['tipo'], (string)$b['tipo']);
            return $tipo !== 0 ? $tipo : strnatcmp((string)$a['codigo'], (string)$b['codigo']);
        });

        return ResponseHelper::success($data);
    }

    public function listarObjetivos(): array
    {
        $objetivos = ObjetivoEspecifico::listAll()
            ->orderBy(['Compuesto' => SORT_ASC])
            ->asArray()
            ->all();

        $data = array_map(static fn(array $objetivo): array => [
            'id' => $objetivo['IdObjEspecifico'],
            'text' => $objetivo['Objetivo'],
            'compuesto' => $objetivo['Compuesto'],
        ], $objetivos);

        return ResponseHelper::success($data);
    }

    public function guardar(
        OperacionForm $form,
        UnidadEjecutora $unidad,
        string $idGestion,
        string $idEstadoPoa
    ): array {
        PoaEdicionHelper::asegurarEdicion($unidad->IdUe);
        $this->validarRelaciones($form, $unidad, $idGestion);

        $modelo = new Operacion();
        $this->asignar($modelo, $form, $idGestion, $idEstadoPoa, true);
        $modelo->CodigoEstado = Estado::ESTADO_VIGENTE;
        $modelo->IdUsuario = (string)Yii::$app->user->identity->IdUsuario;

        return $this->procesar($modelo, true);
    }

    public function actualizar(
        string $id,
        OperacionForm $form,
        UnidadEjecutora $unidad,
        string $idGestion,
        string $idEstadoPoa
    ): array {
        PoaEdicionHelper::asegurarEdicion($unidad->IdUe);
        $modelo = $this->obtenerModeloValidado($id, $unidad, $idGestion, $idEstadoPoa);
        $this->validarRelaciones($form, $unidad, $idGestion);
        $this->asignar($modelo, $form, $idGestion, $idEstadoPoa, false);
        $modelo->IdUsuario = (string)Yii::$app->user->identity->IdUsuario;

        return $this->procesar($modelo, false);
    }

    public function actualizarTrimestre(
        string $id,
        OperacionTrimestreForm $form,
        UnidadEjecutora $unidad,
        string $idGestion,
        string $idEstadoPoa
    ): array {
        PoaEdicionHelper::asegurarEdicion($unidad->IdUe);
        $modelo = $this->obtenerModeloValidado($id, $unidad, $idGestion, $idEstadoPoa);
        $columna = $form->columna();
        $modelo->$columna = (int)$form->valor;
        $modelo->IdUsuario = (string)Yii::$app->user->identity->IdUsuario;

        if (!$modelo->validate([$columna])) {
            throw new ValidationException(
                Yii::$app->params['ERROR_VALIDACION_MODELO'],
                $modelo->getErrors(),
                422
            );
        }

        if (!$modelo->save(false, [$columna, 'IdUsuario'])) {
            throw new ValidationException(
                Yii::$app->params['ERROR_EJECUCION_SQL'],
                $modelo->getErrors(),
                500
            );
        }

        return ResponseHelper::success([
            'PrimerTrimestre' => (int)$modelo->PrimerTrimestre,
            'SegundoTrimestre' => (int)$modelo->SegundoTrimestre,
            'TercerTrimestre' => (int)$modelo->TercerTrimestre,
            'CuartoTrimestre' => (int)$modelo->CuartoTrimestre,
            'TotalTrimestral' => (int)$modelo->PrimerTrimestre
                + (int)$modelo->SegundoTrimestre
                + (int)$modelo->TercerTrimestre
                + (int)$modelo->CuartoTrimestre,
        ], 'Trimestre actualizado.');
    }

    public function obtenerModelo(
        string $id,
        UnidadEjecutora $unidad,
        string $idGestion,
        string $idEstadoPoa
    ): array {
        $modelo = $this->obtenerModeloValidado($id, $unidad, $idGestion, $idEstadoPoa);
        $estrategico = IndicadorEstrategico::find()
            ->where(['IdIndicador' => $modelo->IdIndicador])
            ->exists();

        return ResponseHelper::success([
            'IdOperacion' => $modelo->IdOperacion,
            'Codigo' => $modelo->Codigo,
            'Descripcion' => $modelo->Descripcion,
            'IdObjEspecifico' => $modelo->IdObjEspecifico,
            'IdLlavePresupuestaria' => $modelo->IdLlavePresupuestaria,
            'IdIndicador' => $modelo->IdIndicador,
            'tipoIndicador' => $estrategico ? 'Estratégico' : 'Presupuestario',
            'TipoOperacion' => (int)$modelo->TipoOperacion === 1 ? 1 : 0,
            'PrimerTrimestre' => (int)$modelo->PrimerTrimestre,
            'SegundoTrimestre' => (int)$modelo->SegundoTrimestre,
            'TercerTrimestre' => (int)$modelo->TercerTrimestre,
            'CuartoTrimestre' => (int)$modelo->CuartoTrimestre,
        ]);
    }

    public function cambiarEstado(
        string $id,
        ?string $codigoEstado,
        UnidadEjecutora $unidad,
        string $idGestion,
        string $idEstadoPoa
    ): array {
        PoaEdicionHelper::asegurarEdicion($unidad->IdUe);
        $modelo = $this->obtenerModeloValidado($id, $unidad, $idGestion, $idEstadoPoa);
        $modelo->cambiarEstado($codigoEstado);
        return $this->procesar($modelo, false);
    }

    public function eliminar(
        string $id,
        UnidadEjecutora $unidad,
        string $idGestion,
        string $idEstadoPoa
    ): array {
        PoaEdicionHelper::asegurarEdicion($unidad->IdUe);
        $modelo = $this->obtenerModeloValidado($id, $unidad, $idGestion, $idEstadoPoa);
        $modelo->eliminar();
        return $this->procesar($modelo, false);
    }

    public function verificarCodigo(
        string $idOperacion,
        string $idObjEspecifico,
        string $idLlavePresupuestaria,
        string $codigo,
        string $idGestion,
        string $idEstadoPoa
    ): bool {
        return OperacionDao::codigoDisponible(
            $idOperacion,
            $idObjEspecifico,
            $idLlavePresupuestaria,
            $idGestion,
            $idEstadoPoa,
            $codigo
        );
    }

    private function asignar(
        Operacion $modelo,
        OperacionForm $form,
        string $idGestion,
        string $idEstadoPoa,
        bool $insertar
    ): void {
        $modelo->Codigo = $form->codigo;
        $modelo->Descripcion = mb_strtoupper(trim($form->descripcion), 'UTF-8');
        $modelo->IdObjEspecifico = $form->idObjEspecifico;
        $modelo->IdLlavePresupuestaria = $form->idLlavePresupuestaria;
        $modelo->IdIndicador = $form->idIndicador;
        $modelo->IdGestion = $idGestion;
        $modelo->IdEstadoPoa = $idEstadoPoa;
        $modelo->TipoOperacion = $form->tipoOperacion();
        if ($insertar) {
            $modelo->PrimerTrimestre = 0;
            $modelo->SegundoTrimestre = 0;
            $modelo->TercerTrimestre = 0;
            $modelo->CuartoTrimestre = 0;
        }
    }

    private function validarRelaciones(OperacionForm $form, UnidadEjecutora $unidad, string $idGestion): void
    {
        $objetivoValido = ObjetivoEspecifico::find()
            ->where([
                'IdObjEspecifico' => $form->idObjEspecifico,
                'IdDa' => $unidad->IdDa,
                'IdGestion' => $idGestion,
            ])
            ->andWhere(['<>', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->exists();

        if (!$objetivoValido) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'El objetivo específico no pertenece al contexto activo.',
                400
            );
        }

        $this->asegurarLlaveEnAlcance($form->idLlavePresupuestaria, $unidad);

        if (!$this->indicadorEstaProgramado($form->idIndicador, $form->idLlavePresupuestaria, $idGestion)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_ENVIO_DATOS'],
                'El indicador no está programado en la llave presupuestaria seleccionada.',
                400
            );
        }
    }

    private function asegurarLlaveEnAlcance(string $idLlave, UnidadEjecutora $unidad): void
    {
        $query = LlavePresupuestaria::find()->alias('LP')
            ->innerJoin(['Un' => UnidadEjecutora::tableName()], 'Un.IdUe = LP.IdUe')
            ->where([
                'LP.IdLlavePresupuestaria' => $idLlave,
                'LP.CodigoEstado' => Estado::ESTADO_VIGENTE,
            ]);
        Operacion::aplicarAlcanceLlave($query, $unidad, 'LP', 'Un');

        if (!$query->exists()) {
            $mensaje = Operacion::esOrganizacional($unidad)
                ? 'La llave presupuestaria no pertenece a la dirección administrativa del contexto.'
                : 'La llave presupuestaria no pertenece a la unidad ejecutora del contexto.';
            throw new ValidationException(Yii::$app->params['ERROR_ENVIO_DATOS'], $mensaje, 400);
        }
    }

    private function indicadorEstaProgramado(string $idIndicador, string $idLlave, string $idGestion): bool
    {
        $llave = LlavePresupuestaria::findOne($idLlave);
        if ($llave === null) {
            return false;
        }

        return $this->existeMetaLlave($idIndicador, $idLlave, $idGestion)
            || $this->existeAsignacion($idIndicador, $llave, $idGestion);
    }

    /**
     * @return array<int, array{id: string, codigo: string, text: string, tipo: string}>
     */
    private function indicadoresPorMetaLlave(string $idLlave, string $idGestion): array
    {
        return ProgramacionIndicadorMetaLlave::find()->alias('ML')
            ->select([
                'id' => 'I.IdIndicador',
                'codigo' => new Expression('COALESCE(CAST(IE.Codigo AS varchar(10)), CAST(IP.Codigo AS varchar(10)))'),
                'text' => 'I.Descripcion',
                'tipo' => new Expression("CASE WHEN IE.IdIndicador IS NOT NULL THEN 'Estratégico' ELSE 'Presupuestario' END"),
            ])
            ->distinct()
            ->innerJoin(
                ['MG' => ProgramacionIndicadorMetaGestion::tableName()],
                'MG.IdProgramacionMetagestion = ML.IdProgramacionMetagestion AND MG.IdGestion = :idGestionMeta',
                [':idGestionMeta' => $idGestion]
            )
            ->innerJoin(['I' => Indicador::tableName()], 'I.IdIndicador = MG.IdIndicador')
            ->leftJoin(
                ['IE' => IndicadorEstrategico::tableName()],
                'IE.IdIndicador = I.IdIndicador AND IE.CodigoEstado = :vigenteIeMeta',
                [':vigenteIeMeta' => Estado::ESTADO_VIGENTE]
            )
            ->leftJoin(
                ['IP' => IndicadorPresupuestario::tableName()],
                'IP.IdIndicador = I.IdIndicador AND IP.IdGestion = :idGestionIpMeta AND IP.CodigoEstado = :vigenteIpMeta',
                [
                    ':idGestionIpMeta' => $idGestion,
                    ':vigenteIpMeta' => Estado::ESTADO_VIGENTE,
                ]
            )
            ->where([
                'ML.IdLlavePresupuestaria' => $idLlave,
                'ML.CodigoEstado' => Estado::ESTADO_VIGENTE,
                'I.CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->andWhere([
                'or',
                ['IS NOT', 'IE.IdIndicador', null],
                ['IS NOT', 'IP.IdIndicador', null],
            ])
            ->asArray()
            ->all();
    }

    /**
     * @return array<int, array{id: string, codigo: string, text: string, tipo: string}>
     */
    private function indicadoresPorAsignacion(LlavePresupuestaria $llave, string $idGestion): array
    {
        return AsignacionIndicadorProgramaProyectoActividad::find()->alias('A')
            ->select([
                'id' => 'I.IdIndicador',
                'codigo' => new Expression('COALESCE(CAST(IE.Codigo AS varchar(10)), CAST(IP.Codigo AS varchar(10)))'),
                'text' => 'I.Descripcion',
                'tipo' => new Expression("CASE WHEN IE.IdIndicador IS NOT NULL THEN 'Estratégico' ELSE 'Presupuestario' END"),
            ])
            ->distinct()
            ->innerJoin(['I' => Indicador::tableName()], 'I.IdIndicador = A.IdIndicador')
            ->leftJoin(
                ['IE' => IndicadorEstrategico::tableName()],
                'IE.IdIndicador = I.IdIndicador AND IE.CodigoEstado = :vigenteIeAsig',
                [':vigenteIeAsig' => Estado::ESTADO_VIGENTE]
            )
            ->leftJoin(
                ['IP' => IndicadorPresupuestario::tableName()],
                'IP.IdIndicador = I.IdIndicador AND IP.IdGestion = :idGestionIpAsig AND IP.CodigoEstado = :vigenteIpAsig',
                [
                    ':idGestionIpAsig' => $idGestion,
                    ':vigenteIpAsig' => Estado::ESTADO_VIGENTE,
                ]
            )
            ->where([
                'A.IdGestion' => $idGestion,
                'A.IdProyecto' => $llave->IdProyecto,
                'A.IdActividad' => $llave->IdActividad,
                'A.CodigoEstado' => Estado::ESTADO_VIGENTE,
                'I.CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->andWhere([
                'or',
                ['IS NOT', 'IE.IdIndicador', null],
                ['IS NOT', 'IP.IdIndicador', null],
            ])
            ->asArray()
            ->all();
    }

    private function existeMetaLlave(string $idIndicador, string $idLlave, string $idGestion): bool
    {
        return ProgramacionIndicadorMetaLlave::find()->alias('ML')
            ->innerJoin(
                ['MG' => ProgramacionIndicadorMetaGestion::tableName()],
                'MG.IdProgramacionMetagestion = ML.IdProgramacionMetagestion'
            )
            ->innerJoin(['I' => Indicador::tableName()], 'I.IdIndicador = MG.IdIndicador')
            ->leftJoin(['IE' => IndicadorEstrategico::tableName()], 'IE.IdIndicador = I.IdIndicador')
            ->leftJoin(['IP' => IndicadorPresupuestario::tableName()], 'IP.IdIndicador = I.IdIndicador')
            ->where([
                'ML.IdLlavePresupuestaria' => $idLlave,
                'ML.CodigoEstado' => Estado::ESTADO_VIGENTE,
                'MG.IdGestion' => $idGestion,
                'MG.IdIndicador' => $idIndicador,
                'I.CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->andWhere([
                'or',
                ['IE.CodigoEstado' => Estado::ESTADO_VIGENTE],
                [
                    'IP.CodigoEstado' => Estado::ESTADO_VIGENTE,
                    'IP.IdGestion' => $idGestion,
                ],
            ])
            ->exists();
    }

    private function existeAsignacion(string $idIndicador, LlavePresupuestaria $llave, string $idGestion): bool
    {
        return AsignacionIndicadorProgramaProyectoActividad::find()->alias('A')
            ->innerJoin(['I' => Indicador::tableName()], 'I.IdIndicador = A.IdIndicador')
            ->leftJoin(['IE' => IndicadorEstrategico::tableName()], 'IE.IdIndicador = I.IdIndicador')
            ->leftJoin(['IP' => IndicadorPresupuestario::tableName()], 'IP.IdIndicador = I.IdIndicador')
            ->where([
                'A.IdIndicador' => $idIndicador,
                'A.IdGestion' => $idGestion,
                'A.IdProyecto' => $llave->IdProyecto,
                'A.IdActividad' => $llave->IdActividad,
                'A.CodigoEstado' => Estado::ESTADO_VIGENTE,
                'I.CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->andWhere([
                'or',
                ['IE.CodigoEstado' => Estado::ESTADO_VIGENTE],
                [
                    'IP.CodigoEstado' => Estado::ESTADO_VIGENTE,
                    'IP.IdGestion' => $idGestion,
                ],
            ])
            ->exists();
    }

    private function programacionDeLlave(string $idGestion): ActiveQuery
    {
        return ProgramacionIndicadorMetaLlave::find()->alias('ML')
            ->select(new Expression('1'))
            ->innerJoin(
                ['MG' => ProgramacionIndicadorMetaGestion::tableName()],
                'MG.IdProgramacionMetagestion = ML.IdProgramacionMetagestion AND MG.IdGestion = :idGestionLlave',
                [':idGestionLlave' => $idGestion]
            )
            ->where('ML.IdLlavePresupuestaria = LP.IdLlavePresupuestaria')
            ->andWhere(['ML.CodigoEstado' => Estado::ESTADO_VIGENTE]);
    }

    private function obtenerModeloValidado(
        string $id,
        UnidadEjecutora $unidad,
        string $idGestion,
        string $idEstadoPoa
    ): Operacion {
        $query = Operacion::find()->alias('O')
            ->innerJoin(['LP' => LlavePresupuestaria::tableName()], 'LP.IdLlavePresupuestaria = O.IdLlavePresupuestaria')
            ->innerJoin(['Un' => UnidadEjecutora::tableName()], 'Un.IdUe = LP.IdUe')
            ->where([
                'O.IdOperacion' => $id,
                'O.IdGestion' => $idGestion,
                'O.IdEstadoPoa' => $idEstadoPoa,
            ])
            ->andWhere(['<>', 'O.CodigoEstado', Estado::ESTADO_ELIMINADO]);
        Operacion::aplicarAlcanceLlave($query, $unidad, 'LP', 'Un');

        $modelo = $query->one();
        if ($modelo === null) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontró la operación solicitada.',
                404
            );
        }

        return $modelo;
    }

    private function procesar(Operacion $modelo, bool $insertar): array
    {
        if (!$modelo->validate()) {
            throw new ValidationException(
                Yii::$app->params['ERROR_VALIDACION_MODELO'],
                $modelo->getErrors(),
                422
            );
        }

        $columnas = [
            'Codigo',
            'Descripcion',
            'IdObjEspecifico',
            'IdGestion',
            'IdEstadoPoa',
            'IdLlavePresupuestaria',
            'IdIndicador',
            'PrimerTrimestre',
            'SegundoTrimestre',
            'TercerTrimestre',
            'CuartoTrimestre',
            'TipoOperacion',
            'CodigoEstado',
            'IdUsuario',
        ];

        if (!$modelo->save(false, $columnas)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_EJECUCION_SQL'],
                $modelo->getErrors(),
                500
            );
        }

        return ResponseHelper::success(null, $insertar
            ? 'Operación registrada.'
            : 'Operación actualizada.');
    }
}
