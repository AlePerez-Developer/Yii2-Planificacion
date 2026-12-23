<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use common\models\seguridad\EstadosPoa;
use common\models\seguridad\Usuario;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Expression;

/**
 * Modelo para la tabla poa.Operaciones.
 *
 * @property string $IdOperacion
 * @property string $IdObjEspecifico
 * @property string $IdGestion
 * @property string $IdEstadoPoa
 * @property string $IdLlavePresupuestaria
 * @property string $IdIndicador
 * @property string $Codigo
 * @property string $Descripcion
 * @property int $PrimerTrimestre
 * @property int $SegundoTrimestre
 * @property int $TercerTrimestre
 * @property int $CuartoTrimestre
 * @property int $TipoOperacion
 * @property string|null $IdAnterior
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property ObjetivoEspecifico $objetivoEspecifico
 * @property PlanEstrategicoInstitucionalGestion $gestion
 * @property EstadosPoa $estadoPoa
 * @property LlavePresupuestaria $llavePresupuestaria
 * @property Indicador $indicador
 * @property Operacion|null $operacionAnterior
 * @property Operacion[] $operacionesSiguientes
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 */
class Operacion extends ActiveRecord
{
    public const TIPO_FUNCIONAMIENTO = 0;
    public const TIPO_INVERSION = 1;

    public static function tableName(): string
    {
        return 'poa.Operaciones';
    }

    public function rules(): array
    {
        return [
            [[
                'Codigo',
                'Descripcion',
                'IdObjEspecifico',
                'IdGestion',
                'IdEstadoPoa',
                'IdLlavePresupuestaria',
                'IdIndicador',
                'PrimerTrimestre',
                'SegundoTrimestre',
                'TercerTrimestre',
                'CuartoTrimestre',
                'TipoOperacion',
                'CodigoEstado',
                'IdUsuario',
            ], 'required'],
            [['IdOperacion', 'IdObjEspecifico', 'IdGestion', 'IdEstadoPoa', 'IdLlavePresupuestaria', 'IdIndicador', 'IdAnterior', 'IdUsuario'], 'string', 'max' => 36],
            [['PrimerTrimestre', 'SegundoTrimestre', 'TercerTrimestre', 'CuartoTrimestre'], 'integer', 'min' => 0, 'max' => 100],
            [['FechaHoraRegistro'], 'safe'],
            [['Codigo'], 'match', 'pattern' => '/^\d{2}$/', 'message' => 'El código debe tener exactamente dos dígitos.'],
            [['Descripcion'], 'string', 'max' => 500],
            [['Descripcion'], 'match', 'pattern' => '/\S/', 'message' => 'La descripción no puede estar vacía.'],
            [['TipoOperacion'], 'filter', 'filter' => static fn($value): int => ((int)$value === 1 || $value === true) ? 1 : 0],
            [['TipoOperacion'], 'in', 'range' => [self::TIPO_FUNCIONAMIENTO, self::TIPO_INVERSION]],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdOperacion'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdIndicador'], 'exist', 'skipOnError' => true, 'targetClass' => Indicador::class, 'targetAttribute' => ['IdIndicador' => 'IdIndicador']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
            [['IdObjEspecifico'], 'exist', 'skipOnError' => true, 'targetClass' => ObjetivoEspecifico::class, 'targetAttribute' => ['IdObjEspecifico' => 'IdObjEspecifico']],
            [['IdGestion'], 'exist', 'skipOnError' => true, 'targetClass' => PlanEstrategicoInstitucionalGestion::class, 'targetAttribute' => ['IdGestion' => 'IdGestion']],
            [['IdLlavePresupuestaria'], 'exist', 'skipOnError' => true, 'targetClass' => LlavePresupuestaria::class, 'targetAttribute' => ['IdLlavePresupuestaria' => 'IdLlavePresupuestaria']],
            [['IdEstadoPoa'], 'exist', 'skipOnError' => true, 'targetClass' => EstadosPoa::class, 'targetAttribute' => ['IdEstadoPoa' => 'IdEstadoPoa']],
            [['IdAnterior'], 'exist', 'skipOnError' => true, 'targetClass' => self::class, 'targetAttribute' => ['IdAnterior' => 'IdOperacion']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'IdOperacion' => 'Operación',
            'IdObjEspecifico' => 'Objetivo específico',
            'IdGestion' => 'Gestión',
            'IdEstadoPoa' => 'Estado POA',
            'IdLlavePresupuestaria' => 'Llave presupuestaria',
            'IdIndicador' => 'Indicador',
            'Codigo' => 'Código',
            'Descripcion' => 'Descripción',
            'PrimerTrimestre' => 'Primer trimestre',
            'SegundoTrimestre' => 'Segundo trimestre',
            'TercerTrimestre' => 'Tercer trimestre',
            'CuartoTrimestre' => 'Cuarto trimestre',
            'TipoOperacion' => 'Tipo de operación',
            'IdAnterior' => 'Operación anterior',
            'CodigoEstado' => 'Estado',
            'FechaHoraRegistro' => 'Fecha de registro',
            'IdUsuario' => 'Usuario',
        ];
    }

    public static function esOrganizacional(UnidadEjecutora $unidad): bool
    {
        return (int)$unidad->Organizacional === 1 || $unidad->Organizacional === true;
    }

    public static function listAll(UnidadEjecutora $unidad, string $idGestion, string $idEstadoPoa): ActiveQuery
    {
        $query = self::find()->alias('O')
            ->select([
                'O.IdOperacion',
                'O.Codigo',
                'O.Descripcion',
                'O.PrimerTrimestre',
                'O.SegundoTrimestre',
                'O.TercerTrimestre',
                'O.CuartoTrimestre',
                'O.TipoOperacion',
                'O.CodigoEstado',
                'O.IdObjEspecifico',
                'O.IdIndicador',
                'O.IdLlavePresupuestaria',
                'TotalTrimestral' => new Expression('(O.PrimerTrimestre + O.SegundoTrimestre + O.TercerTrimestre + O.CuartoTrimestre)'),
                'TipoOperacionTexto' => new Expression("CASE WHEN O.TipoOperacion = 1 THEN 'Inversión' ELSE 'Funcionamiento' END"),
                'Objetivo' => 'OE.Objetivo',
                'IndicadorDescripcion' => 'I.Descripcion',
                'IndicadorCodigo' => new Expression('COALESCE(CAST(IP.Codigo AS varchar(10)), CAST(IE.Codigo AS varchar(10)))'),
                'IndicadorTipo' => new Expression("CASE WHEN IE.IdIndicador IS NOT NULL THEN 'Estratégico' WHEN IP.IdIndicador IS NOT NULL THEN 'Presupuestario' ELSE '' END"),
                'Llave' => 'LP.Llave',
                'Unidad' => new Expression("CONCAT(Da.Da, '-', Un.Ue, ' ', Un.Descripcion)"),
            ])
            ->innerJoin(['OE' => ObjetivoEspecifico::tableName()], 'OE.IdObjEspecifico = O.IdObjEspecifico')
            ->innerJoin(['I' => Indicador::tableName()], 'I.IdIndicador = O.IdIndicador')
            ->leftJoin(['IP' => IndicadorPresupuestario::tableName()], 'IP.IdIndicador = O.IdIndicador')
            ->leftJoin(['IE' => IndicadorEstrategico::tableName()], 'IE.IdIndicador = O.IdIndicador')
            ->innerJoin(['LP' => LlavePresupuestaria::tableName()], 'LP.IdLlavePresupuestaria = O.IdLlavePresupuestaria')
            ->innerJoin(['Un' => UnidadEjecutora::tableName()], 'Un.IdUe = LP.IdUe')
            ->innerJoin(['Da' => Da::tableName()], 'Da.IdDa = Un.IdDa')
            ->where([
                'O.IdGestion' => $idGestion,
                'O.IdEstadoPoa' => $idEstadoPoa,
            ])
            ->andWhere(['<>', 'O.CodigoEstado', Estado::ESTADO_ELIMINADO]);

        self::aplicarAlcanceLlave($query, $unidad, 'LP', 'Un');

        return $query;
    }

    public static function aplicarAlcanceLlave(ActiveQuery $query, UnidadEjecutora $unidad, string $aliasLlave, string $aliasUnidad): void
    {
        if (self::esOrganizacional($unidad)) {
            $query->andWhere([$aliasUnidad . '.IdDa' => $unidad->IdDa]);
            return;
        }

        $query->andWhere([$aliasLlave . '.IdUe' => $unidad->IdUe]);
    }

    public function cambiarEstado(?string $codigoEstado = null): void
    {
        if ($codigoEstado === Estado::ESTADO_VIGENTE || $codigoEstado === Estado::ESTADO_CADUCO) {
            $this->CodigoEstado = $codigoEstado;
            return;
        }

        $this->CodigoEstado = $this->CodigoEstado === Estado::ESTADO_VIGENTE
            ? Estado::ESTADO_CADUCO
            : Estado::ESTADO_VIGENTE;
    }

    public function eliminar(): void
    {
        $this->CodigoEstado = Estado::ESTADO_ELIMINADO;
    }

    public function getObjetivoEspecifico(): ActiveQuery
    {
        return $this->hasOne(ObjetivoEspecifico::class, ['IdObjEspecifico' => 'IdObjEspecifico']);
    }

    public function getGestion(): ActiveQuery
    {
        return $this->hasOne(PlanEstrategicoInstitucionalGestion::class, ['IdGestion' => 'IdGestion']);
    }

    public function getEstadoPoa(): ActiveQuery
    {
        return $this->hasOne(EstadosPoa::class, ['IdEstadoPoa' => 'IdEstadoPoa']);
    }

    public function getLlavePresupuestaria(): ActiveQuery
    {
        return $this->hasOne(LlavePresupuestaria::class, ['IdLlavePresupuestaria' => 'IdLlavePresupuestaria']);
    }

    public function getIndicador(): ActiveQuery
    {
        return $this->hasOne(Indicador::class, ['IdIndicador' => 'IdIndicador']);
    }

    public function getOperacionAnterior(): ActiveQuery
    {
        return $this->hasOne(self::class, ['IdOperacion' => 'IdAnterior']);
    }

    public function getOperacionesSiguientes(): ActiveQuery
    {
        return $this->hasMany(self::class, ['IdAnterior' => 'IdOperacion']);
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
