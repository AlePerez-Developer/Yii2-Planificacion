create table seguridad.Usuarios
(
  IdUsuario uniqueidentifier not null primary key default newid(),
  IdPersona varchar(50) not null,
  CodigoUsuario varchar(50) not null,
  Nick varchar(500) not null,
  TokenPortal varchar(500) not null,
  UltimoAcceso varchar(500) not null,
  CodigoEstado      char(1)      not null,
  FechaHoraRegistro datetime     not null default getdate(),

  foreign key (CodigoEstado) references cat.Estados(CodigoEstado)
)

create table seguridad.EstadosPoa
(
  IdEstadoPoa uniqueidentifier not null primary key default newid(),
  Codigo varchar(10) not null,
  Descripcion varchar(500) not null,
  EtapaPredeterminada bit not null,
  Orden int not null,

  CodigoEstado      char(1)      not null,
  FechaHoraRegistro datetime     not null default getdate(),
  IdUsuario         uniqueidentifier not null,

  foreign key (CodigoEstado) references cat.Estados(CodigoEstado),
  foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)

create table seguridad.Modulos
(
  IdModulo uniqueidentifier not null primary key default newid(),
  Codigo varchar(50) not null,
  Nombre varchar(500) not null,
  RoutePrefix varchar(500) null,
  DashboardRoute varchar(500) null,
  Color varchar(50) not null,
  Icono varchar(50) not null,
  Orden int not null,
  Visible bit not null,
  CodigoEstado      char(1)      not null,
  FechaHoraRegistro datetime     not null default getdate(),
  IdUsuario         uniqueidentifier not null,
  foreign key (CodigoEstado) references cat.Estados(CodigoEstado),
  foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)

create table seguridad.Menus
(
  IdMenu uniqueidentifier not null primary key default newid(),
  IdModulo uniqueidentifier not null,
  Nombre varchar(500) not null,
  Ruta varchar(500) null,
  Icono varchar(50) not null,
  CodigoEstado      char(1)      not null,
  FechaHoraRegistro datetime     not null default getdate(),
  IdUsuario         uniqueidentifier not null,
  foreign key (CodigoEstado) references cat.Estados(CodigoEstado),
  foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario),
  foreign key (IdModulo) references seguridad.Modulos(IdModulo)
)

create table seguridad.Roles
(
  IdRol uniqueidentifier not null primary key default newid(),
  Rol varchar(500) not null,
  CodigoEstado      char(1)      not null,
  FechaHoraRegistro datetime     not null default getdate(),
  IdUsuario         uniqueidentifier not null,
  
  foreign key (CodigoEstado) references cat.Estados(CodigoEstado),
  foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)

create table seguridad.UsuarioRol
(
  IdUsuario uniqueidentifier not null,
  IdRol uniqueidentifier not null,
  CodigoEstado      char(1)      not null,
  FechaHoraRegistro datetime     not null default getdate(),
  IdUsuarioRegistro uniqueidentifier not null,
  primary key (IdUsuario,IdRol),
  foreign key (CodigoEstado) references cat.Estados(CodigoEstado),
  foreign key (IdUsuarioRegistro) references seguridad.Usuarios(IdUsuario),
  foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario),
  foreign key (IdRol) references seguridad.Roles(IdRol)
)

create table seguridad.UsuarioModuloGestionEstadoPoaUnidad
(
  IdRelacion uniqueidentifier not null primary key default newid(),
  IdUsuario uniqueidentifier not null,
  IdModulo uniqueidentifier not null,
  IdGestion uniqueidentifier not null,
  IdEstadoPoa uniqueidentifier not null,
  IdUe uniqueidentifier not null,

  CodigoEstado      char(1)      not null,
  FechaHoraRegistro datetime     not null default getdate(),
  IdUsuarioRegistro uniqueidentifier not null,

  foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario),
  foreign key (IdModulo) references seguridad.Modulos(IdModulo),
  foreign key (IdGestion) references pei.PlanesEstrategicosInstitucionales_Gestiones(IdGestion),
  foreign key (IdEstadoPoa) references seguridad.EstadosPoa(IdEstadoPoa),
  foreign key (IdUe) references pei.UnidadesEjecutoras(IdUe),

  foreign key (CodigoEstado) references cat.Estados(CodigoEstado),
  foreign key (IdUsuarioRegistro) references seguridad.Usuarios(IdUsuario)  
)

create table seguridad.Permisos
(
  IdPermiso  uniqueidentifier not null primary key default newid(),
  Descripcion varchar(500) not null,
  CodigoPermiso varchar(50) not null,

  CodigoEstado      char(1)      not null,
  FechaHoraRegistro datetime     not null default getdate(),
  IdUsuario         uniqueidentifier not null,
  foreign key (CodigoEstado) references cat.Estados(CodigoEstado),
  foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)

create table seguridad.RolMenuPermiso
(
  IdRol uniqueidentifier not null,
  IdMenu uniqueidentifier not null,
  IdPermiso uniqueidentifier not null,
  CodigoEstado      char(1)      not null,
  FechaHoraRegistro datetime     not null default getdate(),
  IdUsuarioRegistro uniqueidentifier not null,
  primary key (IdRol,IdMenu,IdPermiso),
  foreign key (CodigoEstado) references cat.Estados(CodigoEstado),
  foreign key (IdUsuarioRegistro) references seguridad.Usuarios(IdUsuario),
  foreign key (IdRol) references seguridad.Roles(IdRol),
  foreign key (IdMenu) references seguridad.Menus(IdMenu),
  foreign key (IdPermiso) references seguridad.Permisos(IdPermiso)
)

create table seguridad.UsuarioContextoActivo
(
  IdUsuario uniqueidentifier not null primary key,
  IdModulo uniqueidentifier not null,
  IdGestion uniqueidentifier not null,
  IdEstadoPoa uniqueidentifier not null,
  IdUe uniqueidentifier not null,
  FechaHoraActualizacion datetime     not null default getdate(),

  CodigoEstado      char(1)      not null,
  FechaHoraRegistro datetime     not null default getdate(),
  Usuario uniqueidentifier not null,

  foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario),
  foreign key (IdModulo) references seguridad.Modulos(IdModulo),
  foreign key (IdGestion) references pei.PlanesEstrategicosInstitucionales_Gestiones(IdGestion),
  foreign key (IdEstadoPoa) references seguridad.EstadosPoa(IdEstadoPoa),
  foreign key (IdUe) references pei.UnidadesEjecutoras(IdUe),
  foreign key (CodigoEstado) references cat.Estados(CodigoEstado),
  foreign key (Usuario) references seguridad.Usuarios(IdUsuario)  
)

create unique index UX_Permisos_CodigoPermiso
  on seguridad.Permisos (CodigoPermiso)
  where CodigoEstado <> 'E';

create unique index UX_Menus_Modulo_Ruta
  on seguridad.Menus (IdModulo, Ruta)
  where Ruta is not null and CodigoEstado <> 'E';





