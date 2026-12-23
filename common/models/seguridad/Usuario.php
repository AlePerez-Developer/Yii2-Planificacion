<?php

namespace common\models\seguridad;

use app\modules\Planificacion\models\Da;
use app\modules\Planificacion\models\Operacion;
use app\modules\Planificacion\models\PlanEstrategicoInstitucional;
use app\modules\Planificacion\models\PlanEstrategicoInstitucionalGestion;
use app\modules\Planificacion\models\UnidadEjecutora;
use common\models\Estado;
use common\models\Persona;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Expression;
use yii\web\IdentityInterface;

/**
 * This is the model class for table "seguridad.Usuarios".
 *
 * @property string $IdUsuario
 * @property string $IdPersona
 * @property string $CodigoUsuario
 * @property string $Nick
 * @property string $TokenPortal
 * @property string $UltimoAcceso
 * @property string $CodigoEstado
 * @property string $FechaHoraRegistro
 *
 * @property Persona $persona
 * @property Estado $codigoEstado
 * @property UsuarioRol[] $usuarioRoles
 * @property Rol[] $roles
 * @property UsuarioContextoActivo $usuarioContextoActivo
 * @property UsuarioModuloGestionEstadoPoaUnidad[] $usuarioModuloGestionEstadoPoaUnidades
 */
class Usuario extends ActiveRecord implements IdentityInterface
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'seguridad.Usuarios';
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['IdUsuario'], 'string', 'max' => 36],
            [['IdPersona', 'CodigoUsuario', 'Nick', 'TokenPortal', 'CodigoEstado'], 'required'],
            [['UltimoAcceso'], 'default', 'value' => ''],
            [['FechaHoraRegistro'], 'safe'],
            [['IdPersona', 'CodigoUsuario'], 'string', 'max' => 50],
            [['Nick', 'TokenPortal', 'UltimoAcceso'], 'string', 'max' => 500],
            [['CodigoEstado'], 'string', 'max' => 1],
            [['IdUsuario'], 'unique'],
            [['CodigoEstado'], 'exist', 'skipOnError' => true, 'targetClass' => Estado::class, 'targetAttribute' => ['CodigoEstado' => 'CodigoEstado']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'IdUsuario' => 'Id Usuario',
            'IdPersona' => 'Id Persona',
            'CodigoUsuario' => 'Código Usuario',
            'Nick' => 'Nick',
            'TokenPortal' => 'Token Portal',
            'UltimoAcceso' => 'Último Acceso',
            'CodigoEstado' => 'Código Estado',
            'FechaHoraRegistro' => 'Fecha Hora Registro',
        ];
    }

    public static function listOne(string $id): ?self
    {
        return self::find()
            ->where(['IdUsuario' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
    }

    public static function listAll(): ActiveQuery
    {
        return self::find()
            ->where(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->orderBy(['CodigoUsuario' => SORT_ASC]);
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

    /**
     * Gets a query for [[Persona]].
     *
     * @return ActiveQuery
     * @noinspection PhpUnused
     */
    public function getPersona(): ActiveQuery
    {
        return $this->hasOne(Persona::class, ['IdPersona' => 'IdPersona']);
    }

    /**
     * Gets a query for [[CodigoEstado]].
     *
     * @return ActiveQuery
     */
    public function getCodigoEstado(): ActiveQuery
    {
        return $this->hasOne(Estado::class, ['CodigoEstado' => 'CodigoEstado']);
    }

    /**
     * Gets a query for [[UsuarioRoles]].
     *
     * @return ActiveQuery
     * @noinspection PhpUnused
     */
    public function getUsuarioRoles(): ActiveQuery
    {
        return $this->hasMany(UsuarioRol::class, ['IdUsuario' => 'IdUsuario']);
    }

    /**
     * Gets a query for [[Roles]].
     *
     * @return ActiveQuery
     * @noinspection PhpUnused
     */
    public function getRoles(): ActiveQuery
    {
        return $this->hasMany(Rol::class, ['IdRol' => 'IdRol'])->via('usuarioRoles');
    }

    /**
     * Gets a query for [[UsuarioContextoActivo]].
     *
     * @return ActiveQuery
     * @noinspection PhpUnused
     */
    public function getUsuarioContextoActivo(): ActiveQuery
    {
        return $this->hasOne(UsuarioContextoActivo::class, ['IdUsuario' => 'IdUsuario']);
    }

    /**
     * Gets a query for [[UsuarioModuloGestionEstadoPoaUnidades]].
     *
     * @return ActiveQuery
     * @noinspection PhpUnused
     */
    public function getUsuarioModuloGestionEstadoPoaUnidades(): ActiveQuery
    {
        return $this->hasMany(UsuarioModuloGestionEstadoPoaUnidad::class, ['IdUsuario' => 'IdUsuario']);
    }

    public function getModulosPermitidos(): array
    {
        return Modulo::find()->alias('m')
            ->innerJoin(
                ['ent' => UsuarioModuloGestionEstadoPoaUnidad::tableName()],
                'ent.IdModulo = m.IdModulo'
            )
            ->where([
                'ent.IdUsuario' => $this->IdUsuario,
                'ent.CodigoEstado' => Estado::ESTADO_VIGENTE,
                'm.CodigoEstado' => Estado::ESTADO_VIGENTE,
                'm.Visible' => true,
            ])
            ->distinct()
            ->orderBy(['m.Orden' => SORT_ASC])
            ->all();
    }

    public function getGestionesPermitidas(?string $idModulo = null)
    {
        $query = PlanEstrategicoInstitucionalGestion::find()
            ->alias('g')
            ->innerJoin(
                ['ent' => UsuarioModuloGestionEstadoPoaUnidad::tableName()],
                'ent.IdGestion = g.IdGestion'
            )
            ->leftJoin(
                ['p' => PlanEstrategicoInstitucional::tableName()],
                'p.IdPei = g.IdPei'
            )
            ->where([
                'ent.IdUsuario' => $this->IdUsuario,
                'ent.CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->andWhere(['or',
                ['g.CodigoEstado' => Estado::ESTADO_VIGENTE],
                ['g.CodigoEstado' => null],
            ])
            ->andWhere(['or',
                ['p.CodigoEstado' => Estado::ESTADO_VIGENTE],
                ['p.IdPei' => null],
            ])
            ->distinct()
            ->orderBy(['g.Gestion' => SORT_DESC]);

        if ($idModulo !== null && $idModulo !== '') {
            $query->andWhere(['ent.IdModulo' => $idModulo]);
        }

        $idPei = Yii::$app->contexto->getPei();
        if ($idPei !== '') {
            $delPei = (clone $query)->andWhere(['g.IdPei' => $idPei])->all();
            if ($delPei !== []) {
                return $delPei;
            }
        }

        return $query->all();
    }

    public function getEstadosPoaPermitidos($idGestion, ?string $idModulo = null)
    {
        $query = EstadosPoa::find()
            ->alias('e')
            ->innerJoin(
                ['ent' => UsuarioModuloGestionEstadoPoaUnidad::tableName()],
                'ent.IdEstadoPoa = e.IdEstadoPoa'
            )
            ->where([
                'ent.IdUsuario' => $this->IdUsuario,
                'ent.IdGestion' => $idGestion,
                'ent.CodigoEstado' => Estado::ESTADO_VIGENTE,
                'e.CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->distinct()
            ->orderBy(['e.Orden' => SORT_ASC, 'e.Codigo' => SORT_ASC]);

        if ($idModulo !== null && $idModulo !== '') {
            $query->andWhere(['ent.IdModulo' => $idModulo]);
        }

        return $query->all();
    }

    public function getLlavesPermitidas($idGestion, $idEstadoPoa, ?string $idModulo = null)
    {
        $query = UnidadEjecutora::find()
            ->select([
                'l.IdUe',
                'd.Da',
                'l.Ue',
                new Expression("CONCAT(d.Da, '-', l.Ue, ' : ', l.Descripcion) AS [[Compuesto]]"),
            ])
            ->alias('l')
            ->innerJoin(
                ['ent' => UsuarioModuloGestionEstadoPoaUnidad::tableName()],
                'ent.IdUe = l.IdUe'
            )
            ->innerJoin(
                ['d' => Da::tableName()],
                'd.IdDa = l.IdDa'
            )
            ->where([
                'ent.IdUsuario' => $this->IdUsuario,
                'ent.IdGestion' => $idGestion,
                'ent.IdEstadoPoa' => $idEstadoPoa,
                'ent.CodigoEstado' => Estado::ESTADO_VIGENTE,
                'l.CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->andWhere(['!=', 'd.CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->distinct()
            ->orderBy(['d.Da' => SORT_ASC, 'l.Ue' => SORT_ASC]);

        if ($idModulo !== null && $idModulo !== '') {
            $query->andWhere(['ent.IdModulo' => $idModulo]);
        }

        return $query->asArray()->all();
    }

    public function tieneAsignadoModuloRuta(string $marca): bool
    {
        $marca = trim($marca);
        if ($marca === '') {
            return false;
        }

        return UsuarioModuloGestionEstadoPoaUnidad::find()
            ->alias('um')
            ->innerJoin(['m' => Modulo::tableName()], 'm.IdModulo = um.IdModulo')
            ->where([
                'um.IdUsuario' => $this->IdUsuario,
                'um.CodigoEstado' => Estado::ESTADO_VIGENTE,
                'm.CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->andWhere(['or',
                ['m.RoutePrefix' => $marca],
                ['m.Codigo' => $marca],
                ['like', 'm.DashboardRoute', $marca . '/'],
            ])
            ->exists();
    }

    /**
     * {@inheritdoc}
     */
    public static function findIdentity($id): ?IdentityInterface
    {
        return static::findOne($id);
    }

    /**
     * {@inheritdoc}
     */
    public static function findIdentityByAccessToken($token, $type = null): ?IdentityInterface
    {
        return static::findOne(['TokenPortal' => $token]);
    }

    /**
     * {@inheritdoc}
     */
    public function getId(): int|string
    {
        return $this->IdUsuario;
    }

    /**
     * {@inheritdoc}
     */
    public function getAuthKey(): ?string
    {
        return $this->TokenPortal;
    }

    /**
     * {@inheritdoc}
     */
    public function validateAuthKey($authKey): ?bool
    {
        return $this->TokenPortal === $authKey;
    }

    /**
     * @noinspection PhpUnused
     */
    public static function findByCu($cu): array|ActiveRecord|null
    {
        return self::find()
            ->where(['TokenPortal' => $cu])
            ->one();
    }

    public function getOperaciones(): ActiveQuery
    {
        return $this->hasMany(Operacion::class, ['IdUsuario' => 'IdUsuario']);
    }
}
