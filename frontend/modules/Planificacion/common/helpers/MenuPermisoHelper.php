<?php

namespace app\modules\Planificacion\common\helpers;

use app\modules\Planificacion\common\exceptions\ValidationException;
use common\models\Estado;
use common\models\seguridad\Menu;
use common\models\seguridad\Permiso;
use common\models\seguridad\Rol;
use common\models\seguridad\RolMenuPermiso;
use common\models\seguridad\UsuarioRol;
use Yii;

class MenuPermisoHelper
{
    public static function normalizar(string $ruta): string
    {
        $ruta = strtolower(trim($ruta));
        return ltrim($ruta, '/');
    }

    /**
     * @return array<string, bool>|null null = sin filas de permiso (no restringir)
     */
    public static function rutasVisibles(): ?array
    {
        $filas = self::filas();
        if ($filas === null) {
            return null;
        }
        if ($filas === []) {
            return [];
        }

        $visibles = [];
        foreach ($filas as $fila) {
            if ((int)($fila['PuedeVer'] ?? 0) !== 1) {
                continue;
            }
            $visibles[self::normalizar((string)$fila['Ruta'])] = true;
        }
        return $visibles;
    }

    public static function puedeVer(string $ruta, ?array $visibles = null): bool
    {
        if ($visibles === null) {
            $visibles = self::rutasVisibles();
        }
        if ($visibles === null) {
            return true;
        }
        return isset($visibles[self::normalizar($ruta)]);
    }

    /**
     * @return array{ver: bool, crear: bool, editar: bool, eliminar: bool}
     */
    public static function permisosPagina(): array
    {
        $permitido = ['ver' => true, 'crear' => true, 'editar' => true, 'eliminar' => true];
        $filas = self::filas();
        if ($filas === null) {
            return $permitido;
        }

        $ruta = self::normalizar(self::rutaPaginaActual());
        $base = explode('?', $ruta)[0];
        $encontrado = null;
        foreach ($filas as $fila) {
            $menu = self::normalizar((string)$fila['Ruta']);
            if ($menu === $ruta) {
                $encontrado = $fila;
                break;
            }
            if ($encontrado === null && $menu === $base) {
                $encontrado = $fila;
            }
        }
        if ($encontrado === null) {
            return ['ver' => true, 'crear' => false, 'editar' => false, 'eliminar' => false];
        }

        return [
            'ver' => (int)($encontrado['PuedeVer'] ?? 0) === 1,
            'crear' => (int)($encontrado['PuedeCrear'] ?? 0) === 1,
            'editar' => (int)($encontrado['PuedeEditar'] ?? 0) === 1,
            'eliminar' => (int)($encontrado['PuedeEliminar'] ?? 0) === 1,
        ];
    }

    /**
     * @throws ValidationException
     */
    public static function asegurar(string $accion): void
    {
        $permisos = self::permisosPagina();
        $clave = match ($accion) {
            'crear' => 'crear',
            'eliminar' => 'eliminar',
            default => 'editar',
        };
        if ($permisos[$clave]) {
            return;
        }

        throw new ValidationException(
            Yii::$app->params['ERROR_ENVIO_DATOS'],
            'No tiene permiso para realizar esta acción en el menú actual.',
            403
        );
    }

    public static function rutaPaginaActual(): string
    {
        $controller = Yii::$app->controller;
        $ruta = $controller ? $controller->uniqueId . '/index' : '';
        $formulario = Yii::$app->request->get('formulario', Yii::$app->request->post('formulario', ''));
        if ($formulario !== '' && $formulario !== null) {
            $ruta .= '?formulario=' . (int)$formulario;
        }
        return $ruta;
    }

    /**
     * Obtiene permisos efectivos del usuario desde seguridad.UsuarioRol + seguridad.RolMenuPermiso.
     *
     * @return array<int, array<string, mixed>>|null
     */
    private static function filas(): ?array
    {
        $usuario = Yii::$app->user->identity;
        $contexto = Yii::$app->userContext->contexto();
        if (!$usuario || !$contexto) {
            return [];
        }

        $idUsuario = (string)$usuario->IdUsuario;
        $idModulo = (string)($contexto->IdModulo ?? '');

        $query = RolMenuPermiso::find()->alias('RMP')
            ->innerJoin(['UR' => UsuarioRol::tableName()], 'UR.IdRol = RMP.IdRol')
            ->innerJoin(['R' => Rol::tableName()], 'R.IdRol = RMP.IdRol')
            ->innerJoin(['M' => Menu::tableName()], 'M.IdMenu = RMP.IdMenu')
            ->innerJoin(['P' => Permiso::tableName()], 'P.IdPermiso = RMP.IdPermiso')
            ->select([
                'M.Ruta',
                'P.CodigoPermiso',
            ])
            ->where([
                'UR.IdUsuario' => $idUsuario,
                'UR.CodigoEstado' => Estado::ESTADO_VIGENTE,
                'R.CodigoEstado' => Estado::ESTADO_VIGENTE,
                'RMP.CodigoEstado' => Estado::ESTADO_VIGENTE,
                'M.CodigoEstado' => Estado::ESTADO_VIGENTE,
                'P.CodigoEstado' => Estado::ESTADO_VIGENTE,
            ]);

        if ($idModulo !== '') {
            $query->andWhere(['M.IdModulo' => $idModulo]);
        }

        $registros = $query->asArray()->all();
        if ($registros === []) {
            return null;
        }

        $agrupado = [];
        foreach ($registros as $reg) {
            $ruta = trim((string)($reg['Ruta'] ?? ''));
            if ($ruta === '') {
                continue;
            }
            $clave = self::normalizar($ruta);
            if (!isset($agrupado[$clave])) {
                $agrupado[$clave] = [
                    'Ruta' => $ruta,
                    'PuedeVer' => 0,
                    'PuedeCrear' => 0,
                    'PuedeEditar' => 0,
                    'PuedeEliminar' => 0,
                ];
            }

            $codigo = strtoupper(trim((string)($reg['CodigoPermiso'] ?? '')));
            if (in_array($codigo, ['VER', 'VIEW', 'READ', 'LISTAR', 'CONSULTAR'], true)) {
                $agrupado[$clave]['PuedeVer'] = 1;
            } elseif (in_array($codigo, ['CREAR', 'CREATE', 'GUARDAR', 'INSERTAR', 'ALTA'], true)) {
                $agrupado[$clave]['PuedeCrear'] = 1;
                $agrupado[$clave]['PuedeVer'] = 1;
            } elseif (in_array($codigo, ['EDITAR', 'UPDATE', 'ACTUALIZAR', 'MODIFICAR'], true)) {
                $agrupado[$clave]['PuedeEditar'] = 1;
                $agrupado[$clave]['PuedeVer'] = 1;
            } elseif (in_array($codigo, ['ELIMINAR', 'DELETE', 'BAJA'], true)) {
                $agrupado[$clave]['PuedeEliminar'] = 1;
                $agrupado[$clave]['PuedeVer'] = 1;
            } else {
                $agrupado[$clave]['PuedeVer'] = 1;
            }
        }

        return $agrupado === [] ? null : array_values($agrupado);
    }
}
