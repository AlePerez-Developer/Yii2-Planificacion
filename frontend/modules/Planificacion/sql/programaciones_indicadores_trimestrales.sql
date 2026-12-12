-- Programación trimestral unificada (indicadores estratégicos y presupuestarios).
-- Ejecutar en POAPresupuestos.

IF OBJECT_ID('pei.Programaciones_Indicadores_Trimestrales', 'U') IS NULL
BEGIN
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
END
GO

-- Si la tabla se creó con el typo MetaTercerrimestre, renómbrela:
IF COL_LENGTH('pei.Programaciones_Indicadores_Trimestrales', 'MetaTercerrimestre') IS NOT NULL
   AND COL_LENGTH('pei.Programaciones_Indicadores_Trimestrales', 'MetaTercerTrimestre') IS NULL
BEGIN
    EXEC sp_rename 'pei.Programaciones_Indicadores_Trimestrales.MetaTercerrimestre', 'MetaTercerTrimestre', 'COLUMN';
END
GO
