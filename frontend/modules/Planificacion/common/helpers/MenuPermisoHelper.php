<?php

namespace app\modules\Planificacion\common\helpers;

use common\models\Estado;
use common\models\seguridad\Menu;
use common\models\seguridad\Permiso;
use common\models\seguridad\Rol;
use common\models\seguridad\RolMenuPermiso;
use common\models\seguridad\UsuarioRol;
use Yii;
use yii\web\ForbiddenHttpException;

class MenuPermisoHelper
{
    /** @var array{existentes: array<string, true>, porRuta: array<string, array<string, bool>>}|null */
    private static ?array $cache = null;

    public static function normalizar(string $ruta): string
    {
        $ruta = strtolower(trim($ruta));
        $ruta = ltrim($ruta, '/');
        return explode('?', $ruta)[0] . (str_contains($ruta, '?') ? '?' . explode('?', $ruta, 2)[1] : '');
    }

    public static function codigoDeAccion(string $actionId): string
    {
        $id = strtolower($actionId);
        if (str_contains($id, 'reporte')) {
            return 'reporte';
        }
        if (str_contains($id, 'elimin') || str_contains($id, 'borrar')) {
            return 'eliminar';
        }
        if (preg_match('/^(guardar|crear|insertar|alta|asignar)/', $id) || str_contains($id, 'guardar')) {
            return 'guardar';
        }
        if (preg_match('/^(actualizar|editar|cambiar-estado|modificar|finalizar)/', $id)
            || str_contains($id, 'actualizar')
            || str_contains($id, 'cambiar-estado')) {
            return 'editar';
        }

        return 'ver';
    }

    /**
     * Compatibilidad con el control de edición POA. "crear" equivale a guardar.
     *
     * @return array{ver: bool, crear: bool, guardar: bool, editar: bool, eliminar: bool, reporte: bool}
     */
    public static function permisosPagina(): array
    {
        $flags = self::banderasPagina();

        return [
            'ver' => $flags['ver'],
            'crear' => $flags['guardar'],
            'guardar' => $flags['guardar'],
            'editar' => $flags['editar'],
            'eliminar' => $flags['eliminar'],
            'reporte' => $flags['reporte'],
        ];
    }

    /**
     * @throws ForbiddenHttpException
     */
    public static function asegurar(string $tipo): void
    {
        $mapa = [
            'crear' => 'guardar',
            'guardar' => 'guardar',
            'editar' => 'editar',
            'eliminar' => 'eliminar',
            'reporte' => 'reporte',
            'ver' => 'ver',
        ];
        $codigo = $mapa[strtolower($tipo)] ?? 'ver';
        self::asegurarAccion(self::rutaPaginaActual(), $codigo);
    }

    /**
     * @return array{ver: bool, guardar: bool, editar: bool, eliminar: bool, reporte: bool}
     */
    public static function banderasPagina(): array
    {
        $clave = self::normalizar(self::rutaPaginaActual());
        $mapa = self::mapa();
        if (!isset($mapa['existentes'][$clave])) {
            return [
                'ver' => false,
                'guardar' => false,
                'editar' => false,
                'eliminar' => false,
                'reporte' => false,
            ];
        }

        return $mapa['porRuta'][$clave] ?? [
            'ver' => false,
            'guardar' => false,
            'editar' => false,
            'eliminar' => false,
            'reporte' => false,
        ];
    }

    /**
     * @return array<string, true>|null
     */
    public static function rutasVisibles(): ?array
    {
        return self::mapa()['conVer'];
    }

    public static function puedeVer(string $ruta, ?array $visibles = null): bool
    {
        $clave = self::normalizar($ruta);
        $mapa = self::mapa();
        if (!isset($mapa['existentes'][$clave])) {
            return false;
        }
        $conVer = $visibles ?? $mapa['conVer'];

        return isset($conVer[$clave]);
    }

    /**
     * @throws ForbiddenHttpException
     */
    public static function asegurarAccion(string $rutaMenu, string $codigo): void
    {
        $clave = self::normalizar($rutaMenu);
        $mapa = self::mapa();
        if (!isset($mapa['existentes'][$clave])) {
            throw new ForbiddenHttpException('No tiene permiso para esta acción.');
        }

        $flags = $mapa['porRuta'][$clave] ?? [];
        if (!empty($flags[$codigo])) {
            return;
        }

        throw new ForbiddenHttpException('No tiene permiso para esta acción.');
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
     * @return array{existentes: array<string, true>, conVer: array<string, true>, porRuta: array<string, array<string, bool>>}
     */
    private static function mapa(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $vacio = ['existentes' => [], 'conVer' => [], 'porRuta' => []];
        $usuario = Yii::$app->user->identity;
        if (!$usuario) {
            self::$cache = $vacio;
            return self::$cache;
        }

        $menus = Menu::find()->alias('m')
            ->select(['m.Ruta'])
            ->where(['m.CodigoEstado' => Estado::ESTADO_VIGENTE])
            ->andWhere(['not', ['m.Ruta' => null]])
            ->andWhere(['<>', 'm.Ruta', '']);

        $existentes = [];
        foreach ($menus->asArray()->all() as $menu) {
            $clave = self::normalizar((string)$menu['Ruta']);
            if ($clave !== '') {
                $existentes[$clave] = true;
            }
        }

        $porRuta = [];
        $conVer = [];
        if ($existentes !== []) {
            $query = RolMenuPermiso::find()->alias('rmp')
                ->innerJoin(['ur' => UsuarioRol::tableName()], 'ur.IdRol = rmp.IdRol')
                ->innerJoin(['r' => Rol::tableName()], 'r.IdRol = rmp.IdRol')
                ->innerJoin(['m' => Menu::tableName()], 'm.IdMenu = rmp.IdMenu')
                ->innerJoin(['p' => Permiso::tableName()], 'p.IdPermiso = rmp.IdPermiso')
                ->select(['m.Ruta', 'p.CodigoPermiso'])
                ->where([
                    'ur.IdUsuario' => (string)$usuario->IdUsuario,
                    'ur.CodigoEstado' => Estado::ESTADO_VIGENTE,
                    'r.CodigoEstado' => Estado::ESTADO_VIGENTE,
                    'rmp.CodigoEstado' => Estado::ESTADO_VIGENTE,
                    'm.CodigoEstado' => Estado::ESTADO_VIGENTE,
                    'p.CodigoEstado' => Estado::ESTADO_VIGENTE,
                ]);
            foreach ($query->asArray()->all() as $fila) {
                $clave = self::normalizar((string)($fila['Ruta'] ?? ''));
                $codigo = strtolower(trim((string)($fila['CodigoPermiso'] ?? '')));
                if ($clave === '' || !isset($existentes[$clave]) || !in_array($codigo, ['ver', 'guardar', 'editar', 'eliminar', 'reporte'], true)) {
                    continue;
                }
                if (!isset($porRuta[$clave])) {
                    $porRuta[$clave] = ['ver' => false, 'guardar' => false, 'editar' => false, 'eliminar' => false, 'reporte' => false];
                }
                $porRuta[$clave][$codigo] = true;
                if ($codigo === 'ver') {
                    $conVer[$clave] = true;
                }
            }
        }

        self::$cache = [
            'existentes' => $existentes,
            'conVer' => $conVer,
            'porRuta' => $porRuta,
        ];

        return self::$cache;
    }
}
