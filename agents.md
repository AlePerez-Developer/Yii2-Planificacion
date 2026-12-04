# AGENTS.md — Guía de Arquitectura y Estándares (Yii2 + jQuery DataTables + PhpStorm)

## 1. Principios Generales
- **KISS y claridad:** Prioriza soluciones simples, directas, legibles y fáciles de mantener.
- **CRUD base como referencia:** Toma como referencia el CRUD base (`Da`) y los módulos ya implementados para mantener coherencia visual, de estilos y de estructura.
- **Estilo CSS unificado:** El CSS/UI de todo CRUD nuevo o modificado debe tomarse del CRUD base `Da` (`views/da/index.php` y sus clases/`<style>`), adaptando solo nombres/IDs necesarios. No inventar otra línea visual; los CRUDs deben verse y comportarse igual en listado, cards, badges, modal, toolbar y paginación.
- **Separación estricta de responsabilidades:** Cada capa y cada archivo JS cumple un rol único y bien delimitado.

---

## 2. Estructura de Carpetas en Yii2
- Todo el código de la aplicación se trabaja dentro de `frontend/` (y recursos compartidos en `common/`). No crear archivos en `backend/` salvo indicación expresa.
- **Controladores base:** Ubicados en `frontend/controllers/` (como `BaseController.php` y `BaseWebController.php`). Los controladores de cada CRUD extienden de `BaseController` (por ejemplo, `DaController extends BaseController`).
- **Controladores de módulo:** Van directamente en `frontend/modules/<Modulo>/controllers/`, **sin subcarpetas** por CRUD.
- **Subcarpetas por CRUD / recurso:** `views/`, `dao/`, `services/`, `formModels/`, `css/` y `js/` se organizan en subcarpetas por entidad o CRUD.
- **Assets y scripts base del módulo:** En `frontend/modules/<Modulo>/assets/` (junto a su `AssetBundle`, como `PlanificacionAsset.php`) residen los archivos base de configuración JS (`ajax_Template.js`, `common_Functions.js`, `dt_Configuration.js`, `msg_Functions.js`).

---

## 3. Responsabilidades en el Servidor (PHP / Yii2)
- **`FormModel` (`formModels/*Form.php`, extiende `yii\base\Model`):** Valida los datos recibidos por AJAX (tipos básicos, `required`, rangos, longitudes, `trim`, etc.) y unifica campos provenientes del request con valores de contexto (como `idPei`). No accede a base de datos ni ejecuta lógica de negocio.
- **Controller (`extends BaseController`):** Actúa como coordinador ligero. Hereda la validación de peticiones (`isAjax` + `isPost` salvo acciones excluidas) y el envoltorio `withTryCatch` con `ResponseHelper`. En acciones de escritura:
  1. Instancia el `FormModel` correspondiente y carga datos con `$form->load($request->post(), '')`.
  2. Completa atributos de contexto necesarios.
  3. Si `!$form->validate()`, lanza `new ValidationException(Yii::$app->params['ERROR_ENVIO_DATOS'], $form->getErrors(), 400)`.
  4. Delega la operación a `$this->service->...($form)` y retorna el resultado dentro de `$this->withTryCatch(...)`.
- **Service:** Concentra la lógica de negocio, transacciones y reglas del dominio operando sobre el `FormModel` validado. Lanza `ValidationException` o `BusinessException` ante errores controlados.
- **DAO:** Encapsula el acceso a datos. Priorizar siempre relaciones de `ActiveRecord` y `ActiveQuery` antes que SQL crudo (`createCommand`), reservando SQL directo solo cuando sea estrictamente necesario (por ejemplo, reportes o consultas complejas justificadas).
- **Model (`ActiveRecord`):** Define `rules()`, `attributeLabels()`, relaciones (`hasOne`, `hasMany`), scopes de `ActiveQuery` y helpers simples de presentación (como estados o badges).
- **View:** Renderiza el HTML/DOM, el formulario reutilizable (crear/actualizar) y los atributos `data-*` necesarios para el JS. Sin lógica de negocio ni consultas a base de datos.

---

## 4. Responsabilidades en el Cliente (JS / jQuery)
- **Archivos base (`assets/js/`):** Reutilizar las utilidades ya definidas en `ajax_Template.js` (`ajaxPromise`), `common_Functions.js`, `dt_Configuration.js` y `msg_Functions.js` (`glbToast`, `MostrarMensaje`, spinners, etc.) en lugar de duplicar helpers o hacer llamadas `$.ajax` sueltas.
- **Archivos JS por CRUD/vista:** Mantener separados según su función:
  - **`dt-declaration.js`:** Configura y declara la instancia de jQuery DataTables (incluido el renderizado de *cards* y recargas).
  - **`s2-declaration.js`:** Obligatorio si el formulario usa Select2. Declara e inicializa **todos** los Select2 del formulario (opciones, placeholders, `dropdownParent`, anchos, etc.). No mezclar esa declaración en el JS principal del CRUD.
  - **Llenado de Select2 (`populateS2*`):** Antes de crear una función de carga, verificar en `assets/js/common_Functions.js` si ya existe un `populateS2…` adecuado. Si existe, usarlo desde `s2-declaration.js`. Si no existe, **crear la función de llenado en `common_Functions.js`** (reutilizable) y llamarla desde `s2-declaration.js`. No definir `populateS2*` locales dentro de `s2-declaration.js` salvo casos estrictamente de un solo uso y justificados.
  - **Archivo principal del CRUD:** Gestiona los eventos en `$(document).ready(...)`, abre/prepara el mismo formulario para **Nuevo** o **Actualizar**, envía los datos con `ajaxPromise` y actualiza el DOM/tabla según la respuesta (permitiendo inserciones consecutivas ágiles sin perder contexto ni recargar toda la página).
  - **Validación (`jquery-validation`):** Va **siempre dentro del archivo principal del CRUD** (el que gestiona las llamadas AJAX de los botones), no en un archivo `validation` aparte. Así las reglas, mensajes y callbacks (`submitHandler`, `remote`, etc.) pueden acceder con facilidad al DOM, variables de contexto y estado del CRUD. Sigue siendo la primera línea de validación en cliente; no sustituye al `FormModel` en servidor.

---

## 5. Reglas al Generar o Modificar Código
- Respetar las convenciones de nombres y rutas ya presentes en el módulo y CRUD intervenido.
- Usar siempre un `FormModel` en `formModels/` para validar entradas AJAX antes de invocar al `Service`, en lugar de validar arreglos crudos de `$_POST` en el controlador o servicio.
- No escribir SQL directo cuando la consulta pueda resolverse mediante relaciones de `ActiveRecord` o `ActiveQuery`.
- No mezclar configuración de DataTables ni Select2 dentro del JS principal del CRUD: DataTables en `dt-declaration.js`, Select2 en `s2-declaration.js`.
- La validación con `jquery-validation` debe vivir en el JS principal del CRUD (junto a los handlers AJAX de los botones), no en un archivo separado.
- Si el formulario usa Select2: crear `s2-declaration.js`; reutilizar `populateS2*` de `common_Functions.js` o agregar ahí la función de llenado faltante.
- Replicar el CSS/estilo del CRUD base `Da` en listado, cards, modal y componentes relacionados; no introducir estilos incompatibles con esa línea visual.
- No introducir cambios no solicitados en archivos ajenos al alcance de la tarea.