begin tran  
/***************************************catalogos******************************************/

create table cat.Estados
(
    CodigoEstado char(1) primary key,
    NombreEstado Varchar(50) not null
)  

insert into cat.Estados values('V','Vigente')
insert into cat.Estados values('C','Caduco')
insert into cat.Estados values('E','Eliminado')

 

create table cat.TiposResultados --cambio de esquema
(
    IdTipoResultado   uniqueidentifier      default newsequentialid() primary key,
    Descripcion       Varchar(250) not null,
    CodigoEstado      char(1)      not null,
    FechaHoraRegistro datetime     not null default getdate(),
    IdUsuario         uniqueidentifier not null,

    foreign key (CodigoEstado) references Estados (CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  

insert into cat.TiposResultados(Descripcion,CodigoEstado,IdUsuario) values('Bien','V','055DD743-32E1-457A-932B-A558EF3EB214')
insert into cat.TiposResultados(Descripcion,CodigoEstado,IdUsuario) values('Norma','V','055DD743-32E1-457A-932B-A558EF3EB214')
insert into cat.TiposResultados(Descripcion,CodigoEstado,IdUsuario) values('Servicio','V','055DD743-32E1-457A-932B-A558EF3EB214')

 

create table cat.CategoriasIndicadores
(
    IdCategoriaIndicador uniqueidentifier      default newsequentialid() primary key,
    Descripcion          Varchar(250) not null,
    CodigoEstado         char(1)      not null,
    FechaHoraRegistro    datetime     not null default getdate(),
    IdUsuario         uniqueidentifier not null,

    foreign key (CodigoEstado) references Estados (CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  

insert into Cat.CategoriasIndicadores(Descripcion,CodigoEstado,IdUsuario) values('Proceso','V','055DD743-32E1-457A-932B-A558EF3EB214')
insert into Cat.CategoriasIndicadores(Descripcion,CodigoEstado,IdUsuario) values('Producto','V','055DD743-32E1-457A-932B-A558EF3EB214')
insert into Cat.CategoriasIndicadores(Descripcion,CodigoEstado,IdUsuario) values('Recursos Financieros','V','055DD743-32E1-457A-932B-A558EF3EB214')
insert into Cat.CategoriasIndicadores(Descripcion,CodigoEstado,IdUsuario) values('Recursos Fisicos','V','055DD743-32E1-457A-932B-A558EF3EB214')
insert into Cat.CategoriasIndicadores(Descripcion,CodigoEstado,IdUsuario) values('Recursos Humanos','V','055DD743-32E1-457A-932B-A558EF3EB214')

 

create table Cat.UnidadesIndicadores
(
    IdUnidadIndicador uniqueidentifier      default newsequentialid() primary key,
    Descripcion       Varchar(250) not null,
    CodigoEstado      char(1)      not null,
    FechaHoraRegistro datetime     not null default getdate(),
    IdUsuario         uniqueidentifier not null,

    foreign key (CodigoEstado) references Estados (CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  

insert into Cat.UnidadesIndicadores(Descripcion,CodigoEstado,IdUsuario) values('Numero','V','055DD743-32E1-457A-932B-A558EF3EB214')
insert into Cat.UnidadesIndicadores(Descripcion,CodigoEstado,IdUsuario) values('Porcentaje','V','055DD743-32E1-457A-932B-A558EF3EB214')

/*****************************************ESTRUCTURA ORGANIZACIONAL************************************************/

create table pei.DireccionesAdministrativas  --anteriormente Das
(
    IdDa              uniqueidentifier          DEFAULT NEWSEQUENTIALID() PRIMARY KEY,
    Da                char(2) NOT NULL,
    Descripcion       Varchar(500)     not null,
    UnidadCentral     bit              not null default 0,
    CodigoEstado      char(1)          not null,
    FechaHoraRegistro datetime         not null default getdate(),
    IdUsuario         uniqueidentifier not null,

    constraint chk_Direcciones_Administrativas_Da check (([Da] like '[0-9][0-9]' AND ([Da]>='01' AND [Da]<='99'))),
    constraint chk_Direcciones_Administrativas_Descripcion check (Descripcion != '') ,

    foreign key (CodigoEstado) references Estados(CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  

CREATE UNIQUE INDEX [UQ_Direccion_Administrativa_Da]
    ON pei.DireccionesAdministrativas(Da) WHERE ([CodigoEstado] = 'V');  

create table pei.UnidadesEjecutoras  --cambio schema y relaciones
(
    IdUe              uniqueidentifier          DEFAULT NEWSEQUENTIALID() PRIMARY KEY,
    IdDa              uniqueidentifier not null,
    Ue                char(3) NOT NULL,
    Descripcion       Varchar(500)     not null,
    Organizacional    bit              not null default 0,
    CodigoEstado      char(1)          not null,
    FechaHoraRegistro datetime         not null default getdate(),
    IdUsuario         uniqueidentifier not null,

    constraint chk_Unidades_Ejecutoras_Ue check ([Ue] like '[0-9][0-9][0-9]'),
    constraint chk_Unidades_Ejecutoras_Descripcion check (Descripcion != '') ,

    foreign key (IdDa) references pei.DireccionesAdministrativas(IdDa),
    foreign key (CodigoEstado) references Estados(CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  

CREATE UNIQUE INDEX [UQ_Unidades_Ejecutoras_Ue]
    ON pei.UnidadesEjecutoras(Ue, IdDa) WHERE ([CodigoEstado] = 'V');  


create table pei.Programas --cambio schema
(
    IdPrograma        uniqueidentifier      default newsequentialid() primary key,
    Codigo            Char(3)      not null,
    Descripcion       varchar(500) NOT NULL,
    CodigoEstado      char(1)      not null,
    FechaHoraRegistro datetime     not null default getdate(),
    IdUsuario         uniqueidentifier not null,

    constraint chk_Programas_Codigo check (Codigo like '[0-9][0-9][0-9]'),
    constraint chk_Programas_Descripcion check (Descripcion <> ''),

    foreign key (CodigoEstado) references Estados (CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  

CREATE UNIQUE INDEX [UQ_Programa_Codigo]
    ON pei.Programas(Codigo) WHERE ([CodigoEstado] = 'V');  

create table pei.Proyectos  --cambio schema
(
    IdProyecto        uniqueidentifier          default newsequentialid() primary key,
    Tipo              bit              not null default 0,
    Codigo            varchar(20)      not null,
    Descripcion       varchar(500)     NOT NULL,
    CodigoEstado      char(1)          not null,
    FechaHoraRegistro datetime         not null default getdate(),
    IdUsuario         uniqueidentifier not null,

    constraint chk_Proyectos_Codigo check (Codigo NOT LIKE '%[^0-9]%' AND LEN(Codigo) > 3),
    constraint chk_Proyectos_Descripcion check (Descripcion <> ''),

    foreign key (CodigoEstado) references Estados(CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  

CREATE UNIQUE INDEX [UQ_Proyecto_Codigo]
    ON pei.Proyectos(Codigo) WHERE ([CodigoEstado] = 'V');  

create table pei.Actividades  --cambio schema
(
    IdActividad       uniqueidentifier          default newsequentialid() primary key,
    IdPrograma        uniqueidentifier not null,
    Codigo            char(3)          not null,
    Descripcion       varchar(500)     NOT NULL,
    CodigoEstado      char(1)          not null,
    FechaHoraRegistro datetime         not null default getdate(),
    IdUsuario         uniqueidentifier not null,

    constraint chk_Actividades_Codigo check (Codigo like '[0-9][0-9][0-9]'),
    constraint chk_Actividades_Descripcion check (Descripcion <> ''),

    foreign key (IdPrograma) references pei.Programas (IdPrograma),
    foreign key (CodigoEstado) references Estados (CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  

CREATE UNIQUE INDEX [UQ_Actividad_Codigo]
    ON pei.Actividades(IdPrograma,Codigo) WHERE ([CodigoEstado] = 'V');  

create table pei.LlavesPresupuestarias  --cambio schema y relaciones
(
    IdLlavePresupuestaria     uniqueidentifier          default newsequentialid() primary key,
    IdUe                      uniqueidentifier not null,
    IdProyecto                uniqueidentifier not null,
    IdActividad               uniqueidentifier not null,
    Llave                     varchar(200)     not null,
    Descripcion               varchar(500)     NOT NULL default '',
    FechaInicio               datetime         not null default getdate(),
    FechaFin                  datetime                  default null,
    CodigoEstado              char(1)          not null,
    FechaHoraRegistro         datetime         not null default getdate(),
    IdUsuario                 uniqueidentifier not null,

    foreign key (IdUe) references pei.UnidadesEjecutoras(IdUe),
    foreign key (IdProyecto) references pei.Proyectos(IdProyecto),
    foreign key (IdActividad) references pei.Actividades(IdActividad),
    foreign key (CodigoEstado) references Estados(CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  


/********************************PLANIFICACION*********************************************/
create table pei.PlanesEstrategicosInstitucionales   --anteriormente Peis
(
    IdPei             uniqueidentifier      DEFAULT NEWSEQUENTIALID() PRIMARY KEY,
    Descripcion       Varchar(500) not null,
    FechaAprobacion   Date         not null,
    GestionInicio     int          not null,
    GestionFin        int          not null,
    CodigoEstado      char(1)      not null,
    FechaHoraRegistro datetime     not null default getdate(),
    IdUsuario         uniqueidentifier not null,

    constraint chk_PEI_GInicio check (GestionInicio > 2000),
    constraint chk_PEI_GFin check (GestionFin > 2001),
    constraint chk_PEI_Gestion check (GestionInicio < GestionFin),
    constraint chk_PEI_Descripcion check (Descripcion != '') ,

	foreign key (CodigoEstado) references cat.Estados(CodigoEstado),
	foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  


create table pei.PlanesEstrategicosInstitucionales_Gestiones  --anteriormente PeiGestion
(
    IdGestion     uniqueidentifier          DEFAULT NEWSEQUENTIALID() PRIMARY KEY,
    IdPei         uniqueidentifier not null,
    Gestion       int   not null,
    CodigoEstado          char(1)          not null,
    FechaHoraRegistro     datetime         not null default getdate(),
    IdUsuario             uniqueidentifier not null,

    foreign key (IdPei) references pei.PlanesEstrategicosInstitucionales(IdPei),
    foreign key (CodigoEstado) references Estados(CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  

create table pei.AreasEstrategicas  --cambio de schema
(
    IdAreaEstrategica uniqueidentifier          DEFAULT NEWSEQUENTIALID() PRIMARY KEY,
    IdPei             UNIQUEIDENTIFIER NOT NULL,
    Codigo            int              not null,
    Descripcion       Varchar(500)     not null,
    CodigoEstado      char(1)          not null,
    FechaHoraRegistro datetime         not null default getdate(),
    IdUsuario         uniqueidentifier not null,

    constraint chk_Codigo_Area_Estrategica check (Codigo > 0),
    constraint chk_Descripcion_Area_Estrategica check (Descripcion != '') ,

    foreign key (IdPei) references pei.PlanesEstrategicosInstitucionales(IdPei),
    foreign key (CodigoEstado) references Estados(CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  

CREATE UNIQUE INDEX [UQ_Area_Estrategica_Pei]
    ON pei.AreasEstrategicas(Codigo,IdPei) WHERE ([CodigoEstado] = 'V');  

create table pei.PoliticasEstrategicas  --cambio de schema
(
    IdPoliticaEstrategica uniqueidentifier          DEFAULT NEWSEQUENTIALID() PRIMARY KEY,
    IdAreaEstrategica     uniqueidentifier NOT NULL,
    Codigo                int              not null,
    Descripcion           Varchar(500)     not null,
    CodigoEstado          char(1)          not null,
    FechaHoraRegistro     datetime         not null default getdate(),
    IdUsuario             uniqueidentifier not null,

    constraint chk_Codigo_Politica_Estrategica check (Codigo > 0) ,
    constraint chk_Descripcion_Politica_Estrategica check (Descripcion != ''),

    foreign key (IdAreaEstrategica) references pei.AreasEstrategicas(IdAreaEstrategica),
    foreign key (CodigoEstado) references Estados(CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  

CREATE UNIQUE INDEX [UQ_Politica_Estrategica_Area_Estrategica]
    ON pei.PoliticasEstrategicas(Codigo,IdAreaEstrategica) WHERE ([CodigoEstado] = 'V');  

create table pei.ObjetivosEstrategicos --cambio de schema y relaciones
(
    IdObjEstrategico      uniqueidentifier          DEFAULT NEWSEQUENTIALID() PRIMARY KEY,
    IdPei                 uniqueidentifier not null,
    IdPoliticaEstrategica uniqueidentifier not null,
    Codigo                int              not null,
    Objetivo              varchar(500)     not null,
    Producto              varchar(500)     not null,
    Indicador_Descripcion varchar(500)     not null,
    Indicador_Formula     varchar(500)     not null,

    CodigoEstado          char(1)          not null,
    FechaHoraRegistro     datetime         not null default getdate(),
    IdUsuario             uniqueidentifier not null,

    constraint chk_Codigo_Objetivo_Estrategico check (Codigo > 0),
    constraint chk_Objetivo_Objetivo_Estrategico check (Objetivo != '') ,
    constraint chk_Resultado_Objetivo_Estrategico check (Producto != ''),
    constraint chk_Indicador_Descripcion_Objetivo_Estrategico check (Indicador_Descripcion != ''),
    constraint chk_Indicador_Formula_Objetivo_Estrategico check (Indicador_Formula != ''),

    foreign key (IdPoliticaEstrategica) references pei.PoliticasEstrategicas(IdPoliticaEstrategica),
    foreign key (IdPei) references pei.PlanesEstrategicosInstitucionales(IdPei),
    foreign key (CodigoEstado) references Estados(CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  

CREATE UNIQUE INDEX [UQ_Objetivo_Area_Politica]
    ON pei.ObjetivosEstrategicos(IdPei, IdPoliticaEstrategica, Codigo) WHERE ([CodigoEstado] = 'V');  

create table pei.ObjetivosInstitucionales --cambio de schema y relaciones
(
    IdObjInstitucional    uniqueidentifier          DEFAULT NEWSEQUENTIALID() PRIMARY KEY,
    IdObjEstrategico      uniqueidentifier not null,
    IdGestion             uniqueidentifier not null,
    Codigo                char(2)          not null,
    Objetivo              varchar(500)     not null,

    CodigoEstado          char(1)          not null,
    FechaHoraRegistro     datetime         not null default getdate(),
    IdUsuario             uniqueidentifier not null,

    constraint chk_Codigo_Objetivo_Institucional check (Codigo like '[0-9][0-9]'),
    constraint chk_Objetivo_Objetivo_Institucional check (Objetivo != '') ,

    foreign key (IdObjEstrategico) references pei.ObjetivosEstrategicos(IdObjEstrategico),
    foreign key (IdGestion) references pei.PlanesEstrategicosInstitucionales_Gestiones(IdGestion),
    foreign key (CodigoEstado) references Estados(CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  

CREATE UNIQUE INDEX [UQ_Objetivo_Area_Politica]
    ON pei.ObjetivosInstitucionales(IdObjEstrategico, IdGestion, Codigo) WHERE ([CodigoEstado] = 'V');  

create table pei.ObjetivosEspecificos --cambio de schema y relaciones
(
    IdObjEspecifico       uniqueidentifier          DEFAULT NEWSEQUENTIALID() PRIMARY KEY,
    IdObjInstitucional    uniqueidentifier not null,
    IdDa                  uniqueidentifier not null,
    IdGestion             uniqueidentifier not null,
    Codigo                char(2)          not null,
    Objetivo              varchar(500)     not null,

    CodigoEstado          char(1)          not null,
    FechaHoraRegistro     datetime         not null default getdate(),
    IdUsuario             uniqueidentifier not null,

    constraint chk_Codigo_Objetivo_Especifico check (Codigo like '[0-9][0-9]'),
    constraint chk_Objetivo_Objetivo_Especifico check (Objetivo != '') ,

    foreign key (IdObjInstitucional) references pei.ObjetivosInstitucionales(IdObjInstitucional),
    foreign key (IdDa) references pei.DireccionesAdministrativas(IdDa),
    foreign key (IdGestion) references pei.PlanesEstrategicosInstitucionales_Gestiones(IdGestion),
    foreign key (CodigoEstado) references Estados(CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  

CREATE UNIQUE INDEX [UQ_Objetivo_Da_Gestion]
    ON pei.ObjetivosEspecificos(IdObjInstitucional, IdDa, IdGestion, Codigo) WHERE ([CodigoEstado] = 'V');  

create table pei.AccionesEstrategicas  --cambio de schema
(
    IdAccionEstrategica uniqueidentifier          DEFAULT NEWSEQUENTIALID() PRIMARY KEY,
    Codigo                int              not null,
    Descripcion           Varchar(500)     not null,
    CodigoEstado          char(1)          not null,
    FechaHoraRegistro     datetime         not null default getdate(),
    IdUsuario             uniqueidentifier not null,

    constraint chk_Codigo_Accion_Estrategica check (Codigo > 0) ,
    constraint chk_Descripcion_Accion_Estrategica check (Descripcion != ''),

    foreign key (CodigoEstado) references Estados(CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  


CREATE TABLE pei.Indicadores --cambio schema
(
    IdIndicador          uniqueidentifier          DEFAULT NEWSEQUENTIALID() PRIMARY KEY,

    Meta                 int              NOT NULL,
    Descripcion          varchar(500)     NOT NULL,
    LineaBase            int              NOT NULL,

    IdTipoResultado      uniqueidentifier NOT NULL,
    IdCategoriaIndicador uniqueidentifier NOT NULL,
    IdUnidadIndicador    uniqueidentifier NOT NULL,

    CodigoEstado         char(1)          NOT NULL,
    FechaHoraRegistro    datetime         NOT NULL DEFAULT GETDATE(),
    IdUsuario            uniqueidentifier not null,

    CONSTRAINT chk_Meta_Indicador CHECK (Meta >= 0),
    CONSTRAINT chk_LineaBase_Indicador CHECK (LineaBase >= 0),
    CONSTRAINT chk_Descripcion_Indicador CHECK (Descripcion <> ''),

    FOREIGN KEY (IdTipoResultado) REFERENCES Cat.TiposResultados (IdTipoResultado),
    FOREIGN KEY (IdCategoriaIndicador) REFERENCES Cat.CategoriasIndicadores (IdCategoriaIndicador),
    FOREIGN KEY (IdUnidadIndicador) REFERENCES Cat.UnidadesIndicadores (IdUnidadIndicador),
    FOREIGN KEY (CodigoEstado) REFERENCES Estados (CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
);  

CREATE TABLE pei.IndicadoresEstrategicos
(
    IdIndicador         uniqueidentifier NOT NULL,
    IdObjEstrategico    uniqueidentifier NOT NULL,
    IdAccionEstrategica uniqueidentifier NOT NULL,

    Codigo              int              NOT NULL,

    CodigoEstado        char(1)          NOT NULL,

    PRIMARY KEY (IdIndicador),

    CONSTRAINT chk_Codigo_IndicadorEstrategico CHECK (Codigo >= 0),

    FOREIGN KEY (IdIndicador) REFERENCES pei.Indicadores(IdIndicador) ON DELETE CASCADE,
    FOREIGN KEY (IdObjEstrategico) REFERENCES pei.ObjetivosEstrategicos(IdObjEstrategico),
    foreign key (IdAccionEstrategica) references pei.AccionesEstrategicas(IdAccionEstrategica),
    FOREIGN KEY (CodigoEstado) REFERENCES Estados (CodigoEstado),
);  

CREATE UNIQUE INDEX UQ_IndicadorEstrategico_Codigo_Vigente
    ON pei.IndicadoresEstrategicos (IdObjEstrategico, Codigo) WHERE CodigoEstado = 'V';  

CREATE TABLE pei.IndicadoresPresupuestarios --anterior IndicadoresPOA
(
    IdIndicador         uniqueidentifier NOT NULL,
    IdObjInstitucional  uniqueidentifier NOT NULL,
    IdGestion           uniqueidentifier NOT NULL,

    Codigo              int              NOT NULL,

    CodigoEstado        char(1)          NOT NULL,

    PRIMARY KEY (IdIndicador),

    CONSTRAINT chk_Codigo_IndicadorPresupuestario CHECK (Codigo >= 0),

    FOREIGN KEY (IdIndicador) REFERENCES pei.Indicadores(IdIndicador) ON DELETE CASCADE,
    FOREIGN KEY (IdObjInstitucional) REFERENCES pei.ObjetivosInstitucionales(IdObjInstitucional),
    foreign key (IdGestion) references pei.PlanesEstrategicosInstitucionales_Gestiones(IdGestion),
    FOREIGN KEY (CodigoEstado) REFERENCES Estados (CodigoEstado),
);
 

CREATE UNIQUE INDEX UQ_IndicadorPresupuestario_Codigo_Vigente
    ON pei.IndicadoresPresupuestarios (IdObjInstitucional, IdGestion, Codigo) WHERE CodigoEstado = 'V';  

CREATE TABLE pei.Asignaciones_Indicadores_Direcciones_Administrativas --reemplazo ProgramacionIndicadorDa centraliza la asignacion Da para los 2 tipos de indicadores
(
    IdAsignacion         uniqueidentifier          DEFAULT NEWSEQUENTIALID() PRIMARY KEY,
    IdIndicador          uniqueidentifier NOT NULL,
    IdGestion            uniqueidentifier NOT NULL,
    IdDa                 uniqueidentifier NOT NULL,

    CodigoEstado         char(1)          NOT NULL,
    FechaHoraRegistro    datetime         NOT NULL DEFAULT GETDATE(),
    IdUsuario            uniqueidentifier not null,

    FOREIGN KEY (IdIndicador) REFERENCES pei.Indicadores(IdIndicador),
    FOREIGN KEY (IdGestion) REFERENCES pei.PlanesEstrategicosInstitucionales_Gestiones(IdGestion),
    FOREIGN KEY (IdDa) REFERENCES pei.DireccionesAdministrativas(IdDa),
    FOREIGN KEY (CodigoEstado) REFERENCES Estados (CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
);  

create table pei.Asignaciones_Indicadores_Programas_Proyectos_Actividades --reemplazo AsignacionIndicadorProgramaProyectoActividad
(
    IdAsignacion         uniqueidentifier          DEFAULT NEWSEQUENTIALID() PRIMARY KEY,
    IdIndicador          uniqueidentifier NOT NULL,
    IdGestion            uniqueidentifier NOT NULL,
    IdPrograma           uniqueidentifier NOT NULL,
    IdProyecto           uniqueidentifier NOT NULL,
    IdActividad          uniqueidentifier NOT NULL,

    CodigoEstado         char(1)          NOT NULL,
    FechaHoraRegistro    datetime         NOT NULL DEFAULT GETDATE(),
    IdUsuario            uniqueidentifier not null,

    FOREIGN KEY (IdIndicador) REFERENCES pei.Indicadores(IdIndicador),
    FOREIGN KEY (IdGestion) REFERENCES pei.PlanesEstrategicosInstitucionales_Gestiones(IdGestion),
    FOREIGN KEY (IdPrograma) REFERENCES pei.Programas(IdPrograma),
    FOREIGN KEY (IdProyecto) REFERENCES pei.Proyectos(IdProyecto),
    FOREIGN KEY (IdActividad) REFERENCES pei.Actividades(IdActividad),
    FOREIGN KEY (CodigoEstado) REFERENCES Estados (CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  

create table pei.Programaciones_Indicadores_Metas_Gestiones --reemplaza ProgramacionIndicadorMetaAnualGlobal
(
    IdProgramacionMetagestion    uniqueidentifier          DEFAULT NEWSEQUENTIALID() PRIMARY KEY,
    IdIndicador                  uniqueidentifier NOT NULL,
    IdGestion                    uniqueidentifier NOT NULL,
    Meta                         int not null

    CONSTRAINT chk_Meta_Gestion CHECK (Meta >= 0),  

    FOREIGN KEY (IdIndicador) REFERENCES pei.Indicadores(IdIndicador),
    FOREIGN KEY (IdGestion) REFERENCES pei.PlanesEstrategicosInstitucionales_Gestiones(IdGestion),
);  

create table pei.Programaciones_Indicadores_Metas_Llaves
(
   IdProgramacionMetaLLlave     uniqueidentifier          DEFAULT NEWSEQUENTIALID() PRIMARY KEY,
   IdProgramacionMetagestion    uniqueidentifier NOT NULL,
   IdLlavePresupuestaria        uniqueidentifier NOT NULL,
   Meta                         int,

   CodigoEstado         char(1)          NOT NULL,
   FechaHoraRegistro    datetime         NOT NULL DEFAULT GETDATE(),
   IdUsuario            uniqueidentifier not null,

   CONSTRAINT chk_Meta_Llave CHECK (Meta >= 0), 

   FOREIGN KEY (CodigoEstado) REFERENCES Estados (CodigoEstado),
   foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
)  

create table pei.Programaciones_Indicadores_Trimestrales --reemplaza a ProgramacionesIndicadoresPoaTrimestres y centraliza de ambos tipos de indicadores
(
    IdProgramacionTrimestral   uniqueidentifier          DEFAULT NEWSEQUENTIALID() PRIMARY KEY,
    IdProgramacionMetaLLlave   uniqueidentifier NOT NULL,
    MetaPrimerTrimestre        int not null,
    MetaSegundoTrimestre       int not null,
    MetaTercerTrimestre        int not null,
    MetaCuartoTrimestre        int not null,                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               

    CodigoEstado         char(1)          NOT NULL,
    FechaHoraRegistro    datetime         NOT NULL DEFAULT GETDATE(),
    IdUsuario            uniqueidentifier not null,

    FOREIGN KEY (IdProgramacionMetaLLlave) REFERENCES pei.Programaciones_Indicadores_Metas_Llaves(IdProgramacionMetaLLlave),
    FOREIGN KEY (CodigoEstado) REFERENCES estados(CodigoEstado),
    FOREIGN KEY (IdUsuario) REFERENCES  seguridad.Usuarios(IdUsuario),
)


CREATE TABLE pei.Programaciones_Indicadores_Trimestrales
(
    IdProgramacionTrimestral uniqueidentifier NOT NULL
        CONSTRAINT PK_Programaciones_Indicadores_Trimestrales PRIMARY KEY
        DEFAULT NEWSEQUENTIALID(),
    IdProgramacionMetaLLlave uniqueidentifier NOT NULL,
    MetaPrimerTrimestre      int NOT NULL CONSTRAINT DF_PIT_T1 DEFAULT 0,
    MetaSegundoTrimestre     int NOT NULL CONSTRAINT DF_PIT_T2 DEFAULT 0,
    MetaTercerTrimestre      int NOT NULL CONSTRAINT DF_PIT_T3 DEFAULT 0,
    MetaCuartoTrimestre      int NOT NULL CONSTRAINT DF_PIT_T4 DEFAULT 0,
    CodigoEstado             char(1) NOT NULL,
    FechaHoraRegistro        datetime NOT NULL CONSTRAINT DF_PIT_Fecha DEFAULT GETDATE(),
    IdUsuario                uniqueidentifier NOT NULL,
    CONSTRAINT UQ_PIT_MetaLlave UNIQUE (IdProgramacionMetaLLlave),
    CONSTRAINT CK_PIT_T1 CHECK (MetaPrimerTrimestre >= 0),
    CONSTRAINT CK_PIT_T2 CHECK (MetaSegundoTrimestre >= 0),
    CONSTRAINT CK_PIT_T3 CHECK (MetaTercerTrimestre >= 0),
    CONSTRAINT CK_PIT_T4 CHECK (MetaCuartoTrimestre >= 0),
    CONSTRAINT FK_PIT_MetaLlave FOREIGN KEY (IdProgramacionMetaLLlave)
        REFERENCES pei.Programaciones_Indicadores_Metas_Llaves (IdProgramacionMetaLLlave),
    CONSTRAINT FK_PIT_Estado FOREIGN KEY (CodigoEstado)
        REFERENCES cat.Estados (CodigoEstado),
    CONSTRAINT FK_PIT_Usuario FOREIGN KEY (IdUsuario)
        REFERENCES seguridad.Usuarios (IdUsuario)
);

create table poa.Operaciones
(
    IdOperacion           uniqueidentifier          DEFAULT NEWSEQUENTIALID() PRIMARY KEY,
    IdObjEspecifico       uniqueidentifier NOT NULL,
    IdGestion             uniqueidentifier NOT NULL,
    IdEstadoPoa           uniqueidentifier NOT NULL,
    IdLlavePresupuestaria uniqueidentifier NOT NULL,
    IdIndicador           uniqueidentifier NOT NULL,

    Codigo char(2) not null,
    Descripcion Varchar(500) not null,
    PrimerTrimestre int not null,
    SegundoTrimestre int not null,
    TercerTrimestre int not null,
    CuartoTrimestre int not null,
    TipoOperacion bit not null default 0,
    IdAnterior            uniqueidentifier default null,

    CodigoEstado          char(1)          not null,
    FechaHoraRegistro     datetime         not null default getdate(),
    IdUsuario             uniqueidentifier not null,

    constraint chk_Codigo_Operacion check (Codigo like '[0-9][0-9]'),
    constraint chk_Descripcion_Operacion check (Descripcion != '') ,
    constraint chk_PrimerTrimestre_Operacion check (PrimerTrimestre >= 0) ,
    constraint chk_SegundoTrimestre_Operacion check (SegundoTrimestre >= 0) ,
    constraint chk_TercerTrimestre_Operacion check (TercerTrimestre >= 0) ,
    constraint chk_CuartoTrimestre_Operacion check (CuartoTrimestre >= 0) ,

    foreign key (IdObjEspecifico) references pei.ObjetivosEspecificos(IdObjEspecifico),
    FOREIGN KEY (IdGestion) REFERENCES pei.PlanesEstrategicosInstitucionales_Gestiones(IdGestion),
    foreign key (IdEstadoPoa) references seguridad.EstadosPoa(IdEstadoPoa),
    foreign key (IdLlavePresupuestaria) references pei.LlavesPresupuestarias(IdLlavePresupuestaria),
    FOREIGN KEY (IdIndicador) REFERENCES pei.Indicadores(IdIndicador),
    FOREIGN KEY (IdAnterior) REFERENCES poa.Operaciones(IdOperacion),

    foreign key (CodigoEstado) references Estados(CodigoEstado),
    foreign key (IdUsuario) references seguridad.Usuarios(IdUsuario)
);

commit tran