<?php

namespace app\modules\Planificacion\controllers;

use app\controllers\BaseController;

use app\modules\Planificacion\models\IndicadorEstrategico;

use app\modules\Planificacion\models\LlavePresupuestaria;
use app\modules\Planificacion\models\PlanEstrategicoInstitucionalGestion;
use app\modules\Planificacion\models\ProgramacionIndicadorGestion;

use Yii;

use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\Response;


/**
 * @noinspection PhpUnused
 */
class ProgramarIndicadorController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['allow' => true, 'roles' => ['@']],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        return $this->render('Programar');
    }
    public function actionListarIndicadores($IdObj): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        return IndicadorEstrategico::find()
            ->where(['IdObjEstrategico'=>$IdObj])
            ->asArray()->all();
    }

    public function actionListarGestiones(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        return PlanEstrategicoInstitucionalGestion::find()->asArray()->all();
    }

    public function actionListarProgramacion(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $data = ProgramacionIndicadorGestion::find()
            ->alias('p')
            ->leftJoin('LlavesPresupuestarias l','l.IdLlavePresupuestaria=p.IdLlavePresupuestaria')
            ->where([
                'IdIndicadorEstrategico'=>$_POST['IdIndicadorEstrategico'],
                'IdGestion'=>$_POST['IdGestion']
            ])
            ->select(['p.*','l.Descripcion','l.IdLlavePresupuestaria as Codigo'])
            ->asArray()->all();

        return ['data'=>$data];
    }

    public function actionActualizarMeta(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = ProgramacionIndicadorGestion::findOne($_POST['id']);

        if(!$model){
            return ['success'=>false,'message'=>'No existe'];
        }

        $valor = $_POST['valor'];

        if(!is_numeric($valor) || $valor < 0){
            return ['success'=>false,'message'=>'Valor inválido'];
        }

        $model->MetaProgramada = (int)$valor;

        if($model->save()){
            return ['success'=>true];
        }

        return [
            'success'=>false,
            'message'=>'Error',
            'errors'=>$model->getErrors()
        ];
    }

    public function actionBuscarLlaves($q=null){
        Yii::$app->response->format = Response::FORMAT_JSON;

        return LlavePresupuestaria::find()
            ->where(['or',
                ['like','IdLlavePresupuestaria',$q],
                ['like','Descripcion',$q]
            ])
            ->limit(20)
            ->asArray()->all();
    }

    public function actionInsertarProgramacion(){

        Yii::$app->response->format = Response::FORMAT_JSON;

        $exists = ProgramacionIndicadorGestion::find()
            ->where([
                'IdIndicadorEstrategico'=>$_POST['IdIndicadorEstrategico'],
                'IdGestion'=>$_POST['IdGestion'],
                'IdLlavePresupuestaria'=>$_POST['IdLlavePresupuestaria']
            ])->exists();

        if($exists){
            return ['success'=>false,'message'=>'Duplicado'];
        }

        $model = new ProgramacionIndicadorGestion();
        $model->IdIndicadorEstrategico = (string)Yii::$app->request->post('IdIndicadorEstrategico', '');
        $model->IdGestion = (string)Yii::$app->request->post('IdGestion', '');
        $model->IdLlavePresupuestaria = (string)Yii::$app->request->post('IdLlavePresupuestaria', '');
        $model->CodigoUsuario = (string)Yii::$app->user->identity->CodigoUsuario;
        $meta = Yii::$app->request->post('MetaProgramada');
        if ($meta !== null && $meta !== '') {
            $model->MetaProgramada = (int)$meta;
        }

        if($model->save()){
            return ['success'=>true];
        }

        return ['success'=>false,'message'=>'Error'];
    }

}