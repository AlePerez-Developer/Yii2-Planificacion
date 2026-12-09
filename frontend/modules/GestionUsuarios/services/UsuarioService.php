<?php

namespace app\modules\GestionUsuarios\services;

use app\modules\GestionUsuarios\formModels\UsuarioForm;
use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use common\models\Estado;
use common\models\Persona;
use common\models\seguridad\Usuario;
use common\models\seguridad\UsuarioModulo;
use common\models\seguridad\UsuarioModuloGestionEstadoPoaUnidad;
use common\models\seguridad\UsuarioRol;
use Yii;

class UsuarioService
{
    public function listarTodo(): array
    {
        $usuarios = Usuario::listAll()->all();
        $idsPersonas = array_values(array_unique(array_filter(array_map(
            static fn(Usuario $u) => trim((string)$u->IdPersona),
            $usuarios
        ))));

        $personasMap = [];
        if ($idsPersonas !== []) {
            try {
                $personas = Persona::find()
                    ->where(['IdPersona' => $idsPersonas])
                    ->all();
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

        $data = [];
        foreach ($usuarios as $u) {
            $idPersona = trim((string)$u->IdPersona);
            $data[] = [
                'IdUsuario' => $u->IdUsuario,
                'IdPersona' => $u->IdPersona,
                'CodigoUsuario' => $u->CodigoUsuario,
                'Nick' => $u->Nick,
                'TokenPortal' => $u->TokenPortal,
                'UltimoAcceso' => $u->UltimoAcceso,
                'CodigoEstado' => $u->CodigoEstado,
                'NombrePersona' => $personasMap[$idPersona] ?? '',
            ];
        }

        return ResponseHelper::success($data, 'Listado de usuarios obtenido.');
    }

    public function listarS2(): array
    {
        $res = $this->listarTodo();
        $vigentes = array_values(array_filter(
            $res['data'] ?? [],
            static fn(array $row) => ($row['CodigoEstado'] ?? '') === Estado::ESTADO_VIGENTE
        ));

        return ResponseHelper::success($vigentes, 'Listado de usuarios obtenido.');
    }

    public function guardar(UsuarioForm $form): array
    {
        if (!$this->verificarCodigo('00000000-0000-0000-0000-000000000000', $form->codigoUsuario)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EXISTE'],
                'El código de usuario ya se encuentra registrado.',
                409
            );
        }

        $modelo = new Usuario([
            'IdPersona' => trim($form->idPersona),
            'CodigoUsuario' => trim($form->codigoUsuario),
            'Nick' => trim($form->nick),
            'TokenPortal' => trim($form->tokenPortal),
            'UltimoAcceso' => trim($form->ultimoAcceso) !== '' ? trim($form->ultimoAcceso) : date('Y-m-d H:i:s'),
            'CodigoEstado' => Estado::ESTADO_VIGENTE,
        ]);

        return $this->validarProcesarModelo($modelo);
    }

    public function actualizar(string $id, UsuarioForm $form): array
    {
        $modelo = $this->obtenerModeloValidado($id);

        if (!$this->verificarCodigo($id, $form->codigoUsuario)) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EXISTE'],
                'El código de usuario ya se encuentra registrado.',
                409
            );
        }

        $modelo->IdPersona = trim($form->idPersona);
        $modelo->CodigoUsuario = trim($form->codigoUsuario);
        $modelo->Nick = trim($form->nick);
        $modelo->TokenPortal = trim($form->tokenPortal);
        if (trim($form->ultimoAcceso) !== '') {
            $modelo->UltimoAcceso = trim($form->ultimoAcceso);
        }

        return $this->validarProcesarModelo($modelo);
    }

    public function cambiarEstado(string $id, ?string $codigoEstado = null): array
    {
        $modelo = $this->obtenerModeloValidado($id);
        $modelo->cambiarEstado($codigoEstado);

        if (!$modelo->validate()) {
            throw new ValidationException(Yii::$app->params['ERROR_VALIDACION_MODELO'], $modelo->getErrors(), 500);
        }

        if (!$modelo->save(false)) {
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

        $enUso = UsuarioModulo::find()
            ->where(['IdUsuario' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->exists()
            || UsuarioRol::find()
                ->where(['IdUsuario' => $id])
                ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
                ->exists()
            || UsuarioModuloGestionEstadoPoaUnidad::find()
                ->where(['IdUsuario' => $id])
                ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
                ->exists();

        if ($enUso) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_EN_USO'],
                'El usuario tiene módulos, roles o permisos de entorno asignados.',
                409
            );
        }

        $modelo->eliminar();
        return $this->validarProcesarModelo($modelo);
    }

    public function obtenerModelo(string $id): array
    {
        $modelo = $this->obtenerModeloValidado($id);

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => $modelo->getAttributes([
                'IdUsuario',
                'IdPersona',
                'CodigoUsuario',
                'Nick',
                'TokenPortal',
                'UltimoAcceso',
                'CodigoEstado',
            ]),
        ];
    }

    public function verificarCodigo(string $id, string $codigo): bool
    {
        return !Usuario::find()
            ->where(['CodigoUsuario' => trim($codigo)])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'IdUsuario', $id])
            ->exists();
    }

    private function obtenerModeloValidado(string $id): Usuario
    {
        $modelo = Usuario::listOne($id);
        if (!$modelo) {
            throw new ValidationException(
                Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],
                'No se encontró el usuario solicitado.',
                404
            );
        }
        return $modelo;
    }

    private function validarProcesarModelo(Usuario $modelo): array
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
