<?php
/* @var $content string */

use app\modules\Planificacion\common\helpers\MenuPermisoHelper;
use yii\helpers\Html;
use yii\helpers\Inflector;
use yii\widgets\Breadcrumbs;

$moduloActual = Yii::$app->controller->module->id ?? '';
$permisosPantalla = ['ver' => true, 'guardar' => true, 'editar' => true, 'eliminar' => true, 'reporte' => true];
if (!Yii::$app->user->isGuest && in_array($moduloActual, ['Planificacion', 'GestionUsuarios'], true)) {
    $permisosPantalla = MenuPermisoHelper::banderasPagina();
}

/* ==========================================
   CONFIGURACIÓN DINÁMICA DESDE VISTAS
========================================== */

$title = !is_null($this->title)
    ? $this->title
    : Inflector::camelize($this->context->id);

$subtitle = $this->params['subtitle']
    ?? 'Panel administrativo del sistema';

$icon = $this->params['icon']
    ?? 'fas fa-chart-line';

$iconColor = $this->params['iconColor']
    ?? 'primary';

$actions = $this->params['actions']
    ?? '';
?>

<div class="content-wrapper content-wrapper-pro">
    <?= $this->render('partials/_module_menu') ?>
    <!-- HEADER -->
    <section class="content-header pt-1 pb-2">

        <div class="container-fluid">

            <div class="card header-card border-0 shadow-sm mb-3">

                <div class="card-body px-3 py-1">

                    <div class="row align-items-center">

                        <!-- IZQUIERDA -->
                        <div class="col-lg-7 col-md-6">

                            <div class="d-flex align-items-center flex-wrap">

                                <?php if ($icon): ?>
                                    <div class="page-icon bg-<?= $iconColor ?> mr-3">
                                        <i class="<?= $icon ?>"></i>
                                    </div>
                                <?php endif; ?>


                                <div>

                                    <h1 class="m-0 page-title">
                                        <?= Html::encode($title) ?>
                                    </h1>

                                    <div class="page-subtitle">
                                        <?= Html::encode($subtitle) ?>
                                    </div>

                                </div>

                            </div>

                        </div>

                        <!-- DERECHA -->
                        <div class="col-lg-5 col-md-6 text-md-right mt-3 mt-md-0">


                            <?php
                            try {
                                echo Breadcrumbs::widget([
                                    'encodeLabels' => false,
                                    'homeLink' => [
                                        'label' => '<i class="fas fa-home text-primary">Home</i>',
                                        'url' => Yii::$app->homeUrl
                                    ],
                                    'links' => $this->params['breadcrumbs'] ?? [],
                                    'options' => [
                                        'class' =>
                                            'breadcrumb justify-content-md-end justify-content-start mb-0'
                                    ]
                                ]);
                            } catch (Throwable $e) {
                            }
                            ?>

                            <?php if ($actions): ?>
                                <div class="mb-2 breadcrumb-actions">
                                    <?= $actions ?>
                                </div>
                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>

    <!-- CONTENIDO -->
    <section class="content pb-4">

        <div class="container-fluid">

            <?= $content ?>

        </div>

    </section>

</div>
<script>
    window.permisosPantalla = <?= json_encode($permisosPantalla, JSON_UNESCAPED_UNICODE) ?>;
    (function () {
        function aplicarPermisosPantalla() {
            var p = window.permisosPantalla || {};
            if (p.guardar === false) {
                document.querySelectorAll('[id^="btnNuevo"], .modal-footer .btn-modal-continue, .modal-footer .btn-modal-save, #btnGuardar, #btnGuardarContinuar').forEach(function (el) {
                    el.style.display = 'none';
                });
            }
            if (p.editar === false) {
                document.querySelectorAll('.btn-action-new.edit').forEach(function (el) {
                    el.style.display = 'none';
                });
            }
            if (p.eliminar === false) {
                document.querySelectorAll('.btn-action-new.delete').forEach(function (el) {
                    el.style.display = 'none';
                });
            }
            if (p.reporte === false) {
                document.querySelectorAll('#btnReportePdf, [id^="btnReporte"]').forEach(function (el) {
                    el.style.display = 'none';
                });
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', aplicarPermisosPantalla);
        } else {
            aplicarPermisosPantalla();
        }
        document.addEventListener('draw.dt', aplicarPermisosPantalla);
        if (window.jQuery) {
            window.jQuery(document).on('draw.dt shown.bs.modal', aplicarPermisosPantalla);
        }
    })();
</script>