<?php

namespace app\modules\Planificacion\controllers;

use app\modules\Planificacion\dao\CargosDao;
use app\modules\Planificacion\formModels\CargoForm;
use app\modules\Planificacion\models\Cargo;
use common\models\SectorTrabajo;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use Yii;

class CargosController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::className(),
                'only' => [],
                'rules' => [
                    [
                        'actions' => [],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    public function beforeAction($action)
    {
        if ($action->id == "listar-cargos")
            $this->enableCsrfValidation = false;
        return parent::beforeAction($action);
    }

    public function actionIndex()
    {
        $sectoresTrabajo = SectorTrabajo::find()->all();
        return $this->render('cargos', [
            'sectoresTrabajo' => $sectoresTrabajo,
        ]);
    }

    public function actionListarCargos()
    {
        $Data = array();
        if (\Yii::$app->request->isAjax && \Yii::$app->request->isPost) {
            $cargos = Cargo::find()->select(['CodigoCargo','NombreCargo','DescripcionCargo','ArchivoManualFunciones','CodigoSectorTrabajo','CodigoEstado','CodigoUsuario'])->where(['!=','CodigoEstado','E'])->orderBy('CodigoCargo')->asArray()->all();
            foreach($cargos as  $cargo) {
                array_push($Data, $cargo);
            }
        } 
        return json_encode($Data);
    }

    public function actionGuardarCargo()
    {
        if (Yii::$app->request->isAjax && Yii::$app->request->isPost) {
            $form = new CargoForm(['scenario' => 'guardar']);
            $form->load(Yii::$app->request->post(), '');
            if ($form->validate()) {
                $cargo = new Cargo();
                $cargo->CodigoCargo =  CargosDao::GenerarCodigoCargo($form->sectortrabajo);
                $cargo->NombreCargo = $form->nombrecargo;
                $cargo->DescripcionCargo = strtoupper($form->descripcioncargo);
                $cargo->RequisitosPrincipales = strtoupper($form->requisitosprincipales);
                $cargo->RequisitosOpcionales = strtoupper($form->requisitosopcionales);
                $cargo->ArchivoManualFunciones = $cargo->CodigoCargo . '.pdf';
                $cargo->CodigoSectorTrabajo = $form->sectortrabajo;
                $cargo->CodigoEstado = 'V';
                $cargo->CodigoUsuario = Yii::$app->user->identity->CodigoUsuario;
                if ($cargo->validate()){
                    if (!$cargo->exist()){
                        if ($cargo->save())
                        {
                            return "ok";
                        } else
                        {
                            return "errorsql";
                        }
                    } else {
                        return "existe";
                    }
                } else {
                    return  'errorval';
                }
            } else {
                return 'errorenvio';
            }
        } else {
            return "errorcabezera";
        }
    }

    public function actionCambiarEstadoCargo()
    {
        if (Yii::$app->request->isAjax && Yii::$app->request->isPost) {
            $form = new CargoForm(['scenario' => 'identidad']);
            $form->load(Yii::$app->request->post(), '');
            if ($form->validate()) {
                $cargo = Cargo::findOne($form->codigocargo);
                if ($cargo){
                    if ($cargo->CodigoEstado == "V") {
                        $cargo->CodigoEstado = "C";
                    } else {
                        $cargo->CodigoEstado = "V";
                    }
                    if ($cargo->update()){
                        return "ok";
                    } else {
                        return "errorsql";
                    }
                } else {
                    return 'errorval';
                }
            } else {
                return "errorenvio";
            }
        } else {
            return "errorcabezera";
        }
    }

    public function actionEliminarCargo()
    {
        if (Yii::$app->request->isAjax && Yii::$app->request->isPost) {
            $form = new CargoForm(['scenario' => 'identidad']);
            $form->load(Yii::$app->request->post(), '');
            if ($form->validate()) {
                $cargo = Cargo::findOne($form->codigocargo);
                if ($cargo){
                    if (!$cargo->isUsed()) {
                        $cargo->CodigoEstado = 'E';
                        if ($cargo->update()) {
                            return "ok";
                        } else {
                            return "errorsql";
                        }
                    } else {
                        return "enUso";
                    }
                } else {
                    return 'errorval';
                }
            } else {
                return "errorenvio";
            }
        } else {
            return "errorcabezera";
        }
    }

    public function actionBuscarCargo()
    {
        if (Yii::$app->request->isAjax && Yii::$app->request->isPost) {
            $form = new CargoForm(['scenario' => 'identidad']);
            $form->load(Yii::$app->request->post(), '');
            if ($form->validate()) {
                $cargo = Cargo::findOne($form->codigocargo);
                if ($cargo){
                    return json_encode($cargo->getAttributes(array('CodigoCargo','NombreCargo','DescripcionCargo','RequisitosPrincipales','RequisitosOpcionales','ArchivoManualFunciones','CodigoSectorTrabajo')));
                } else {
                    return 'errorval';
                }
            } else {
                return "errorenvio";
            }
        } else {
            return "errorcabezera";
        }
    }

    public function actionActualizarCargo()
    {
        if (Yii::$app->request->isAjax && Yii::$app->request->isPost) {
            $form = new CargoForm(['scenario' => 'actualizar']);
            $form->load(Yii::$app->request->post(), '');
            if ($form->validate()) {
                $cargo = Cargo::findOne($form->codigocargo);
                if ($cargo){
                    $cargo->NombreCargo = $form->nombrecargo;
                    $cargo->DescripcionCargo = strtoupper($form->descripcioncargo);
                    $cargo->RequisitosPrincipales = strtoupper($form->requisitosprincipales);
                    $cargo->RequisitosOpcionales = strtoupper($form->requisitosopcionales);
                    $cargo->CodigoSectorTrabajo = strtoupper($form->sectortrabajo);
                    if ($cargo->validate()){
                        if (!$cargo->exist()){
                            if ($cargo->update() !== false) {
                                return "ok";
                            } else {
                                return "errorsql";
                            }
                        } else {
                            return "existe";
                        }
                    } else {
                        return 'errorval';
                    }
                } else {
                    return "errorval";
                }
            } else {
                return 'errorenvio';
            }
        } else {
            return "errorcabezera";
        }
    }
}