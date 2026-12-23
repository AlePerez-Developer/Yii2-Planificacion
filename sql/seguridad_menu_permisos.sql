/*
  Ajustes de seguridad.Menus / seguridad.Permisos y carga inicial.
  Ejecutar en la base de Planificación después de seguridad SQL.sql.
  Idempotente: se puede correr más de una vez.
*/

IF COL_LENGTH('seguridad.Menus', 'CodigoPermiso') IS NOT NULL
BEGIN
    ALTER TABLE seguridad.Menus DROP COLUMN CodigoPermiso;
END
GO

IF NOT EXISTS (
    SELECT 1 FROM sys.indexes
    WHERE name = 'UX_Permisos_CodigoPermiso' AND object_id = OBJECT_ID('seguridad.Permisos')
)
BEGIN
    CREATE UNIQUE INDEX UX_Permisos_CodigoPermiso
        ON seguridad.Permisos (CodigoPermiso)
        WHERE CodigoEstado <> 'E';
END
GO

IF NOT EXISTS (
    SELECT 1 FROM sys.indexes
    WHERE name = 'UX_Menus_Modulo_Ruta' AND object_id = OBJECT_ID('seguridad.Menus')
)
BEGIN
    CREATE UNIQUE INDEX UX_Menus_Modulo_Ruta
        ON seguridad.Menus (IdModulo, Ruta)
        WHERE Ruta IS NOT NULL AND CodigoEstado <> 'E';
END
GO

DECLARE @IdUsuario uniqueidentifier =
    (SELECT TOP 1 IdUsuario FROM seguridad.Usuarios WHERE CodigoEstado = 'V' ORDER BY FechaHoraRegistro);

IF @IdUsuario IS NULL
BEGIN
    RAISERROR('No hay un usuario vigente para registrar permisos y menús.', 16, 1);
    RETURN;
END

DECLARE @Permisos TABLE (Codigo varchar(50), Descripcion varchar(500));
INSERT INTO @Permisos (Codigo, Descripcion) VALUES
    ('ver', 'Ver la opción de menú y consultar'),
    ('guardar', 'Crear registros y abrir el formulario de alta'),
    ('editar', 'Modificar registros y cambiar estado'),
    ('eliminar', 'Dar de baja registros'),
    ('reporte', 'Generar el reporte PDF');

INSERT INTO seguridad.Permisos (IdPermiso, Descripcion, CodigoPermiso, CodigoEstado, IdUsuario)
SELECT NEWID(), p.Descripcion, p.Codigo, 'V', @IdUsuario
FROM @Permisos p
WHERE NOT EXISTS (
    SELECT 1 FROM seguridad.Permisos x
    WHERE x.CodigoPermiso = p.Codigo AND x.CodigoEstado <> 'E'
);

DECLARE @Modulos TABLE (IdModulo uniqueidentifier, Marca varchar(50));
INSERT INTO @Modulos (IdModulo, Marca)
SELECT IdModulo, 'Planificacion'
FROM seguridad.Modulos
WHERE CodigoEstado = 'V'
  AND (RoutePrefix = 'Planificacion' OR Codigo = 'Planificacion' OR DashboardRoute LIKE 'Planificacion/%');

INSERT INTO @Modulos (IdModulo, Marca)
SELECT IdModulo, 'GestionUsuarios'
FROM seguridad.Modulos
WHERE CodigoEstado = 'V'
  AND (RoutePrefix = 'GestionUsuarios' OR Codigo = 'GestionUsuarios' OR DashboardRoute LIKE 'GestionUsuarios/%');

DECLARE @Rutas TABLE (Marca varchar(50), Nombre varchar(500), Ruta varchar(500));
INSERT INTO @Rutas (Marca, Nombre, Ruta) VALUES
    ('Planificacion', 'Periodo PEI', 'Planificacion/peis/index'),
    ('Planificacion', 'Áreas estratégicas', 'Planificacion/area-estrategica/index'),
    ('Planificacion', 'Políticas estratégicas', 'Planificacion/politica-estrategica/index'),
    ('Planificacion', 'Objetivos estratégicos', 'Planificacion/obj-estrategico/index'),
    ('Planificacion', 'Acciones estratégicas', 'Planificacion/accion-estrategica/index'),
    ('Planificacion', 'Indicadores de acciones', 'Planificacion/indicador-estrategico-accion/index'),
    ('Planificacion', 'Indicadores estratégicos', 'Planificacion/indicador-estrategico/index'),
    ('Planificacion', 'Asignación de DA', 'Planificacion/indicador-da/index'),
    ('Planificacion', 'Asignación programa proyecto actividad', 'Planificacion/indicador-programa-proyecto-actividad/index'),
    ('Planificacion', 'Programación global', 'Planificacion/indicador-estrategico-programacion-global/index'),
    ('Planificacion', 'Programación anual estratégica', 'Planificacion/indicador-estrategico-programacion-anual/index'),
    ('Planificacion', 'Direcciones administrativas', 'Planificacion/da/index'),
    ('Planificacion', 'Unidades ejecutoras', 'Planificacion/unidad-ejecutora/index'),
    ('Planificacion', 'Programas', 'Planificacion/programa/index'),
    ('Planificacion', 'Proyectos', 'Planificacion/proyecto/index'),
    ('Planificacion', 'Actividades', 'Planificacion/actividad/index'),
    ('Planificacion', 'Llaves presupuestarias', 'Planificacion/llave-presupuestaria/index'),
    ('Planificacion', 'Indicadores presupuestarios', 'Planificacion/indicador-presupuestario/index'),
    ('Planificacion', 'Programación anual POA', 'Planificacion/indicador-poa-programacion-anual/index'),
    ('Planificacion', 'Programación trimestral POA', 'Planificacion/indicador-poa-programacion-trimestral/index'),
    ('Planificacion', 'Programación trimestral', 'Planificacion/indicador-programacion-trimestral/index'),
    ('Planificacion', 'Categorías de indicadores', 'Planificacion/cat-categorias-indicadores/index'),
    ('Planificacion', 'Tipos de resultado', 'Planificacion/cat-tipos-resultados/index'),
    ('Planificacion', 'Unidades de indicador', 'Planificacion/cat-unidades-indicadores/index'),
    ('Planificacion', 'Objetivos institucionales', 'Planificacion/obj-institucional/index'),
    ('Planificacion', 'Objetivos específicos', 'Planificacion/obj-especifico/index'),
    ('Planificacion', 'Dashboard', 'Planificacion/dashboard/index'),
    ('Planificacion', 'Programación trimestral estratégica', 'Planificacion/indicador-estrategico-programacion-trimestral/index'),
    ('Planificacion', 'Indicadores de unidad', 'Planificacion/indicador-estrategico-unidad/index'),
    ('Planificacion', 'Indicadores', 'Planificacion/indicador/index'),
    ('Planificacion', 'Programar indicador', 'Planificacion/programar-indicador/index'),
    ('Planificacion', 'Indicador apertura', 'Planificacion/indicador-apertura/index'),
    ('Planificacion', 'UE', 'Planificacion/ue/index'),
    ('Planificacion', 'Estado POA', 'Planificacion/estado-poa/index'),
    ('Planificacion', 'Cargos', 'Planificacion/cargos/index'),
    ('Planificacion', 'Unidades SOA', 'Planificacion/unidades-soa/index'),
    ('Planificacion', 'Unidades cargos', 'Planificacion/unidades-cargos/index'),
    ('Planificacion', 'Apertura programática', 'Planificacion/apertura-programatica/index'),
    ('Planificacion', 'Ítems', 'Planificacion/items/index'),
    ('Planificacion', 'Ítems catalogados', 'Planificacion/items-catalogados/index'),
    ('Planificacion', 'Ítems catalogados formulario 7', 'Planificacion/items-catalogados/index?formulario=7'),
    ('Planificacion', 'Ítems catalogados formulario 8', 'Planificacion/items-catalogados/index?formulario=8'),
    ('Planificacion', 'Ítems catalogados formulario 9', 'Planificacion/items-catalogados/index?formulario=9'),
    ('Planificacion', 'Ítems descatalogados', 'Planificacion/items-descatalogados/index'),
    ('Planificacion', 'Ítems descatalogados formulario 10', 'Planificacion/items-descatalogados/index?formulario=10'),
    ('Planificacion', 'Ítems descatalogados formulario 11', 'Planificacion/items-descatalogados/index?formulario=11'),
    ('Planificacion', 'Ítems descatalogados formulario 12', 'Planificacion/items-descatalogados/index?formulario=12'),
    ('Planificacion', 'Ítems descatalogados formulario 13', 'Planificacion/items-descatalogados/index?formulario=13'),
    ('Planificacion', 'Ítems descatalogados formulario 14', 'Planificacion/items-descatalogados/index?formulario=14'),
    ('Planificacion', 'Ítem catalogado', 'Planificacion/item-catalogado/index'),
    ('Planificacion', 'Ítem descatalogado', 'Planificacion/item-descatalogado/index'),
    ('Planificacion', 'Techo unidad', 'Planificacion/techo-unidad/index'),
    ('Planificacion', 'Ingreso', 'Planificacion/ingreso/index'),
    ('Planificacion', 'FODA institución', 'Planificacion/foda-institucion/index'),
    ('Planificacion', 'FODA unidad', 'Planificacion/foda-unidad/index'),
    ('Planificacion', 'Operación', 'Planificacion/operacion/index'),
    ('Planificacion', 'Operación DTIC', 'Planificacion/operacion-dtic/index'),
    ('Planificacion', 'Operación DTIC ítem', 'Planificacion/operacion-dtic-item/index'),
    ('Planificacion', 'Gasto', 'Planificacion/gasto/index'),
    ('Planificacion', 'Fuente', 'Planificacion/fuente/index'),
    ('Planificacion', 'Organismo', 'Planificacion/organismo/index'),
    ('Planificacion', 'Partida', 'Planificacion/partida/index'),
    ('Planificacion', 'Cronograma POA', 'Planificacion/cronograma-poa/index'),
    ('Planificacion', 'Control envío POA', 'Planificacion/control-envio-poa/index'),
    ('Planificacion', 'Enviar POA', 'Planificacion/enviar-poa/index'),
    ('Planificacion', 'Permiso menú', 'Planificacion/permiso-menu/index'),
    ('Planificacion', 'Usuario seguridad', 'Planificacion/usuario-seguridad/index'),
    ('GestionUsuarios', 'Administrar usuarios', 'GestionUsuarios/usuario/index'),
    ('GestionUsuarios', 'Asignar entorno', 'GestionUsuarios/usuario-entorno/index'),
    ('GestionUsuarios', 'Asignar permisos de rol', 'GestionUsuarios/rol-menu-permiso/index'),
    ('GestionUsuarios', 'Roles', 'GestionUsuarios/rol/index'),
    ('GestionUsuarios', 'Módulos', 'GestionUsuarios/modulo/index'),
    ('GestionUsuarios', 'Menú', 'GestionUsuarios/menu/index'),
    ('GestionUsuarios', 'Estados POA', 'GestionUsuarios/estado-poa/index'),
    ('GestionUsuarios', 'Permisos', 'GestionUsuarios/permiso/index'),
    ('GestionUsuarios', 'Dashboard', 'GestionUsuarios/dashboard/index');

INSERT INTO seguridad.Menus (IdMenu, IdModulo, Nombre, Ruta, Icono, CodigoEstado, IdUsuario)
SELECT NEWID(), mo.IdModulo, rt.Nombre, rt.Ruta, 'fas fa-circle', 'V', @IdUsuario
FROM @Rutas rt
INNER JOIN @Modulos mo ON mo.Marca = rt.Marca
WHERE NOT EXISTS (
    SELECT 1 FROM seguridad.Menus m
    WHERE m.IdModulo = mo.IdModulo AND m.Ruta = rt.Ruta AND m.CodigoEstado <> 'E'
);

INSERT INTO seguridad.RolMenuPermiso (IdRol, IdMenu, IdPermiso, CodigoEstado, IdUsuarioRegistro)
SELECT r.IdRol, m.IdMenu, p.IdPermiso, 'V', @IdUsuario
FROM seguridad.Roles r
INNER JOIN seguridad.Menus m ON m.CodigoEstado = 'V'
INNER JOIN @Modulos mo ON mo.IdModulo = m.IdModulo
INNER JOIN seguridad.Permisos p ON p.CodigoEstado = 'V'
    AND p.CodigoPermiso IN ('ver', 'guardar', 'editar', 'eliminar', 'reporte')
WHERE r.CodigoEstado = 'V'
  AND UPPER(r.Rol) LIKE '%ADMINISTRADOR%'
  AND NOT EXISTS (
      SELECT 1 FROM seguridad.RolMenuPermiso x
      WHERE x.IdRol = r.IdRol AND x.IdMenu = m.IdMenu AND x.IdPermiso = p.IdPermiso
  );
GO
