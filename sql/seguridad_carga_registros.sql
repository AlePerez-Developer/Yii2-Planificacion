/*
  Carga de registros de seguridad. No crea tablas.
  Deja seguridad.Usuarios como está.

  Inserta:
  - módulos Planificacion y GestionUsuarios
  - permisos ver, guardar, editar, eliminar, reporte
  - menús de ambos módulos, incluido el dashboard
  - rol ADMINISTRADOR, asignado al usuario indicado
  - todos esos permisos en todos los menús de ese rol
  - el usuario en cada módulo, con las gestiones, estados POA y unidades ejecutoras que ya existen

  Esas tres listas no se recrean aquí. Si EstadosPoa, las gestiones o las unidades
  quedaron vacías, el script se detiene antes de confirmar.
*/

SET NOCOUNT ON;
SET XACT_ABORT ON;

DECLARE @IdUsuario uniqueidentifier = '4FE9CF1F-DC7C-4984-897F-F6F6E382E729';

IF NOT EXISTS (SELECT 1 FROM seguridad.Usuarios WHERE IdUsuario = @IdUsuario)
BEGIN
    RAISERROR('No existe el usuario en seguridad.Usuarios.', 16, 1);
    RETURN;
END

IF NOT EXISTS (SELECT 1 FROM seguridad.EstadosPoa WHERE CodigoEstado <> 'E')
   OR NOT EXISTS (SELECT 1 FROM pei.PlanesEstrategicosInstitucionales_Gestiones WHERE CodigoEstado <> 'E' OR CodigoEstado IS NULL)
   OR NOT EXISTS (SELECT 1 FROM pei.UnidadesEjecutoras WHERE CodigoEstado <> 'E')
BEGIN
    RAISERROR('Hacen falta estados POA, gestiones o unidades ejecutoras vigentes. Esos registros no están en este script.', 16, 1);
    RETURN;
END

BEGIN TRAN;

IF NOT EXISTS (SELECT 1 FROM seguridad.Modulos WHERE Codigo = 'Planificacion' AND CodigoEstado <> 'E')
    INSERT INTO seguridad.Modulos (Codigo, Nombre, RoutePrefix, DashboardRoute, Color, Icono, Orden, Visible, CodigoEstado, IdUsuario)
    VALUES ('Planificacion', 'Planificación', 'Planificacion', 'Planificacion/dashboard/index', '#0ea5e9', 'fas fa-project-diagram', 1, 1, 'V', @IdUsuario);

IF NOT EXISTS (SELECT 1 FROM seguridad.Modulos WHERE Codigo = 'GestionUsuarios' AND CodigoEstado <> 'E')
    INSERT INTO seguridad.Modulos (Codigo, Nombre, RoutePrefix, DashboardRoute, Color, Icono, Orden, Visible, CodigoEstado, IdUsuario)
    VALUES ('GestionUsuarios', 'Gestión de usuarios', 'GestionUsuarios', 'GestionUsuarios/dashboard/index', '#6366f1', 'fas fa-users-cog', 2, 1, 'V', @IdUsuario);

DECLARE @Permisos TABLE (Codigo varchar(50), Descripcion varchar(500));
INSERT INTO @Permisos (Codigo, Descripcion) VALUES
    ('ver', 'Ver la opción de menú y consultar'),
    ('guardar', 'Crear registros y abrir el formulario de alta'),
    ('editar', 'Modificar registros y cambiar estado'),
    ('eliminar', 'Dar de baja registros'),
    ('reporte', 'Generar el reporte PDF');

INSERT INTO seguridad.Permisos (Descripcion, CodigoPermiso, CodigoEstado, IdUsuario)
SELECT p.Descripcion, p.Codigo, 'V', @IdUsuario
FROM @Permisos p
WHERE NOT EXISTS (
    SELECT 1 FROM seguridad.Permisos x
    WHERE x.CodigoPermiso = p.Codigo AND x.CodigoEstado <> 'E'
);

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
    ('GestionUsuarios', 'Dashboard', 'GestionUsuarios/dashboard/index'),
    ('GestionUsuarios', 'Administrar usuarios', 'GestionUsuarios/usuario/index'),
    ('GestionUsuarios', 'Asignar entorno', 'GestionUsuarios/usuario-entorno/index'),
    ('GestionUsuarios', 'Asignar permisos de rol', 'GestionUsuarios/rol-menu-permiso/index'),
    ('GestionUsuarios', 'Roles', 'GestionUsuarios/rol/index'),
    ('GestionUsuarios', 'Módulos', 'GestionUsuarios/modulo/index'),
    ('GestionUsuarios', 'Menú', 'GestionUsuarios/menu/index'),
    ('GestionUsuarios', 'Estados POA', 'GestionUsuarios/estado-poa/index'),
    ('GestionUsuarios', 'Permisos', 'GestionUsuarios/permiso/index');

INSERT INTO seguridad.Menus (IdModulo, Nombre, Ruta, Icono, CodigoEstado, IdUsuario)
SELECT mo.IdModulo, rt.Nombre, rt.Ruta, 'fas fa-circle', 'V', @IdUsuario
FROM @Rutas rt
INNER JOIN seguridad.Modulos mo
    ON mo.Codigo = rt.Marca
   AND mo.CodigoEstado <> 'E'
WHERE NOT EXISTS (
    SELECT 1 FROM seguridad.Menus m
    WHERE m.IdModulo = mo.IdModulo
      AND m.Ruta = rt.Ruta
      AND m.CodigoEstado <> 'E'
);

DECLARE @IdRol uniqueidentifier;

SELECT TOP 1 @IdRol = IdRol
FROM seguridad.Roles
WHERE CodigoEstado <> 'E'
  AND UPPER(LTRIM(RTRIM(Rol))) = 'ADMINISTRADOR'
ORDER BY FechaHoraRegistro;

IF @IdRol IS NULL
BEGIN
    SET @IdRol = NEWID();
    INSERT INTO seguridad.Roles (IdRol, Rol, CodigoEstado, IdUsuario)
    VALUES (@IdRol, 'ADMINISTRADOR', 'V', @IdUsuario);
END

IF NOT EXISTS (
    SELECT 1 FROM seguridad.UsuarioRol
    WHERE IdUsuario = @IdUsuario AND IdRol = @IdRol
)
    INSERT INTO seguridad.UsuarioRol (IdUsuario, IdRol, CodigoEstado, IdUsuarioRegistro)
    VALUES (@IdUsuario, @IdRol, 'V', @IdUsuario);
ELSE
    UPDATE seguridad.UsuarioRol
    SET CodigoEstado = 'V'
    WHERE IdUsuario = @IdUsuario AND IdRol = @IdRol AND CodigoEstado <> 'V';

INSERT INTO seguridad.RolMenuPermiso (IdRol, IdMenu, IdPermiso, CodigoEstado, IdUsuarioRegistro)
SELECT @IdRol, m.IdMenu, p.IdPermiso, 'V', @IdUsuario
FROM seguridad.Menus m
INNER JOIN seguridad.Modulos mo ON mo.IdModulo = m.IdModulo AND mo.Codigo IN ('Planificacion', 'GestionUsuarios')
INNER JOIN seguridad.Permisos p ON p.CodigoEstado <> 'E'
    AND p.CodigoPermiso IN ('ver', 'guardar', 'editar', 'eliminar', 'reporte')
WHERE m.CodigoEstado <> 'E'
  AND NOT EXISTS (
      SELECT 1 FROM seguridad.RolMenuPermiso x
      WHERE x.IdRol = @IdRol AND x.IdMenu = m.IdMenu AND x.IdPermiso = p.IdPermiso
  );

INSERT INTO seguridad.UsuarioModuloGestionEstadoPoaUnidad (
    IdUsuario, IdModulo, IdGestion, IdEstadoPoa, IdUe, CodigoEstado, IdUsuarioRegistro
)
SELECT @IdUsuario, mo.IdModulo, g.IdGestion, e.IdEstadoPoa, u.IdUe, 'V', @IdUsuario
FROM seguridad.Modulos mo
CROSS JOIN pei.PlanesEstrategicosInstitucionales_Gestiones g
CROSS JOIN seguridad.EstadosPoa e
CROSS JOIN pei.UnidadesEjecutoras u
WHERE mo.Codigo IN ('Planificacion', 'GestionUsuarios')
  AND mo.CodigoEstado <> 'E'
  AND (g.CodigoEstado <> 'E' OR g.CodigoEstado IS NULL)
  AND e.CodigoEstado <> 'E'
  AND u.CodigoEstado <> 'E'
  AND NOT EXISTS (
      SELECT 1
      FROM seguridad.UsuarioModuloGestionEstadoPoaUnidad x
      WHERE x.IdUsuario = @IdUsuario
        AND x.IdModulo = mo.IdModulo
        AND x.IdGestion = g.IdGestion
        AND x.IdEstadoPoa = e.IdEstadoPoa
        AND x.IdUe = u.IdUe
  );

COMMIT TRAN;

SELECT
    (SELECT COUNT(*) FROM seguridad.Modulos WHERE Codigo IN ('Planificacion', 'GestionUsuarios') AND CodigoEstado <> 'E') AS Modulos,
    (SELECT COUNT(*) FROM seguridad.Menus m INNER JOIN seguridad.Modulos mo ON mo.IdModulo = m.IdModulo WHERE mo.Codigo IN ('Planificacion', 'GestionUsuarios') AND m.CodigoEstado <> 'E') AS Menus,
    (SELECT COUNT(*) FROM seguridad.RolMenuPermiso WHERE IdRol = @IdRol AND CodigoEstado = 'V') AS PermisosEnMenus,
    (SELECT COUNT(*) FROM seguridad.UsuarioModuloGestionEstadoPoaUnidad WHERE IdUsuario = @IdUsuario AND CodigoEstado = 'V') AS Entornos;
