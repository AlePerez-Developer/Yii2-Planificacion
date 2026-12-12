<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use common\models\seguridad\Usuario;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Modelo para pei.Programaciones_Indicadores_Trimestrales.
 *
 * Centraliza la programación trimestral de indicadores estratégicos y presupuestarios
 * a través de Programaciones_Indicadores_Metas_Llaves.
 *
 * @property string $IdProgramacionTrimestral
 * @property string $IdProgramacionMetaLLlave
 * @property int $MetaPrimerTrimestre
 * @property int $MetaSegundoTrimestre
 * @property int $MetaTercerTrimestre
 * @property int $MetaCuartoTrimestre
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property ProgramacionIndicadorMetaLlave $programacionMetaLlave
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 */
class ProgramacionIndicadorTrimestral extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'pei.Programaciones_Indicadores_Trimestrales';
    }

    public function rules(): array
    {
        return [
            [['MetaPrimerTrimestre', 'MetaSegundoTrimestre', 'MetaTercerTrimestre', 'MetaCuartoTrimestre'], 'default', 'value' => 0],
            [['IdProgramacionTrimestral', 'IdProgramacionMetaLLlave', 'IdUsuario'], 'string', 'max' => 36],
            [['IdProgramacionMetaLLlave', 'CodigoEstado', 'IdUsuario'], 'required'],
            [[
                'MetaPrimerTrimestre',
                'MetaSegundoTrimestre',
                'MetaTercerTrimestre',
                'MetaCuartoTrimestre',
            ], 'integer', 'min' => 0],
            [['FechaHoraRegistro'], 'safe'],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdProgramacionTrimestral'], 'unique'],
            [['IdProgramacionMetaLLlave'], 'unique'],
            [['IdProgramacionMetaLLlave'], 'exist', 'skipOnError' => true, 'targetClass' => ProgramacionIndicadorMetaLlave::class, 'targetAttribute' => ['IdProgramacionMetaLLlave' => 'IdProgramacionMetaLLlave']],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'IdProgramacionTrimestral' => 'Id programación trimestral',
            'IdProgramacionMetaLLlave' => 'Programación meta llave',
            'MetaPrimerTrimestre' => 'Primer trimestre',
            'MetaSegundoTrimestre' => 'Segundo trimestre',
            'MetaTercerTrimestre' => 'Tercer trimestre',
            'MetaCuartoTrimestre' => 'Cuarto trimestre',
            'CodigoEstado' => 'Estado',
            'FechaHoraRegistro' => 'Fecha registro',
            'IdUsuario' => 'Usuario',
        ];
    }

    public static function listOneByMetaLlave(string $idProgramacionMetaLlave, bool $incluirEliminado = false): ?self
    {
        $query = self::find()->where(['IdProgramacionMetaLLlave' => $idProgramacionMetaLlave]);
        if (!$incluirEliminado) {
            $query->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO]);
        }

        return $query->one();
    }

    public static function findOrCreate(string $idProgramacionMetaLlave, string $idUsuario): self
    {
        $modelo = self::listOneByMetaLlave($idProgramacionMetaLlave, true);
        if ($modelo) {
            if ($modelo->CodigoEstado === Estado::ESTADO_ELIMINADO) {
                $modelo->MetaPrimerTrimestre = 0;
                $modelo->MetaSegundoTrimestre = 0;
                $modelo->MetaTercerTrimestre = 0;
                $modelo->MetaCuartoTrimestre = 0;
                $modelo->CodigoEstado = Estado::ESTADO_VIGENTE;
            }
            $modelo->IdUsuario = $idUsuario;
            return $modelo;
        }

        return new self([
            'IdProgramacionMetaLLlave' => $idProgramacionMetaLlave,
            'MetaPrimerTrimestre' => 0,
            'MetaSegundoTrimestre' => 0,
            'MetaTercerTrimestre' => 0,
            'MetaCuartoTrimestre' => 0,
            'CodigoEstado' => Estado::ESTADO_VIGENTE,
            'IdUsuario' => $idUsuario,
        ]);
    }

    public function totalTrimestres(): int
    {
        return (int)$this->MetaPrimerTrimestre
            + (int)$this->MetaSegundoTrimestre
            + (int)$this->MetaTercerTrimestre
            + (int)$this->MetaCuartoTrimestre;
    }

    public function eliminar(): void
    {
        $this->CodigoEstado = Estado::ESTADO_ELIMINADO;
    }

    public function getProgramacionMetaLlave(): ActiveQuery
    {
        return $this->hasOne(ProgramacionIndicadorMetaLlave::class, ['IdProgramacionMetaLLlave' => 'IdProgramacionMetaLLlave']);
    }

    public function getCodigoEstado(): ActiveQuery
    {
        return $this->hasOne(Estado::class, ['CodigoEstado' => 'CodigoEstado']);
    }

    public function getUsuario(): ActiveQuery
    {
        return $this->hasOne(Usuario::class, ['IdUsuario' => 'IdUsuario']);
    }
}
