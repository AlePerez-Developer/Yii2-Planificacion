<?php

namespace common\services;

use common\models\Estado;
use common\models\seguridad\Modulo;
use common\models\seguridad\Usuario;
use common\models\seguridad\UsuarioContextoActivo;
use Yii;
use yii\db\Expression;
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
            $idModulo = (string)$moduloActivo->IdModulo;

            $gestiones = ArrayHelper::map(
                $usuario->getGestionesPermitidas($idModulo),
                'IdGestion',
                'Gestion'
            );

            // Si la gestión guardada ya no es válida, limpia la cascada.
            if ($contexto?->IdGestion && !$this->contieneId($gestiones, (string)$contexto->IdGestion)) {
                $this->resetCascadaDesdeGestion($contexto);
                $contexto = Yii::$app->userContext->contexto();
            }

            if ($contexto?->IdGestion) {
                $estadosPoa = ArrayHelper::map(
                    $usuario->getEstadosPoaPermitidos($contexto->IdGestion, $idModulo),
                    'IdEstadoPoa',
                    'Codigo'
                );

                if ($contexto->IdEstadoPoa && !$this->contieneId($estadosPoa, (string)$contexto->IdEstadoPoa)) {
                    $contexto->IdEstadoPoa = null;
                    $contexto->IdUe = null;
                    $this->guardarContexto($contexto);
                }
            }

            if ($contexto?->IdGestion && $contexto?->IdEstadoPoa) {
                $unidades = ArrayHelper::map(
                    $usuario->getLlavesPermitidas($contexto->IdGestion, $contexto->IdEstadoPoa, $idModulo),
                    'IdUe',
                    'Compuesto'
                );

                if ($contexto->IdUe && !$this->contieneId($unidades, (string)$contexto->IdUe)) {
                    $contexto->IdUe = null;
                    $this->guardarContexto($contexto);
                }
            }
        }

        $selectedGestion = $this->resolverClaveEnMapa($gestiones, $contexto?->IdGestion);
        $selectedEstadoPoa = $this->resolverClaveEnMapa($estadosPoa, $contexto?->IdEstadoPoa);
        $selectedUe = $this->resolverClaveEnMapa($unidades, $contexto?->IdUe);

        return [
            'gestiones' => $gestiones,
            'estadosPoa' => $estadosPoa,
            'unidades' => $unidades,
            'selectedGestion' => $selectedGestion,
            'selectedEstadoPoa' => $selectedEstadoPoa,
            'selectedUe' => $selectedUe,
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
        if (!$this->estaEnLista($id, $permitidos)) {
            throw new ForbiddenHttpException('No tiene acceso al módulo seleccionado.');
        }

        $contexto = $this->obtenerOCrearContexto();
        $mismoModulo = $contexto->IdModulo !== null
            && strtoupper(trim((string)$contexto->IdModulo)) === strtoupper(trim($id));

        if (!$mismoModulo) {
            if ($contexto->IdModulo !== null && trim((string)$contexto->IdModulo) !== '') {
                $this->guardarContextoEnSesion($contexto);
            }

            $previo = $this->obtenerContextoDeSesion($id);
            $contexto->IdModulo = $id;
            $contexto->IdGestion = $previo['IdGestion'] ?? null;
            $contexto->IdEstadoPoa = $previo['IdEstadoPoa'] ?? null;
            $contexto->IdUe = $previo['IdUe'] ?? null;
        }

        $contexto->CodigoEstado = Estado::ESTADO_VIGENTE;
        $contexto->FechaHoraActualizacion = new Expression('GETDATE()');
        $this->guardarContexto($contexto);
        $this->guardarContextoEnSesion($contexto);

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

        $this->assertGestionPermitida($id, $contexto->IdModulo);

        $contexto->IdGestion = $id;
        $contexto->IdEstadoPoa = null;
        $contexto->IdUe = null;
        $contexto->FechaHoraActualizacion = new Expression('GETDATE()');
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

        $this->assertEstadoPoaPermitido($contexto->IdGestion, $id, $contexto->IdModulo);

        $contexto->IdEstadoPoa = $id;
        $contexto->IdUe = null;
        $contexto->FechaHoraActualizacion = new Expression('GETDATE()');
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

        $this->assertUnidadPermitida($contexto->IdGestion, $contexto->IdEstadoPoa, $id, $contexto->IdModulo);

        $contexto->IdUe = $id;
        $contexto->FechaHoraActualizacion = new Expression('GETDATE()');
        $this->guardarContexto($contexto);
    }

    private function assertGestionPermitida(string $idGestion, ?string $idModulo = null): void
    {
        /** @var Usuario $usuario */
        $usuario = Yii::$app->user->identity;
        $ids = ArrayHelper::getColumn($usuario->getGestionesPermitidas($idModulo), 'IdGestion');
        if (!$this->estaEnLista($idGestion, $ids)) {
            throw new ForbiddenHttpException('Gestión no permitida para el usuario.');
        }
    }

    private function assertEstadoPoaPermitido(string $idGestion, string $idEstadoPoa, ?string $idModulo = null): void
    {
        /** @var Usuario $usuario */
        $usuario = Yii::$app->user->identity;
        $ids = ArrayHelper::getColumn($usuario->getEstadosPoaPermitidos($idGestion, $idModulo), 'IdEstadoPoa');
        if (!$this->estaEnLista($idEstadoPoa, $ids)) {
            throw new ForbiddenHttpException('Estado POA no permitido para la gestión seleccionada.');
        }
    }

    private function assertUnidadPermitida(string $idGestion, string $idEstadoPoa, string $idUe, ?string $idModulo = null): void
    {
        /** @var Usuario $usuario */
        $usuario = Yii::$app->user->identity;
        $ids = ArrayHelper::getColumn(
            $usuario->getLlavesPermitidas($idGestion, $idEstadoPoa, $idModulo),
            'IdUe'
        );
        if (!$this->estaEnLista($idUe, $ids)) {
            throw new ForbiddenHttpException('Unidad ejecutora no permitida para el contexto actual.');
        }
    }

    private function estaEnLista(string $id, array $lista): bool
    {
        $needle = strtoupper(trim($id));
        foreach ($lista as $item) {
            if (strtoupper(trim((string)$item)) === $needle) {
                return true;
            }
        }
        return false;
    }

    private function contieneId(array $mapa, string $id): bool
    {
        return $this->estaEnLista($id, array_keys($mapa));
    }

    private function resolverClaveEnMapa(array $mapa, ?string $id): ?string
    {
        $needle = strtoupper(trim((string)$id));
        if ($needle === '') {
            return null;
        }
        foreach (array_keys($mapa) as $clave) {
            if (strtoupper(trim((string)$clave)) === $needle) {
                return (string)$clave;
            }
        }
        return null;
    }

    private function resetCascadaDesdeGestion(UsuarioContextoActivo $contexto): void
    {
        $contexto->IdGestion = null;
        $contexto->IdEstadoPoa = null;
        $contexto->IdUe = null;
        $contexto->FechaHoraActualizacion = new Expression('GETDATE()');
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
        $this->guardarContextoEnSesion($contexto);
    }

    private function guardarContextoEnSesion(UsuarioContextoActivo $contexto): void
    {
        $idModulo = strtoupper(trim((string)($contexto->IdModulo ?? '')));
        if ($idModulo === '') {
            return;
        }

        $mapa = Yii::$app->session->get('contexto_activo_modulos', []);
        if (!is_array($mapa)) {
            $mapa = [];
        }

        $mapa[$idModulo] = [
            'IdGestion' => $contexto->IdGestion ?: null,
            'IdEstadoPoa' => $contexto->IdEstadoPoa ?: null,
            'IdUe' => $contexto->IdUe ?: null,
        ];

        Yii::$app->session->set('contexto_activo_modulos', $mapa);
    }

    private function obtenerContextoDeSesion(string $idModulo): array
    {
        $clave = strtoupper(trim($idModulo));
        $mapa = Yii::$app->session->get('contexto_activo_modulos', []);
        if (!is_array($mapa) || !isset($mapa[$clave]) || !is_array($mapa[$clave])) {
            return [];
        }

        return $mapa[$clave];
    }
}
