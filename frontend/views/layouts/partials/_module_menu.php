<?php

/** @var \yii\web\View $this */

$modulo = Yii::$app->userContext->moduloActivo();
$controllerModule = Yii::$app->controller?->module;
$moduleIdActual = ($controllerModule && $controllerModule->id !== Yii::$app->id)
    ? $controllerModule->id
    : '';

$moduleId = $moduleIdActual;

if ($moduleId === '' && $modulo) {
    $candidatos = array_filter([
        trim((string)$modulo->RoutePrefix),
        trim((string)$modulo->Codigo),
        explode('/', ltrim(trim((string)$modulo->DashboardRoute), '/'))[0] ?? '',
    ]);

    $registrados = array_keys(Yii::$app->modules);
    foreach ($candidatos as $candidato) {
        foreach ($registrados as $regId) {
            if (strcasecmp($candidato, (string)$regId) === 0) {
                $moduleId = (string)$regId;
                break 2;
            }
        }
    }
}

if ($moduleId === '') {
    return;
}

$menuViewAlias = "@app/modules/{$moduleId}/views/layouts/_menu.php";
$menuViewPath = Yii::getAlias($menuViewAlias, false);
if (!$menuViewPath || !is_file($menuViewPath)) {
    return;
}

$menuHtml = trim($this->renderFile($menuViewPath));
if ($menuHtml === '') {
    return;
}
?>

<nav class="module-navbar" id="moduleNavbar">
    <?= $menuHtml ?>
</nav>

<style>
    .module-navbar {
        position: sticky;
        top: var(--main-header-height, 57px);
        z-index: 1020;
        background: #ffffff;
        border-bottom: 1px solid #dee2e6;
        padding: 10px 20px;
        display: flex;
        gap: 20px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06);
    }

    .module-navbar a {
        color: #495057;
        text-decoration: none;
        font-weight: 500;
    }

    .module-navbar a:hover {
        color: #007bff;
    }

    .form-navigation {
        width: 100%;
        background: #ffffff;
        border-radius: 10px;
        padding: 5px;
        box-shadow: 0 3px 10px rgba(0, 0, 0, .10);
    }

    /*======================
        FILA MENUS
    =======================*/

    .menu-row {
        display: flex;
        justify-content: flex-start;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 15px;
    }

    .menu-row-only {
        margin-bottom: 0;
    }

    .dropdown {
        position: relative;
    }

    .dropbtn {
        min-width: 200px;
        padding: 5px 9px;
        background: #0d6efd;
        color: white;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 13px;
        transition: .25s;
    }

    .dropbtn:hover {
        background: #0b5ed7;
    }

    .dropdown-content {
        display: none;
        position: absolute;
        top: 100%;
        left: 0;
        width: 100%;
        background: white;
        border-radius: 6px;
        box-shadow: 0 6px 18px rgba(0, 0, 0, .15);
        overflow: visible;
        z-index: 1025;
        font-size: 13px;
    }

    .dropdown-content a {
        display: block;
        padding: 12px;
        text-decoration: none;
        color: #444;
        transition: .2s;
    }

    .dropdown-content a:hover {
        background: #f2f2f2;
        color: #0d6efd;
    }

    .dropdown:hover .dropdown-content {
        display: block;
    }

    /*======================
        FORMULARIOS
    =======================*/

    .forms-row {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        justify-content: center;
    }

    .forms-row a {
        text-decoration: none;
        background: #f4f6f9;
        color: #444;
        padding: 8px 16px;
        border-radius: 20px;
        border: 1px solid #dcdcdc;
        transition: .25s;
        font-size: 13px;
    }

    .forms-row a:hover {
        background: #0d6efd;
        color: white;
        border-color: #0d6efd;
    }

    .form-dropbtn {
        background: #f4f6f9;
        color: #444;
        padding: 8px 16px;
        border-radius: 20px;
        border: 1px solid #dcdcdc;
        cursor: pointer;
        font-size: 13px;
        transition: .25s;
    }

    .form-dropbtn:hover {
        background: #0d6efd;
        color: white;
        border-color: #0d6efd;
    }

    .form-dropdown .dropdown-content {
        width: 180px;
    }

    .forms-row .form-dropdown .dropdown-content a {
        display: block;
        background: #fff;
        color: #444;
        padding: 10px 12px;
        border: 0;
        border-radius: 0;
    }

    .forms-row .form-dropdown .dropdown-content a:hover {
        background: #f2f2f2;
        color: #0d6efd;
    }

    .dropdown-divider {
        height: 1px;
        background: #dcdcdc;
        margin: 6px 0;
    }

    /* =========================
       SUBMENU
    ========================= */

    .submenu {
        position: relative;
    }

    .submenu-btn {
        display: flex !important;
        justify-content: space-between;
        align-items: center;
    }

    .submenu-content {
        display: none;
        position: absolute;
        left: 100%;
        top: 0;
        width: 220px;
        background: white;
        border-radius: 6px;
        box-shadow: 0 6px 18px rgba(0, 0, 0, .15);
        z-index: 1030;
    }

    .submenu:hover > .submenu-content {
        display: block;
    }

    .submenu-content a {
        display: block;
        padding: 12px;
        text-decoration: none;
        color: #444;
    }

    .submenu-content a:hover {
        background: #f2f2f2;
        color: #0d6efd;
    }
</style>

<script>
    (function () {
        function syncMainHeaderHeight() {
            var header = document.querySelector('.main-header.navbar');
            if (!header) {
                return;
            }
            var h = Math.ceil(header.getBoundingClientRect().height);
            if (h > 0) {
                document.documentElement.style.setProperty('--main-header-height', h + 'px');
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', syncMainHeaderHeight);
        } else {
            syncMainHeaderHeight();
        }
        window.addEventListener('load', syncMainHeaderHeight);
        window.addEventListener('resize', syncMainHeaderHeight);

        if (typeof ResizeObserver !== 'undefined') {
            var headerEl = document.querySelector('.main-header.navbar');
            if (headerEl) {
                new ResizeObserver(syncMainHeaderHeight).observe(headerEl);
            }
        }
    })();
</script>
