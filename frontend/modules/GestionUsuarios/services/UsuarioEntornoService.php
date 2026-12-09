<?php

namespace app\modules\GestionUsuarios\services;

use app\modules\GestionUsuarios\formModels\UsuarioEntornoForm;
use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use app\modules\Planificacion\models\Da;
use app\modules\Planificacion\models\PlanEstrategicoInstitucionalGestion;
use common\models\Estado;
use common\models\Persona;
use common\models\seguridad\UsuarioModuloGestionEstadoPoaUnidad;
use Yii;

class UsuarioEntornoService
{
    public function listarTodo(): array
    {
        $rows = UsuarioModuloGestionEstadoPoaUnidad::find()->alias('r')
            ->select([
                'r.IdRelacion',
                'r.IdUsuario',
                'r.IdModulo',
                'r.IdGestion',
                'r.IdEstadoPoa',
                'r.IdUe',
                'r.CodigoEstado',
                'CodigoUsuario' => 'u.CodigoUsuario',
                'Nick' => 'u.Nick',
                'IdPersona' => 'u.IdPersona',
                'ModuloCodigo' => 'm.Codigo',
                'ModuloNombre' => 'm.Nombre',
                'ModuloColor' => 'm.Color',
                'Gestion' => 'g.Gestion',
                'EstadoPoaCodigo' => 'e.Codigo',
                'EstadoPoaDescripcion' => 'e.Descripcion',
                'UeCodigo' => 'ue.Ue',
                'UeDescripcion' => 'ue.Descripcion',
                'DaCodigo' => 'd.Da',
            ])
            ->joinWith('usuario u', false, 'INNER JOIN')
            ->joinWith('modulo m', false, 'INNER JOIN')
            ->joinWith('gestion g', false, 'INNER JOIN')
            ->joinWith('estadoPoa e', false, 'INNER JOIN')
            ->joinWith('unidadEjecutora ue', false, 'INNER JOIN')
            ->leftJoin(['d' => Da::tableName()], 'd.IdDa = ue.IdDa')
            ->where(['!=', 'r.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->orderBy(['u.CodigoUsuario' => SORT_ASC, 'g.Gestion' => SORT_DESC, 'm.Nombre' => SORT_ASC])
            ->asArray()
            ->all();

        $idsPersonas = array_values(array_unique(array_filter(array_map(
            static fn(array $r) => trim((string)($r['IdPersona'] ?? '')),
            $rows
        ))));

        $personasMap = [];
        if ($idsPersonas !== []) {
            try {
                $personas = Persona::find()->where(['IdPersona' => $idsPersonas])->all();
                foreach ($personas as $persona) {
                    $personasMap[trim((string)$persona->IdPersona)] = trim(implode(' ', array_filter([
                        trim((string)$persona->Nombres),
                        trim((string)$persona->Paterno),
                        trim((string)$persona->Materno),
                    ])));
                }
            } catch (\Throwable $e) {
                Yii::warning('No se pudo consultar Personas: ' . $e->getMessage(), __METHOD__);
            }
        }

        foreach ($rows as &$row) {
            $idPersona = trim((string)($row['IdPersona'] ?? ''));
            $row['NombrePersona'] = $personasMap[$idPersona] ?? '';
            $da = trim((string)($row['DaCodigo'] ?? ''));
            $ue = trim((string)($row['UeCodigo'] ?? ''));
            $row['UnidadCompuesta'] = ($da !== '' ? "{$da}-{$ue}" : $ue) . ' : ' . ($row['UeDescripcion'] ?? '');
        }
        unset($row);

        return ResponseHelper::success($rows, 'Listado de permisos de entorno obtenido.');
    }

    public function listarGestionesS2(): array
    {
        $data = PlanEstrategicoInstitucionalGestion::find()
            ->select(['IdGestion', 'Gestion'])
            ->where(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->orderBy(['Gestion' => SORT_DESC])
            ->asArray()
            ->all();

        return ResponseHelper::success($data, 'Listado de gestiones obtenido.');
    }

    public function guardar(UsuarioEntornoForm $form): array
    {
        if ($this->existeDuplicado('00000000-0000-0000-0000-000000000000', $form)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EXISTE'],
                'Ya existe un permiso de entorno registrado para esa combinación de usuario, módulo, gestión, estado POA y unidad ejecutora.',
                409
            );
        }

        $modelo = new UsuarioModuloGestionEstadoPoaUnidad([
            'IdUsuario' => trim($form->idUsuario),
            'IdModulo' => trim($form->idModulo),
            'IdGestion' => trim($form->idGestion),
            'IdEstadoPoa' => trim($form->idEstadoPoa),
            'IdUe' => trim($form->idUe),
            'CodigoEstado' => Estado::ESTADO_VIGENTE,
            'IdUsuarioRegistro' => Yii::$app->user->identity->IdUsuario ?? null,
        ]);

        return $this->validarProcesarModelo($modelo);
    }

    public function actualizar(string $id, UsuarioEntornoForm $form): array
    {
        $modelo = $this->obtenerModeloValidado($id);

        if ($this->existeDuplicado($id, $form)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EXISTE'],
                'Ya existe un permiso de entorno registrado para esa combinación.',
                409
            );
        }

        $modelo->IdUsuario = trim($form->idUsuario);
        $modelo->IdModulo = trim($form->idModulo);
        $modelo->IdGestion = trim($form->idGestion);
        $modelo->IdEstadoPoa = trim($form->idEstadoPoa);
        $modelo->IdUe = trim($form->idUe);

        return $this->validarProcesarModelo($modelo);
    }

    public function cambiarEstado(string $id, ?string $codigoEstado = null): array
    {
        $modelo = $this->obtenerModeloValidado($id);
        $modelo->cambiarEstado($codigoEstado);

        if (!$modelo->validate() || !$modelo->save(false)) {
            throw new ValidationException(Yii::$app->params['ERROR_EJECUCION_SQL'], $modelo->getErrors(), 500);
        }

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => $modelo->CodigoEstado,
        ];
    }

    public function eliminar(string $id): array
    {
        $modelo = $this->obtenerModeloValidado($id);
        $modelo->eliminar();
        return $this->validarProcesarModelo($modelo);
    }

    public function obtenerModelo(string $id): array
    {
        $modelo = $this->obtenerModeloValidado($id);

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => $modelo->getAttributes([
                'IdRelacion',
                'IdUsuario',
                'IdModulo',
                'IdGestion',
                'IdEstadoPoa',
                'IdUe',
                'CodigoEstado',
            ]),
        ];
    }

    private function existeDuplicado(string $idExcluir, UsuarioEntornoForm $form): bool
    {
        return UsuarioModuloGestionEstadoPoaUnidad::find()
            ->where([
                'IdUsuario' => trim($form->idUsuario),
                'IdModulo' => trim($form->idModulo),
                'IdGestion' => trim($form->idGestion),
                'IdEstadoPoa' => trim($form->idEstadoPoa),
                'IdUe' => trim($form->idUe),
            ])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'IdRelacion', $idExcluir])
            ->exists();
    }

    private function obtenerModeloValidado(string $id): UsuarioModuloGestionEstadoPoaUnidad
    {
        $modelo = UsuarioModuloGestionEstadoPoaUnidad::listOne($id);
        if (!$modelo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontró el permiso de entorno solicitado.',
                404
            );
        }
        return $modelo;
    }

    private function validarProcesarModelo(UsuarioModuloGestionEstadoPoaUnidad $modelo): array
    {
        if (!$modelo->validate()) {
            throw new ValidationException(Yii::$app->params['ERROR_VALIDACION_MODELO'], $modelo->getErrors(), 400);
        }

        if (!$modelo->save(false)) {
            throw new ValidationException(Yii::$app->params['ERROR_EJECUCION_SQL'], $modelo->getErrors(), 500);
        }

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => '',
        ];
    }
}
