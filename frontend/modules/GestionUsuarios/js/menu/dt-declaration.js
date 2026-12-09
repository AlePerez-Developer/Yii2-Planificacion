let dt_menu

function menuEsVigente(codigo) {
    return codigo === ESTADO_VIGENTE
}

function menuEstadoMeta(codigo) {
    const vigente = menuEsVigente(codigo)
    return {
        codigo: vigente ? ESTADO_VIGENTE : ESTADO_CADUCO,
        clase: vigente ? 'vigente' : 'cancelada',
        texto: vigente ? 'Vigente' : 'Caduco',
        colorAvatar: vigente ? '#10b981' : '#f43f5e'
    }
}

function numerarFilasMenu(api) {
    if (!api) return
    const start = parseInt(api.page.info().start, 10) || 0
    api.column(0, {page: 'current', search: 'applied', order: 'applied'}).nodes().each(function (cell, i) {
        $(cell).find('.row-num').text(start + i + 1)
    })
}

function actualizarContadoresMenu() {
    if (typeof dt_menu === 'undefined' || !dt_menu) return
    let total = 0, vigentes = 0, caducos = 0
    dt_menu.rows({search: 'none'}).data().each(function (row) {
        total++
        if (menuEsVigente(row.CodigoEstado)) vigentes++
        else if (row.CodigoEstado === ESTADO_CADUCO) caducos++
    })
    $('#menuSubtitleTotal').text(total + ' menús registrados')
    $('#menuCountVigentes').text(vigentes)
    $('#menuCountCaducos').text(caducos)
}

function mostrarCargaTablaMenu() {
    $('#dticTableContainer').hide()
    $('#dticTableLoading').show()
}

function ocultarCargaTablaMenu() {
    $('#dticTableLoading').hide()
    $('#dticTableContainer').fadeIn(250)
}

function cerrarMenusEstadoMenu(excepto) {
    $('.estado-wrap').not(excepto).removeClass('open')
}

function actualizarPaginacionMenu(api) {
    const $paginacion = $('#menuPagination')
    if (!$paginacion.length || !api) return

    const info = api.page.info()
    const total = info.recordsDisplay
    const start = total === 0 ? 0 : info.start + 1
    const end = info.end
    const paginaActual = info.page
    const totalPaginas = info.pages

    if (total === 0) {
        $paginacion.find('.pagination-info').html('Mostrando <strong>0</strong> de <strong>0</strong> menús')
    } else {
        $paginacion.find('.pagination-info').html('Mostrando <strong>' + start + '–' + end + '</strong> de <strong>' + total + '</strong> menús')
    }

    const $nav = $paginacion.find('.pagination-nav').empty()
    const $btnAnterior = $('<button type="button" class="page-btn">‹ Anterior</button>')
    if (paginaActual <= 0 || totalPaginas === 0) $btnAnterior.prop('disabled', true)
    else $btnAnterior.on('click', function () { api.page('previous').draw('page') })
    $nav.append($btnAnterior)

    const size = 5
    const hasta = totalPaginas <= size ? totalPaginas - 1 : Math.min(totalPaginas - 1, Math.max(paginaActual, size - 1))
    const desde = totalPaginas <= size ? 0 : Math.max(0, hasta - size + 1)

    for (let i = desde; i <= hasta; i++) {
        const $btnPagina = $('<button type="button" class="page-btn"></button>').text(i + 1)
        if (i === paginaActual) $btnPagina.addClass('current')
        else $btnPagina.on('click', (function (idx) { return function () { api.page(idx).draw('page') } })(i))
        $nav.append($btnPagina)
    }

    const $btnSiguiente = $('<button type="button" class="page-btn">Siguiente ›</button>')
    if (paginaActual >= totalPaginas - 1 || totalPaginas === 0) $btnSiguiente.prop('disabled', true)
    else $btnSiguiente.on('click', function () { api.page('next').draw('page') })
    $nav.append($btnSiguiente)
}

function renderEstadoDropdownMenu(codigoActual) {
    const actual = menuEstadoMeta(codigoActual)
    const vigente = menuEstadoMeta(ESTADO_VIGENTE)
    const caduco = menuEstadoMeta(ESTADO_CADUCO)

    function opcion(meta) {
        const activo = meta.codigo === actual.codigo
        return `
            <button type="button" class="estado-option ${meta.clase}${activo ? ' selected' : ''}" data-estado="${meta.codigo}">
                <span class="dot"></span>
                <span>${meta.texto}</span>
                ${activo ? '<span class="check">✓</span>' : ''}
            </button>
        `
    }

    return `
        <div class="estado-wrap">
            <button type="button" class="estado ${actual.clase} estado-trigger" data-estado="${actual.codigo}">
                <span class="dot"></span>${actual.texto}<span class="chevron">▾</span>
            </button>
            <div class="estado-menu">
                ${opcion(vigente)}
                ${opcion(caduco)}
            </div>
        </div>
    `
}

$(document).ready(function () {
    dt_menu = $("#tablaListaMenus").DataTable({
        layout: {
            topStart: null,
            topEnd: null,
            bottomStart: null,
            bottomEnd: null,
            bottom: null,
        },
        pageLength: 10,
        paging: true,
        info: false,
        language: {
            emptyTable: 'No hay menús registrados',
            zeroRecords: 'No se encontraron coincidencias'
        },
        order: [[1, 'asc'], [2, 'asc']],
        initComplete: function () {
            ocultarCargaTablaMenu()
            actualizarContadoresMenu()
            numerarFilasMenu(this.api())
            actualizarPaginacionMenu(this.api())
            if (typeof initMenuListadoFiltros === 'function') {
                initMenuListadoFiltros()
            }
        },
        drawCallback: function () {
            numerarFilasMenu(this.api())
            actualizarContadoresMenu()
            actualizarPaginacionMenu(this.api())
        },
        ajax: {
            method: "POST",
            dataType: "json",
            url: "index.php?r=GestionUsuarios/menu/listar-todo",
            dataSrc: "data"
        },
        columns: [
            {
                data: null,
                orderable: false,
                searchable: false,
                render: function (data, type, row) {
                    if (type !== 'display') return row['Nombre']
                    const color = row['ModuloColor'] || '#6366f1'
                    const icono = row['Icono'] || 'fas fa-bars'
                    const badgePermiso = row['CodigoPermiso'] ? ` <span class="code-badge">${row['CodigoPermiso']}</span>` : ''

                    return `
                        <div class="card-row">
                            <span class="row-num"></span>
                            <div class="patient">
                                <div class="avatar" style="background:${color}"><i class="${icono}"></i></div>
                                <div>
                                    <p class="patient-name">${row['Nombre']} <span class="code-badge">${row['ModuloNombre'] || 'Sin módulo'}</span>${badgePermiso}</p>
                                    <p class="patient-meta">Ruta: ${row['Ruta'] || 'Sin ruta definida'}</p>
                                </div>
                            </div>
                            <div>${renderEstadoDropdownMenu(row['CodigoEstado'])}</div>
                            <div class="actions">
                                <button type="button" class="btn-action-new edit">✏ Editar</button>
                                <button type="button" class="btn-action-new delete">🗑 Eliminar</button>
                            </div>
                        </div>
                    `
                }
            },
            {data: 'ModuloNombre', visible: false},
            {data: 'Nombre', visible: false},
            {data: 'CodigoEstado', visible: false},
            {data: 'IdMenu', visible: false, searchable: false}
        ]
    })

    $(document).on("click", "#refreshTable", function () {
        const btn = $(this)
        btn.prop('disabled', true)
        mostrarCargaTablaMenu()
        dt_menu.ajax.reload(function () {
            actualizarContadoresMenu()
            ocultarCargaTablaMenu()
            btn.prop('disabled', false)
        }, false)
    })

    $(document).on('click', function () {
        cerrarMenusEstadoMenu()
    })
})
