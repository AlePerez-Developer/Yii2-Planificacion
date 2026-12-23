<?php

namespace frontend\controllers;

use common\models\Estado;
use common\models\seguridad\Modulo;
use common\models\seguridad\Usuario;
use common\models\seguridad\UsuarioContextoActivo;
use common\services\ContextoActivoService;
use Yii;
use yii\captcha\CaptchaAction;
use yii\db\Expression;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ErrorAction;
use yii\web\Response;

/**
 * Site controller
 * @noinspection PhpUnused
 */
class SiteController extends Controller
{
    public function __construct(
        $id,
        $module,
        private ContextoActivoService $contextoService,
        $config = []
    ) {
        parent::__construct($id, $module, $config);
    }

    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['portal-login', 'usuario-invalido', 'error'],
                        'allow' => true,
                    ],
                    [
                        'actions' => [
                            'index',
                            'logout',
                            'about',
                            'seleccionar-modulo',
                            'cambiar-gestion',
                            'cambiar-estado-poa',
                            'cambiar-llave',
                            'cambiar-unidad-ejecutora',
                        ],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                    'portal-login' => ['get'],
                ],
            ],
        ];
    }

    public function actions(): array
    {
        return [
            'error' => [
                'class' => ErrorAction::class,
            ],
            'captcha' => [
                'class' => CaptchaAction::class,
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
            ],
        ];
    }

    /**
     * Login SSO por TokenPortal (codigo unico).
     *
     * @noinspection PhpUnused
     */
    public function actionPortalLogin(?string $cu = null): Response
    {
        $session = Yii::$app->session;
        $token = '';
        $pendiente = $session->get('portal_login_cu');
        if (is_string($pendiente) && $pendiente !== '') {
            $session->remove('portal_login_cu');
            $token = trim($pendiente);
        }

        $tokenQuery = trim((string)$cu);
        if ($token === '' && $tokenQuery !== '') {
            $session->set('portal_login_cu', $tokenQuery);
            return $this->continuarPortalLoginSinTokenEnUrl();
        }

        if ($token === '' || !$this->esTokenPortalValido($token)) {
            Yii::warning('portal-login: token ausente o inválido', __METHOD__);
            return $this->redirect(['site/usuario-invalido']);
        }

        /** @var Usuario|null $usuario */
        $usuario = Usuario::find()
            ->where([
                'TokenPortal' => $token,
                'CodigoEstado' => Estado::ESTADO_VIGENTE,
            ])
            ->one();

        if (!$usuario) {
            Yii::warning('portal-login: usuario no encontrado o no vigente', __METHOD__);
            return $this->redirect(['site/usuario-invalido']);
        }

        if (!Yii::$app->user->isGuest) {
            Yii::$app->user->logout(false);
        }

        // Limpia contexto previo y regenera el ID de sesión (anti session fixation).
        UsuarioContextoActivo::deleteAll(['IdUsuario' => $usuario->IdUsuario]);
        Yii::$app->session->remove('contexto_activo_modulos');
        if (Yii::$app->session->isActive) {
            Yii::$app->session->regenerateID(true);
        }

        if (!Yii::$app->user->login($usuario, 1800)) {
            Yii::error("portal-login: fallo login IdUsuario={$usuario->IdUsuario}", __METHOD__);
            return $this->redirect(['site/usuario-invalido']);
        }

        $usuario->UltimoAcceso = new Expression(
            'CONVERT(datetime, ' . Yii::$app->db->quoteValue(date('d/m/Y H:i:s')) . ', 103)'
        );
        $usuario->save(false, ['UltimoAcceso']);

        // PEI vigente disponible en toda la aplicación.
        Yii::$app->contexto->setPeiVigente();

        Yii::info("portal-login OK IdUsuario={$usuario->IdUsuario}", __METHOD__);

        Yii::$app->response->headers->set('Referrer-Policy', 'no-referrer');
        Yii::$app->response->headers->set('Cache-Control', 'no-store, private');
        return $this->redirect(['site/index']);
    }

    private function continuarPortalLoginSinTokenEnUrl(): Response
    {
        $url = Yii::$app->urlManager->createUrl(['site/portal-login']);
        $jsonUrl = json_encode(
            $url,
            JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
        $response = Yii::$app->response;
        $response->format = Response::FORMAT_RAW;
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->content = '<!DOCTYPE html><html lang="es"><head><meta name="referrer" content="no-referrer"></head><body>'
            . '<script>location.replace(' . $jsonUrl . ');</script></body></html>';

        return $response;
    }

    /**
     * @noinspection PhpUnused
     */
    public function actionUsuarioInvalido(): string
    {
        $this->layout = 'public';

        return $this->render('usuario-invalido');
    }

    public function actionIndex(): string
    {
        /** @var Usuario $usuario */
        $usuario = Yii::$app->user->identity;

        // Asegura PEI vigente en sesión (por si el login fue anterior al cambio).
        if (Yii::$app->contexto->getPei() === '' || Yii::$app->contexto->pei() === null) {
            Yii::$app->contexto->setPeiVigente();
        }

        $modulos = $usuario->getModulosPermitidos();

        return $this->render('index', [
            'modulos' => $modulos,
            'pei' => Yii::$app->contexto->pei(),
        ]);
    }

    public function actionSeleccionarModulo($id): Response
    {
        $modulo = $this->contextoService->seleccionarModulo((string)$id);

        // Al entrar a un módulo, reafirma el PEI vigente.
        Yii::$app->contexto->setPeiVigente();

        $dashboardRoute = trim((string)($modulo?->DashboardRoute ?? ''));
        return $this->redirect([
            $dashboardRoute !== '' ? '/' . ltrim($dashboardRoute, '/') : '/site/index',
        ]);
    }

    public function actionCambiarGestion($id): Response
    {
        $this->contextoService->cambiarGestion((string)$id);
        return $this->redirectDashboardModulo();
    }

    public function actionCambiarEstadoPoa($id): Response
    {
        $this->contextoService->cambiarEstadoPoa((string)$id);
        return $this->redirectDashboardModulo();
    }

    public function actionCambiarUnidadEjecutora($id): Response
    {
        $this->contextoService->cambiarUnidadEjecutora((string)$id);
        return $this->redirectDashboardModulo();
    }

    public function actionCambiarLlave($id): Response
    {
        return $this->actionCambiarUnidadEjecutora($id);
    }

    private function redirectDashboardModulo(): Response
    {
        $modulo = Yii::$app->userContext->moduloActivo();

        if (!$modulo) {
            return $this->redirect(['site/index']);
        }

        $dashboardRoute = trim((string)($modulo->DashboardRoute ?? ''));
        return $this->redirect([
            $dashboardRoute !== '' ? '/' . ltrim($dashboardRoute, '/') : '/site/index',
        ]);
    }

    /**
     * @noinspection PhpUnused
     */
    public function actionLogout(): string
    {
        if (!Yii::$app->user->isGuest) {
            $id = Yii::$app->user->id;
            UsuarioContextoActivo::deleteAll(['IdUsuario' => $id]);
            Yii::$app->session->remove('contexto_activo_modulos');
            Yii::$app->contexto->clearPei();
            Yii::$app->user->logout();
        }

        $this->layout = 'public';
        return $this->render('logout');
    }

    /**
     * @noinspection PhpUnused
     */
    public function actionAbout(): string
    {
        return $this->render('about');
    }

    private function esTokenPortalValido(string $token): bool
    {
        // TokenPortal en seguridad.Usuarios admite hasta 500 caracteres.
        if (strlen($token) < 8 || strlen($token) > 500) {
            return false;
        }

        return (bool)preg_match('/^[A-Za-z0-9\-_.]+$/', $token);
    }
}
