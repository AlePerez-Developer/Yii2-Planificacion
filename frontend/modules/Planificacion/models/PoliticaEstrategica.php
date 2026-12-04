<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use common\models\seguridad\Usuario;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use Yii;

/**
 * Modelo para la tabla "pei.PoliticasEstrategicas".
 *
 * @property string $IdPoliticaEstrategica
 * @property string $IdAreaEstrategica
 * @property int $Codigo
 * @property string $Descripcion
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 * @property AreaEstrategica $areaEstrategica
 * @property ObjetivoEstrategico[] $objetivosEstrategicos
 */
class PoliticaEstrategica extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'pei.PoliticasEstrategicas';
    }

    public function rules(): array
    {
        return [
            [['IdPoliticaEstrategica', 'IdAreaEstrategica', 'IdUsuario'], 'string'],
            [['IdAreaEstrategica', 'Codigo', 'Descripcion', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['Codigo'], 'integer', 'min' => 1, 'max' => 9],
            [['FechaHoraRegistro'], 'safe'],
            [['IdAreaEstrategica', 'IdPoliticaEstrategica', 'IdUsuario'], 'string', 'max' => 36],
            [['Descripcion'], 'string', 'max' => 500],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdPoliticaEstrategica'], 'unique'],
            [['Codigo'], 'validateUniqueActiva', 'skipOnError' => true],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
            [['IdAreaEstrategica'], 'exist', 'skipOnError' => true, 'targetClass' => AreaEstrategica::class, 'targetAttribute' => ['IdAreaEstrategica' => 'IdAreaEstrategica']],
        ];
    }

    /**
     * Valida que no exista otra política activa con el mismo código y área estratégica.
     *
     * @param string $attribute
     * @used-by rules()
     * @noinspection PhpUnused
     */
    public function validateUniqueActiva(string $attribute): void
    {
        if ($this->CodigoEstado !== 'V') {
            return;
        }

        $id = $this->IdPoliticaEstrategica == null ? '00000000-0000-0000-0000-000000000000' : $this->IdPoliticaEstrategica;

        $exists = self::find()
            ->where([
                'Codigo' => $this->Codigo,
                'IdAreaEstrategica' => $this->IdAreaEstrategica,
                'CodigoEstado' => 'V',
            ])
            ->andWhere(['<>', 'IdPoliticaEstrategica', $id])
            ->exists();

        if ($exists) {
            $this->addError($attribute, 'El Codigo  de Politica Estraetgica ya existe con el  Área Estratégica seleccionada.');
        }
    }

    public function attributeLabels(): array
    {
        return [
            'IdPoliticaEstrategica' => 'Id Politica Estrategica',
            'IdAreaEstrategica' => 'Id Area Estrategica',
            'Codigo' => 'Codigo',
            'Descripcion' => 'Descripcion',
            'CodigoEstado' => 'Codigo Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuario' => 'Id Usuario',
        ];
    }

    public static function listOne(string $id): ?PoliticaEstrategica
    {
        return self::find()
            ->where(['IdPoliticaEstrategica' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    public static function listAll(): ActiveQuery
    {
        return self::find()->alias('P')
            ->select([
                'P.IdPoliticaEstrategica',
                'P.IdAreaEstrategica',
                'P.Codigo',
                'P.Descripcion',
                'P.IdUsuario',
                'P.CodigoEstado',
            ])
            ->joinWith('areaEstrategica A', true, 'INNER JOIN')
            ->where(['!=', 'P.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['!=', 'A.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andWhere(['A.IdPei' => Yii::$app->contexto->getPei()])
            ->orderBy(['P.Codigo' => SORT_ASC]);
    }

    public static function listAllByArea(string $idAreaEstrategica, string $search = '%%'): ActiveQuery
    {
        return self::find()->alias('P')
            ->select([
                'P.IdPoliticaEstrategica',
                'P.IdAreaEstrategica',
                'P.Codigo',
                'P.Descripcion',
                'P.IdUsuario',
                'P.CodigoEstado',
            ])
            ->joinWith('areaEstrategica A', true, 'INNER JOIN')
            ->Where(['A.IdAreaEstrategica' => $idAreaEstrategica])
            ->andwhere(['like', 'P.Descripcion', $search, false])
            ->andWhere(['!=', 'P.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->orderBy(['P.Codigo' => SORT_ASC]);
    }

    public function cambiarEstado(?string $codigoEstado = null): void
    {
        if ($codigoEstado === Estado::ESTADO_VIGENTE || $codigoEstado === Estado::ESTADO_CADUCO) {
            $this->CodigoEstado = $codigoEstado;
            return;
        }

        $this->CodigoEstado = $this->CodigoEstado == Estado::ESTADO_VIGENTE
            ? Estado::ESTADO_CADUCO
            : Estado::ESTADO_VIGENTE;
    }

    public function eliminar(): void
    {
        $this->CodigoEstado = Estado::ESTADO_ELIMINADO;
    }

    public function getAreaEstrategica(): ActiveQuery
    {
        return $this->hasOne(AreaEstrategica::class, ['IdAreaEstrategica' => 'IdAreaEstrategica']);
    }

    public function getObjetivosEstrategicos(): ActiveQuery
    {
        return $this->hasMany(ObjetivoEstrategico::class, ['IdPoliticaEstrategica' => 'IdPoliticaEstrategica']);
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