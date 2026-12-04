<?php

namespace common\services;

use common\models\Estado;
use common\models\seguridad\Modulo;
use common\models\seguridad\Usuario;
use common\models\seguridad\UsuarioContextoActivo;
use Yii;
use yii\helpers\ArrayHelper;
use yii\web\ForbiddenHttpException;

class ContextoActivoService
{
    public function obtenerOpcionesNavbar(): array
    {
        /** @var Usuario|null $usuario */
        $usuario = Yii::$app->user->identity;
        $contexto = Yii::$app->userContext->contexto();
        $moduloActivo = Yii::$app->userContext->moduloActivo();

        $gestiones = [];
        $estadosPoa = [];
        $unidades = [];

        if ($moduloActivo && $usuario) {
            $gestiones = ArrayHelper::map(
                $usuario->getGestionesPermitidas(),
                'IdGestion',
                'Gestion'
            );

            // Si la gestión guardada ya no es válida, limpia la cascada.
            if ($contexto?->IdGestion && !isset($gestiones[$contexto->IdGestion])) {
                $this->resetCascadaDesdeGestion($contexto);
                $contexto = Yii::$app->userContext->contexto();
            }

            if ($contexto?->IdGestion) {
                $estadosPoa = ArrayHelper::map(
                    $usuario->getEstadosPoaPermitidos($contexto->IdGestion),
                    'IdEstadoPoa',
                    'Codigo'
                );

                if ($contexto->IdEstadoPoa && !isset($estadosPoa[$contexto->IdEstadoPoa])) {
                    $contexto->IdEstadoPoa = null;
                    $contexto->IdUnidadEjecutora = null;
                    $this->guardarContexto($contexto);
                }
            }

            if ($contexto?->IdGestion && $contexto?->IdEstadoPoa) {
                // getLlavesPermitidas retorna IdUe (PK actual de UnidadesEjecutoras).
                $unidades = ArrayHelper::map(
                    $usuario->getLlavesPermitidas($contexto->IdGestion, $contexto->IdEstadoPoa),
                    'IdUe',
                    'Compuesto'
                );

                if ($contexto->IdUnidadEjecutora && !isset($unidades[$contexto->IdUnidadEjecutora])) {
                    $contexto->IdUnidadEjecutora = null;
                    $this->guardarContexto($contexto);
                }
            }
        }

        return [
            'gestiones' => $gestiones,
            'estadosPoa' => $estadosPoa,
            'unidades' => $unidades,
            'pei' => Yii::$app->contexto->pei(),
        ];
    }

    /**
     * @throws ForbiddenHttpException
     */
    public function seleccionarModulo(string $id): ?Modulo
    {
        /** @var Usuario|null $usuario */
        $usuario = Yii::$app->user->identity;
        if (!$usuario) {
            throw new ForbiddenHttpException('Sesión no válida.');
        }

        $permitidos = ArrayHelper::getColumn($usuario->getModulosPermitidos(), 'IdModulo');
        if (!in_array($id, $permitidos, true)) {
            throw new ForbiddenHttpException('No tiene acceso al módulo seleccionado.');
        }

        $contexto = $this->obtenerOCrearContexto();
        $contexto->IdModulo = $id;
        $contexto->IdGestion = null;
        $contexto->IdEstadoPoa = null;
        $contexto->IdUnidadEjecutora = null;
        $contexto->CodigoEstado = Estado::ESTADO_VIGENTE;
        $contexto->FechaHoraActualizacion = date('Y-m-d H:i:s');
        $this->guardarContexto($contexto);

        Yii::$app->contexto->setPeiVigente();

        return Modulo::findOne($id);
    }

    /**
     * @throws ForbiddenHttpException
     */
    public function cambiarGestion(string $id): void
    {
        $contexto = $this->obtenerContexto();
        if (!$contexto) {
            return;
        }

        $this->assertGestionPermitida($id);

        $contexto->IdGestion = $id;
        $contexto->IdEstadoPoa = null;
        $contexto->IdUnidadEjecutora = null;
        $contexto->FechaHoraActualizacion = date('Y-m-d H:i:s');
        $this->guardarContexto($contexto);
    }

    /**
     * @throws ForbiddenHttpException
     */
    public function cambiarEstadoPoa(string $id): void
    {
        $contexto = $this->obtenerContexto();
        if (!$contexto || !$contexto->IdGestion) {
            return;
        }

        $this->assertEstadoPoaPermitido($contexto->IdGestion, $id);

        $contexto->IdEstadoPoa = $id;
        $contexto->IdUnidadEjecutora = null;
        $contexto->FechaHoraActualizacion = date('Y-m-d H:i:s');
        $this->guardarContexto($contexto);
    }

    /**
     * @throws ForbiddenHttpException
     */
    public function cambiarUnidadEjecutora(string $id): void
    {
        $contexto = $this->obtenerContexto();
        if (!$contexto || !$contexto->IdGestion || !$contexto->IdEstadoPoa) {
            return;
        }

        $this->assertUnidadPermitida($contexto->IdGestion, $contexto->IdEstadoPoa, $id);

        $contexto->IdUnidadEjecutora = $id;
        $contexto->FechaHoraActualizacion = date('Y-m-d H:i:s');
        $this->guardarContexto($contexto);
    }

    private function assertGestionPermitida(string $idGestion): void
    {
        /** @var Usuario $usuario */
        $usuario = Yii::$app->user->identity;
        $ids = ArrayHelper::getColumn($usuario->getGestionesPermitidas(), 'IdGestion');
        if (!in_array($idGestion, $ids, true)) {
            throw new ForbiddenHttpException('Gestión no permitida para el usuario.');
        }
    }

    private function assertEstadoPoaPermitido(string $idGestion, string $idEstadoPoa): void
    {
        /** @var Usuario $usuario */
        $usuario = Yii::$app->user->identity;
        $ids = ArrayHelper::getColumn($usuario->getEstadosPoaPermitidos($idGestion), 'IdEstadoPoa');
        if (!in_array($idEstadoPoa, $ids, true)) {
            throw new ForbiddenHttpException('Estado POA no permitido para la gestión seleccionada.');
        }
    }

    private function assertUnidadPermitida(string $idGestion, string $idEstadoPoa, string $idUe): void
    {
        /** @var Usuario $usuario */
        $usuario = Yii::$app->user->identity;
        $ids = ArrayHelper::getColumn(
            $usuario->getLlavesPermitidas($idGestion, $idEstadoPoa),
            'IdUe'
        );
        if (!in_array($idUe, $ids, true)) {
            throw new ForbiddenHttpException('Unidad ejecutora no permitida para el contexto actual.');
        }
    }

    private function resetCascadaDesdeGestion(UsuarioContextoActivo $contexto): void
    {
        $contexto->IdGestion = null;
        $contexto->IdEstadoPoa = null;
        $contexto->IdUnidadEjecutora = null;
        $contexto->FechaHoraActualizacion = date('Y-m-d H:i:s');
        $this->guardarContexto($contexto);
    }

    private function obtenerContexto(): ?UsuarioContextoActivo
    {
        return UsuarioContextoActivo::findOne([
            'IdUsuario' => Yii::$app->user->id,
        ]);
    }

    private function obtenerOCrearContexto(): UsuarioContextoActivo
    {
        $contexto = $this->obtenerContexto();
        if ($contexto) {
            return $contexto;
        }

        $contexto = new UsuarioContextoActivo();
        $contexto->IdUsuario = Yii::$app->user->id;
        $contexto->Usuario = Yii::$app->user->identity->IdUsuario;
        $contexto->CodigoEstado = Estado::ESTADO_VIGENTE;

        return $contexto;
    }

    private function guardarContexto(UsuarioContextoActivo $contexto): void
    {
        $contexto->Usuario = Yii::$app->user->identity->IdUsuario;
        $contexto->save(false);
    }
}
