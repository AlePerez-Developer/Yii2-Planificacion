<?php
namespace app\modules\Planificacion\services;

use app\modules\Planificacion\common\exceptions\ValidationException;
use app\modules\Planificacion\formModels\ObjetivoEstrategicoForm;
use app\modules\Planificacion\common\helpers\ResponseHelper;
use app\modules\Planificacion\models\ObjetivoEstrategico;
use app\modules\Planificacion\dao\ObjEstrategicoDao;
use yii\db\StaleObjectException;
use common\models\Estado;
use yii\db\Exception;
use Throwable;
use Yii;

class ObjetivoEstrategicoService
{
    private PoliticaEstrategicaService $servicePoliticaEstrategica;
    private AreaEstrategicaService $serviceAreaEstrategica;

    public function __construct(
                                AreaEstrategicaService $serviceAreaEstrategica,
                                PoliticaEstrategicaService $servicePoliticaEstrategica,
    )
    {
        $this->serviceAreaEstrategica = $serviceAreaEstrategica;
        $this->servicePoliticaEstrategica = $servicePoliticaEstrategica;
    }

    /**
     * Lista un array de Objetivos Estrategicos no eliminados
     *
     * @return array of Objetivos
     */
    public function listarTodo(): array
    {
        $data = ObjetivoEstrategico::listAll()
            ->orderBy(['Compuesto' => SORT_ASC])
            ->asArray()->all();

        return ResponseHelper::success($data,'Listado de Objetivos Estrategicos obtenido.');
    }

    /**
     * Lista un array de Áreas Estrategicas no eliminados
     * @param string $search
     * @return array of Areas
     */
    public function listarObjEstrategicosS2(string $search): array
    {
        $data = ObjetivoEstrategico::listAll($search)
            ->andWhere(['O.CodigoEstado' => Estado::ESTADO_VIGENTE])
            ->orderBy(['Compuesto' => SORT_ASC])
            ->asArray()->all();

        return ResponseHelper::success($data, 'Listado de Objetivos Estrategicos obtenido.');
    }

    /**
     * Obtiene un Objetivo Estrategico con base en un codigo.
     *
     * @param string $id
     * @return ObjetivoEstrategico|null
     */
    public  function listarUno(string $id): ?ObjetivoEstrategico
    {
        return ObjetivoEstrategico::listOne($id);
    }


    /**
     * @param ObjetivoEstrategicoForm $form
     * @return array ['message' => string, 'data' => string]
     * @throws Exception
     * @throws ValidationException
     */
    public function validarGuardar(ObjetivoEstrategicoForm $form): array
    {
        $this->validarEntidades($form);

        return $this->guardar($form);
    }

    /**
     * @throws Exception
     * @throws Throwable
     * @throws ValidationException
     * @throws StaleObjectException
     */
    public function validarActualizar(string $id, ObjetivoEstrategicoForm $form): array
    {
        $this->validarEntidades($form);

        return $this->actualizar($id, $form);
    }

    /**
     * Guarda un nuevo REGISTRO.
     *
     * @param ObjetivoEstrategicoForm $form
     * @return array ['message' => string, 'data' => string]
     * @throws Exception|ValidationException
     */
    public function guardar(ObjetivoEstrategicoForm $form): array
    {
        $modelo = new ObjetivoEstrategico([
            'IdPei' => $form->idPei,
            'IdPoliticaEstrategica' => $form->idPoliticaEstrategica,
            'Codigo'  => $form->codigo,
            'Objetivo'  => mb_strtoupper(trim($form->objetivo), 'UTF-8'),
            'Producto'  => mb_strtoupper(trim($form->producto), 'UTF-8'),
            'Indicador_Descripcion'  => mb_strtoupper(trim($form->descripcion), 'UTF-8'),
            'Indicador_Formula'  => mb_strtoupper(trim($form->formula), 'UTF-8'),
            'CodigoEstado'    => Estado::ESTADO_VIGENTE,
            'IdUsuario'   => Yii::$app->user->identity->IdUsuario ?? null,
        ]);

        return $this->validarProcesarModelo($modelo);
    }

    /**
     * Actualiza la informacion de un registro en el modelo
     *
     * @param string $id
     * @param ObjetivoEstrategicoForm $form
     * @return array
     * @throws Exception
     * @throws Throwable
     * @throws ValidationException
     * @throws StaleObjectException
     */
    public function actualizar(string $id, ObjetivoEstrategicoForm $form): array
    {
        $modelo = $this->obtenerModeloValidado($id);

        $modelo->IdPei = $form->idPei;
        $modelo->IdPoliticaEstrategica = $form->idPoliticaEstrategica;
        $modelo->Codigo = $form->codigo;
        $modelo->Objetivo = mb_strtoupper(trim($form->objetivo), 'UTF-8');
        $modelo->Producto = mb_strtoupper(trim($form->producto), 'UTF-8');
        $modelo->Indicador_Descripcion = mb_strtoupper(trim($form->descripcion), 'UTF-8');
        $modelo->Indicador_Formula = mb_strtoupper(trim($form->formula), 'UTF-8');

        return $this->validarProcesarModelo($modelo);
    }

    /**
     * Busca un Objetivo por su código y alterna su estado.
     *
     * @param string $id
     * @param string|null $codigoEstado
     * @return array ['message' => string, 'data' => string]
     * @throws Exception
     * @throws ValidationException
     */
    public function cambiarEstado(string $id, ?string $codigoEstado = null): array
    {
        $modelo = $this->obtenerModeloValidado($id);

        $modelo->cambiarEstado($codigoEstado);

        if (!$modelo->validate()) {
            throw new ValidationException(Yii::$app->params['ERROR_VALIDACION_MODELO'],$modelo->getErrors(),500);
        }

        if (!$modelo->save(false)) {
            Yii::error("Error al guardar el cambio de estado del Objetivo Estrategico $modelo->Codigo", __METHOD__);
            throw new ValidationException(Yii::$app->params['ERROR_EJECUCION_SQL'],$modelo->getErrors(),500);
        }

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => $modelo->CodigoEstado,
        ];
    }

    /**
     * Busca un Objetivo por su código y realiza un soft delete.
     *
     * @param string $id
     * @return array ['message' => string, 'data' => string]
     * @throws Exception
     * @throws ValidationException
     */
    public function eliminar(string $id): array
    {
        $modelo = $this->obtenerModeloValidado($id);

        if (ObjEstrategicoDao::enUso($modelo)){
            throw new ValidationException(Yii::$app->params['ERROR_REGISTRO_EN_USO'],'El Objetivo se encuentra asignado a un objetivo institucional',500);
        }

        $modelo->eliminar();
        return $this->validarProcesarModelo($modelo);
    }

    /**
     * Obtiene el modelo según el codigo enviado.
     *
     * @param string $id
     * @return array
     * @throws ValidationException
     */
    public function obtenerModelo(string $id): array
    {
        $modelo = ObjetivoEstrategico::find()
            ->where(['IdObjEstrategico' => $id])
            ->andWhere(['!=', 'CodigoEstado', Estado::ESTADO_ELIMINADO])
            ->with('politicaEstrategica')
            ->one();

        if (!$modelo) {
            throw new ValidationException(Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],'Registro no encontrado',404);
        }

        $data = $modelo->getAttributes([
            'IdPoliticaEstrategica',
            'IdObjEstrategico',
            'Codigo',
            'Objetivo',
            'Producto',
            'Indicador_Descripcion',
            'Indicador_Formula',
            'IdPei',
        ]);
        $data['IdAreaEstrategica'] = $modelo->politicaEstrategica->IdAreaEstrategica ?? null;

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => $data,
        ];
    }


    /**
     * Obtiene el modelo según el codigo enviado y válida si existe.
     *
     * @param string $id
     * @return ObjetivoEstrategico|null
     * @throws ValidationException
     */
    private function obtenerModeloValidado(string $id): ?ObjetivoEstrategico
    {
        $modelo = $this->listarUno($id);
        if (!$modelo) {
            throw new ValidationException(Yii::$app->params['ERROR_REGISTRO_NO_ENCONTRADO'],'No se encontro el registro buscado',404);
        }
        return $modelo;
    }

    /**
     *  Recibe un modelo lo valida y realiza el guardado del mismo.
     *
     * @param ObjetivoEstrategico $modelo
     * @return array ['message' => string, 'data' => string]
     * @throws Exception
     * @throws ValidationException
     */
    public function validarProcesarModelo(ObjetivoEstrategico $modelo): array
    {
        if (!$modelo->validate()) {
            throw new ValidationException(Yii::$app->params['ERROR_VALIDACION_MODELO'],$modelo->getErrors(),500);
        }

        if (!$modelo->save(false)) {
            Yii::error("Error al guardar los datos del objetivo $modelo->Codigo", __METHOD__);
            throw new ValidationException(Yii::$app->params['ERROR_EJECUCION_SQL'],$modelo->getErrors(),500);
        }

        return [
            'message' => Yii::$app->params['PROCESO_CORRECTO'],
            'data' => '',
        ];
    }

    /**
     *  Recibe un codigo y verifica si está en uso.
     *
     * @param string $id
     * @param string $idAreaEstrategica
     * @param string $idPoliticaEstrategica
     * @param int $codigo
     * @return bool
     */
    public function verificarCodigo(string $id, string $idPoliticaEstrategica, int $codigo): bool
    {
        return ObjEstrategicoDao::verificarCodigo($id, $idPoliticaEstrategica, $codigo);
    }

    /**
     *  Recibe un id y verifica si existe.
     *
     * @param string $id
     * @return bool
     */
    public function validarId(string $id): bool
    {
        return ObjEstrategicoDao::validarId($id);
    }

    /**
     * @throws ValidationException
     */
    private function validarEntidades(ObjetivoEstrategicoForm $form): void
    {
        $validaciones = [
            'areaEstrategica' => $this->serviceAreaEstrategica->validarId($form->idAreaEstrategica),
            'politicaEstrategica' => $this->servicePoliticaEstrategica->validarId($form->idPoliticaEstrategica, $form->idAreaEstrategica),
        ];

        foreach ($validaciones as $nombre => $valido) {
            if (!$valido) {
                throw new ValidationException(Yii::$app->params['ERROR_ENVIO_DATOS'], "$nombre inválido", 400);
            }
        }
    }
}