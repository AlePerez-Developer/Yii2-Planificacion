/*
  Otorga al usuario indicado:
  - el rol ADMINISTRADOR (lo crea si no existe) y el resto de roles vigentes;
  - todos los permisos (ver, guardar, editar, eliminar, reporte y cualquier otro no eliminado)
    sobre todos los menús no eliminados, vía RolMenuPermiso del rol ADMINISTRADOR;
  - todos los módulos no eliminados, en cada gestión, estado POA y unidad ejecutora no eliminados.

  Idempotente: se puede ejecutar más de una vez.
*/

SET NOCOUNT ON;
SET XACT_ABORT ON;

DECLARE @IdUsuario uniqueidentifier = '4FE9CF1F-DC7C-4984-897F-F6F6E382E729';

IF NOT EXISTS (
    SELECT 1
    FROM seguridad.Usuarios
    WHERE IdUsuario = @IdUsuario
)
BEGIN
    RAISERROR('No existe el usuario indicado en seguridad.Usuarios.', 16, 1);
    RETURN;
END

BEGIN TRAN;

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
ELSE IF EXISTS (
    SELECT 1 FROM seguridad.Roles WHERE IdRol = @IdRol AND CodigoEstado <> 'V'
)
BEGIN
    UPDATE seguridad.Roles
    SET CodigoEstado = 'V'
    WHERE IdRol = @IdRol;
END

INSERT INTO seguridad.UsuarioRol (IdUsuario, IdRol, CodigoEstado, IdUsuarioRegistro)
SELECT @IdUsuario, r.IdRol, 'V', @IdUsuario
FROM seguridad.Roles r
WHERE r.CodigoEstado <> 'E'
  AND NOT EXISTS (
      SELECT 1
      FROM seguridad.UsuarioRol ur
      WHERE ur.IdUsuario = @IdUsuario
        AND ur.IdRol = r.IdRol
  );

UPDATE seguridad.UsuarioRol
SET CodigoEstado = 'V'
WHERE IdUsuario = @IdUsuario
  AND CodigoEstado <> 'V';

INSERT INTO seguridad.RolMenuPermiso (IdRol, IdMenu, IdPermiso, CodigoEstado, IdUsuarioRegistro)
SELECT @IdRol, m.IdMenu, p.IdPermiso, 'V', @IdUsuario
FROM seguridad.Menus m
CROSS JOIN seguridad.Permisos p
WHERE m.CodigoEstado <> 'E'
  AND p.CodigoEstado <> 'E'
  AND NOT EXISTS (
      SELECT 1
      FROM seguridad.RolMenuPermiso rmp
      WHERE rmp.IdRol = @IdRol
        AND rmp.IdMenu = m.IdMenu
        AND rmp.IdPermiso = p.IdPermiso
  );

UPDATE seguridad.RolMenuPermiso
SET CodigoEstado = 'V'
WHERE IdRol = @IdRol
  AND CodigoEstado <> 'V';

INSERT INTO seguridad.UsuarioModuloGestionEstadoPoaUnidad (
    IdUsuario,
    IdModulo,
    IdGestion,
    IdEstadoPoa,
    IdUe,
    CodigoEstado,
    IdUsuarioRegistro
)
SELECT
    @IdUsuario,
    mo.IdModulo,
    g.IdGestion,
    e.IdEstadoPoa,
    u.IdUe,
    'V',
    @IdUsuario
FROM seguridad.Modulos mo
CROSS JOIN pei.PlanesEstrategicosInstitucionales_Gestiones g
CROSS JOIN seguridad.EstadosPoa e
CROSS JOIN pei.UnidadesEjecutoras u
WHERE mo.CodigoEstado <> 'E'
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

UPDATE seguridad.UsuarioModuloGestionEstadoPoaUnidad
SET CodigoEstado = 'V'
WHERE IdUsuario = @IdUsuario
  AND CodigoEstado <> 'V';

COMMIT TRAN;

SELECT
    (SELECT COUNT(*) FROM seguridad.UsuarioRol WHERE IdUsuario = @IdUsuario AND CodigoEstado = 'V') AS Roles,
    (SELECT COUNT(*) FROM seguridad.RolMenuPermiso WHERE IdRol = @IdRol AND CodigoEstado = 'V') AS PermisosMenu,
    (SELECT COUNT(*) FROM seguridad.UsuarioModuloGestionEstadoPoaUnidad WHERE IdUsuario = @IdUsuario AND CodigoEstado = 'V') AS EntornosModulo;
