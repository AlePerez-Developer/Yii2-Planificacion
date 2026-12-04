<?php

namespace common\components;

use app\modules\Planificacion\models\PlanEstrategicoInstitucional;
use common\models\Estado;
use Yii;
use yii\base\Component;
use yii\web\ForbiddenHttpException;

/**
 * Contexto de aplicación (sesión): PEI vigente disponible en toda la app.
 *
 * Compatibilidad:
 * - getPei() sigue devolviendo el IdPei (string) usado por CRUDs existentes.
 * - getPeiModelo() / pei() exponen el ActiveRecord completo.
 */
class ContextoAplicacion extends Component
{
    public const CLAVE_PEI = 'peiActivo';

    private ?PlanEstrategicoInstitucional $peiCache = null;
    private bool $peiCacheResolved = false;

    public function init(): void
    {
        parent::init();

        if (!Yii::$app->session->has(self::CLAVE_PEI)) {
            Yii::$app->session->set(self::CLAVE_PEI, '');
        }
    }

    /**
     * Establece el PEI activo por Id o por modelo.
     */
    public function setPei(string|PlanEstrategicoInstitucional $pei): void
    {
        if ($pei instanceof PlanEstrategicoInstitucional) {
            $this->peiCache = $pei;
            $this->peiCacheResolved = true;
            Yii::$app->session->set(self::CLAVE_PEI, (string)$pei->IdPei);
            return;
        }

        $id = trim($pei);
        $actual = (string)Yii::$app->session->get(self::CLAVE_PEI, '');
        if ($actual !== $id) {
            $this->peiCache = null;
            $this->peiCacheResolved = false;
        }
        Yii::$app->session->set(self::CLAVE_PEI, $id);
    }

    /**
     * Carga y fija el PEI vigente (CodigoEstado = V).
     */
    public function setPeiVigente(): ?PlanEstrategicoInstitucional
    {
        $modelo = PlanEstrategicoInstitucional::find()
            ->where(['CodigoEstado' => Estado::ESTADO_VIGENTE])
            ->orderBy(['GestionFin' => SORT_DESC, 'FechaAprobacion' => SORT_DESC])
            ->one();

        if ($modelo) {
            $this->setPei($modelo);
            return $modelo;
        }

        $this->clearPei();
        return null;
    }

    /**
     * IdPei activo (compatibilidad con código existente).
     */
    public function getPei(): string
    {
        return (string)Yii::$app->session->get(self::CLAVE_PEI, '');
    }

    /**
     * Modelo PEI activo (cache por request).
     */
    public function getPeiModelo(): ?PlanEstrategicoInstitucional
    {
        return $this->pei();
    }

    /**
     * Alias corto de getPeiModelo().
     */
    public function pei(): ?PlanEstrategicoInstitucional
    {
        if ($this->peiCacheResolved) {
            return $this->peiCache;
        }

        $id = $this->getPei();
        if ($id === '') {
            $this->peiCache = null;
            $this->peiCacheResolved = true;
            return null;
        }

        $this->peiCache = PlanEstrategicoInstitucional::find()
            ->where([
                'IdPei' => $id,
            ])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->one();
        $this->peiCacheResolved = true;

        return $this->peiCache;
    }

    public function clearPei(): void
    {
        Yii::$app->session->remove(self::CLAVE_PEI);
        $this->peiCache = null;
        $this->peiCacheResolved = true;
    }

    /**
     * @throws ForbiddenHttpException
     */
    public function validarPeiActivo(): void
    {
        if ($this->getPei() === '' || $this->pei() === null) {
            throw new ForbiddenHttpException(
                'No se ha definido el PEI vigente. Seleccione un módulo o contacte al administrador.'
            );
        }
    }
}
