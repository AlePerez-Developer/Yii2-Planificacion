<?php
namespace app\modules\Planificacion\controllers;

use app\modules\Planificacion\models\ObjetivoInstitucional;
use app\modules\Planificacion\models\CategoriaIndicador;
use app\modules\Planificacion\models\ObjetivoEspecifico;
use app\modules\Planificacion\models\TipoArticulacion;
use app\modules\Planificacion\models\IndicadorUnidad;
use app\modules\Planificacion\models\TipoResultado;
use app\modules\Planificacion\models\TipoIndicador;
use app\modules\Planificacion\dao\IndicadorDao;
use app\modules\Planificacion\formModels\IndicadorForm;
use app\modules\Planificacion\models\Indicador;
use app\modules\Planificacion\models\Actividad;
use app\modules\Planificacion\models\Programa;
use yii\db\StaleObjectException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use Yii;

class IndicadorController extends Controller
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

    public function actionIndex()
    {
        $objInsitucionales = ObjetivoInstitucional::find()->alias('oi')
            ->select(['oi.CodigoObjInstitucional','concat(oe.CodigoObjetivo, char(45) , oi.CodigoCOGE) as Codigo, oi.Objetivo'])
            ->join('INNER JOIN','ObjetivosEstrategicos oe','oi.CodigoObjEstrategico = oe.CodigoObjEstrategico')
            ->where(['oi.CodigoEstado' => 'V'])->andWhere(['oe.CodigoEstado' => 'V'])
            ->asArray()->all();
        $programas = Programa::find()->where(['CodigoEstado'=>'V'])->all();
        $tiposArticulaciones = TipoArticulacion::find()->where(['CodigoEstado'=>'V'])->all();
        $tiposResultados = TipoResultado::find()->where(['CodigoEstado'=>'V'])->all();
        $tiposIndicadores = TipoIndicador::find()->where(['CodigoEstado'=>'V'])->all();
        $categoriasIndicadores = CategoriaIndicador::find()->where(['CodigoEstado'=>'V'])->all();
        $indicadoresUnidades = IndicadorUnidad::find()->where(['CodigoEstado'=>'V'])->all();
        return $this->render('Indicadores',[
            'objInsitucionales' => $objInsitucionales,
            'programas' => $programas,
            'Articulaciones'=> $tiposArticulaciones,
            'Resultados'=> $tiposResultados,
            'Tipos'=> $tiposIndicadores,
            'Categorias'=> $categoriasIndicadores,
            'Unidades'=> $indicadoresUnidades
        ]);
    }

    public function actionListarIndicadores()
    {
        $Data = array();
        if (\Yii::$app->request->isAjax && \Yii::$app->request->isPost) {
            $indicadores = Indicador::find()->alias('I')->select([
                'I.*',
                'Oi.CodigoCOGE as CodigoInstitucional', 'Oi.Objetivo as ObjetivoInstitucional',
                'Oe.CodigoCOGE as CodigoEspecifico', 'Oe.Objetivo as ObjetivoEspecifico',
                'P.Codigo as CodigoPrograma', 'P.Descripcion as DescripcionPrograma',
                'A.Codigo as CodigoActividad', 'A.Descripcion as DescripcionActividad',
                'Ta.Descripcion as ArticulacionDescripcion',
                'Tr.Descripcion as ResultadoDescripcion',
                'Ti.Descripcion as TipoDescripcion',
                'Ci.Descripcion as CategoriaDescripcion',
                'U.Descripcion as UnidadDescripcion'
            ])
                ->join('INNER JOIN','ObjetivosEspecificos Oe', 'I.ObjetivoEspecifico = Oe.CodigoObjEspecifico')
                ->join('INNER JOIN','ObjetivosInstitucionales Oi', 'Oi.CodigoObjInstitucional = Oe.CodigoObjInstitucional')
                ->join('INNER JOIN','Actividades A', 'I.Actividad = A.CodigoActividad')
                ->join('INNER JOIN','Programas P', 'P.CodigoPrograma = A.Programa')
                ->join('INNER JOIN','TiposArticulaciones Ta', 'I.Articulacion = Ta.CodigoTipo')
                ->join('INNER JOIN','TiposResultados Tr', 'I.Resultado = Tr.CodigoTipo')
                ->join('INNER JOIN','TiposIndicadores Ti', 'I.TipoIndicador = Ti.CodigoTipo')
                ->join('INNER JOIN','CategoriasIndicadores Ci', 'I.Categoria = Ci.CodigoCategoria')
                ->join('INNER JOIN','IndicadoresUnidades U', 'I.Unidad = U.CodigoTipo')
                ->where(['!=','I.CodigoEstado','E'])->andWhere(['Gestion' => 2024])
                ->andWhere(['!=','Oe.CodigoEstado','E'])->andWhere(['!=','Oi.CodigoEstado','E'])
                ->andWhere(['!=','A.CodigoEstado','E'])->andWhere(['!=','P.CodigoEstado','E'])
                ->andWhere(['!=','Ta.CodigoEstado','E'])->andWhere(['!=','Tr.CodigoEstado','E'])->andWhere(['!=','Ti.CodigoEstado','E'])->andWhere(['!=','Ci.CodigoEstado','E'])->andWhere(['!=','U.CodigoEstado','E'])
                ->orderBy('I.Codigo,i.Articulacion')->asArray()->all();
            foreach($indicadores as  $indicador) {
                array_push($Data, $indicador);
            }
        }
        return json_encode($Data);
    }

    public function actionListarObjsespecificos()
    {
        $Data = array();
        $form = new IndicadorForm(['scenario' => 'filtro']);
        $form->load(Yii::$app->request->post(), '');
        if (\Yii::$app->request->isAjax && \Yii::$app->request->isPost && $form->validate()) {
            $objs = ObjetivoEspecifico::find()->select(['CodigoObjEspecifico','CodigoCOGE','Objetivo'])
                ->where(['CodigoObjInstitucional' => $form->codigo])
                ->andWhere(['!=','CodigoEstado','E'])->orderBy('CodigoObjEspecifico')->asArray()->all();
            foreach($objs as  $obj) {
                array_push($Data, $obj);
            }
        }
        return json_encode($Data);
    }

    public function actionListarActividades()
    {
        $Data = array();
        $form = new IndicadorForm(['scenario' => 'filtro']);
        $form->load(Yii::$app->request->post(), '');
        if (\Yii::$app->request->isAjax && \Yii::$app->request->isPost && $form->validate()) {
            $actividades = Actividad::find()->select(['CodigoActividad','Codigo','Descripcion'])
                ->where(['Programa' => $form->codigo])
                ->andWhere(['!=','CodigoEstado','E'])->orderBy('Codigo')->asArray()->all();
            foreach($actividades as  $actividad) {
                array_push($Data, $actividad);
            }
        }
        return json_encode($Data);
    }

    public function actionGuardarIndicador()
    {
        if (Yii::$app->request->isAjax && Yii::$app->request->isPost) {
            $form = new IndicadorForm(['scenario' => 'guardar']);
            $form->load(Yii::$app->request->post(), '');
            if ($form->validate()) {
                $indicador = new Indicador();
                $indicador->CodigoIndicador = IndicadorDao::GenerarCodigoIndicador();
                $indicador->ObjetivoEspecifico = $form->objEspecifico;
                $indicador->Actividad = $form->actividad;
                $indicador->Codigo = $form->codigo;
                $indicador->Descripcion = mb_strtoupper($form->descripcion, 'utf-8');
                $indicador->Gestion = 2024; //Yii::$app->user->identity->Gestion
                $indicador->Articulacion = $form->articulacion;
                $indicador->Resultado = $form->resultado;
                $indicador->TipoIndicador = $form->tipoindicador;
                $indicador->Categoria = $form->categoria;
                $indicador->Unidad = $form->unidad;
                $indicador->CodigoEstado = 'V';
                $indicador->CodigoUsuario = 'BGC';//Yii::$app->user->identity->CodigoUsuario;
                if ($indicador->validate()){
                    if (!$indicador->exist()){
                        if ($indicador->save())
                        {
                            return "ok";
                        } else {
                            return "errorSql";
                        }
                    } else {
                        return "errorExiste";
                    }
                } else {
                    return "errorValidacion";
                }
            } else {
                return 'errorEnvio';
            }
        } else {
            return "errorCabecera";
        }
    }

    /**
     * @throws StaleObjectException
     * @throws Throwable
     */
    public function actionCambiarEstadoIndicador()
    {
        if (Yii::$app->request->isAjax && Yii::$app->request->isPost) {
            $form = new IndicadorForm(['scenario' => 'identidad']);
            $form->load(Yii::$app->request->post(), '');
            if ($form->validate()) {
                $indicador = Indicador::findOne($form->codigoindicador);
                if ($indicador){
                    if ($indicador->CodigoEstado == "V") {
                        $indicador->CodigoEstado = "C";
                    } else {
                        $indicador->CodigoEstado = "V";
                    }
                    if ($indicador->update()){
                        return "ok";
                    } else {
                        return "errorSql";
                    }
                } else {
                    return 'errorNoEncontrado';
                }
            } else {
                return "errorEnvio";
            }
        } else {
            return "errorCabecera";
        }
    }

    /**
     * @throws Throwable
     * @throws StaleObjectException
     */
    public function actionEliminarIndicador()
    {
        if (Yii::$app->request->isAjax && Yii::$app->request->isPost) {
            $form = new IndicadorForm(['scenario' => 'identidad']);
            $form->load(Yii::$app->request->post(), '');
            if ($form->validate()) {
                $indicador = Indicador::findOne($form->codigoindicador);
                if ($indicador){
                    if (!$indicador->enUso()) {
                        $indicador->CodigoEstado = 'E';
                        if ($indicador->update()) {
                            return "ok";
                        } else {
                            return "errorSql";
                        }
                    } else {
                        return "errorEnUso";
                    }
                } else {
                    return 'errorNoEncontrado';
                }
            } else {
                return "errorEnvio";
            }
        } else {
            return "errorCabecera";
        }
    }

    public function actionBuscarIndicador()
    {
        if (Yii::$app->request->isAjax && Yii::$app->request->isPost) {
            $form = new IndicadorForm(['scenario' => 'identidad']);
            $form->load(Yii::$app->request->post(), '');
            if ($form->validate()) {
                $indicador = Indicador::find()->alias('I')->select([
                    'I.CodigoIndicador','I.Codigo','I.Descripcion','I.Articulacion','I.Resultado','I.TipoIndicador','I.Categoria','I.Unidad',
                    'I.ObjetivoEspecifico', 'I.Actividad',
                    'Oi.CodigoObjInstitucional', 'P.CodigoPrograma'
                ])
                    ->join('INNER JOIN','ObjetivosEspecificos Oe', 'I.ObjetivoEspecifico = Oe.CodigoObjEspecifico')
                    ->join('INNER JOIN','ObjetivosInstitucionales Oi', 'Oi.CodigoObjInstitucional = Oe.CodigoObjInstitucional')
                    ->join('INNER JOIN','Actividades A', 'I.Actividad = A.CodigoActividad')
                    ->join('INNER JOIN','Programas P', 'P.CodigoPrograma = A.Programa')
                    ->where(['I.CodigoIndicador' => $form->codigoindicador])
                    ->asArray()->one();
                if ($indicador){
                    return json_encode($indicador);
                } else {
                    return 'errorNoEncontrado';
                }
            } else {
                return "errorEnvio";
            }
        } else {
            return "errorCabecera";
        }
    }

    public function actionActualizarIndicador()
    {
        if (Yii::$app->request->isAjax && Yii::$app->request->isPost) {
            $form = new IndicadorForm(['scenario' => 'actualizar']);
            $form->load(Yii::$app->request->post(), '');
            if ($form->validate()) {
                $indicador = Indicador::findOne($form->codigoindicador);
                if ($indicador){
                    $indicador->ObjetivoEspecifico = $form->objEspecifico;
                    $indicador->Actividad = $form->actividad;
                    $indicador->Codigo = $form->codigo;
                    $indicador->Descripcion = mb_strtoupper($form->descripcion, 'utf-8');
                    $indicador->Articulacion = $form->articulacion;
                    $indicador->Resultado = $form->resultado;
                    $indicador->TipoIndicador = $form->tipoindicador;
                    $indicador->Categoria = $form->categoria;
                    $indicador->Unidad = $form->unidad;
                    if ($indicador->validate()){
                        if ($indicador->update() !== false) {
                            return "ok";
                        } else {
                            return "errorSql";
                        }
                    } else {
                        return "errorValidacion";
                    }
                } else {
                    return "errorNoEncontrado";
                }
            } else {
                return 'errorEnvio';
            }
        } else {
            return "errorCabecera";
        }
    }
}
