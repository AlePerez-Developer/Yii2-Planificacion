<?php

namespace app\modules\Planificacion\models;

use common\models\Estado;
use common\models\seguridad\Usuario;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Modelo para la tabla "pei.AccionesEstrategicas".
 *
 * @property string $IdAccionEstrategica
 * @property int $Codigo
 * @property string $Descripcion
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 * @property string $IdUsuario
 *
 * @property Estado $codigoEstado
 * @property Usuario $usuario
 * @property IndicadorEstrategico[] $indicadoresEstrategicos
 */
class AccionEstrategica extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'pei.AccionesEstrategicas';
    }

    public function rules(): array
    {
        return [
            [['IdAccionEstrategica', 'IdUsuario'], 'string'],
            [['Codigo', 'Descripcion', 'CodigoEstado', 'IdUsuario'], 'required'],
            [['Codigo'], 'integer', 'min' => 1, 'message' => 'El código debe ser un valor numérico.'],
            [['FechaHoraRegistro'], 'safe'],
            [['IdAccionEstrategica', 'IdUsuario'], 'string', 'max' => 36],
            [['Descripcion'], 'string', 'max' => 500],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdAccionEstrategica'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
            [['IdUsuario'], 'exist', 'skipOnError' => true, 'targetClass' => Usuario::class, 'targetAttribute' => ['IdUsuario' => 'IdUsuario']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'IdAccionEstrategica' => 'Id Accion Estrategica',
            'Codigo' => 'Codigo',
            'Descripcion' => 'Descripcion',
            'CodigoEstado' => 'Codigo Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
            'IdUsuario' => 'Id Usuario',
        ];
    }

    public static function listOne(string $id): ?AccionEstrategica
    {
        return self::find()
            ->where(['IdAccionEstrategica' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    public static function listAll(string $search = '%%'): ActiveQuery
    {
        return self::find()->alias('A')
            ->select([
                'A.IdAccionEstrategica',
                'A.Codigo',
                'A.Descripcion',
                'A.CodigoEstado',
                'A.IdUsuario',
            ])
            ->where(['!=', 'A.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->andwhere(['like', 'A.Descripcion', $search, false])
            ->orderBy(['A.Codigo' => SORT_ASC]);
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

    public function getIndicadoresEstrategicos(): ActiveQuery
    {
        return $this->hasMany(IndicadorEstrategico::class, ['IdAccionEstrategica' => 'IdAccionEstrategica']);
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