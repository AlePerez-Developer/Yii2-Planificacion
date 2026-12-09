let dt_rol

function rolEsVigente(codigo) {
    return codigo === ESTADO_VIGENTE
}

function rolEstadoMeta(codigo) {
    const vigente = rolEsVigente(codigo)
    return {
        codigo: vigente ? ESTADO_VIGENTE : ESTADO_CADUCO,
        clase: vigente ? 'vigente' : 'cancelada',
        texto: vigente ? 'Vigente' : 'Caduco',
        colorAvatar: vigente ? '#10b981' : '#f43f5e'
    }
}

function numerarFilasRol(api) {
    if (!api) return
    const start = parseInt(api.page.info().start, 10) || 0
    api.column(0, {page: 'current', search: 'applied', order: 'applied'}).nodes().each(function (cell, i) {
        $(cell).find('.row-num').text(start + i + 1)
    })
}

function actualizarContadoresRol() {
    if (typeof dt_rol === 'undefined' || !dt_rol) return
    let total = 0, vigentes = 0, caducos = 0
    dt_rol.rows({search: 'none'}).data().each(function (row) {
        total++
        if (rolEsVigente(row.CodigoEstado)) vigentes++
        else if (row.CodigoEstado === ESTADO_CADUCO) caducos++
    })
    $('#rolSubtitleTotal').text(total + ' roles registrados')
    $('#rolCountVigentes').text(vigentes)
    $('#rolCountCaducos').text(caducos)
}

function mostrarCargaTablaRol() {
    $('#dticTableContainer').hide()
    $('#dticTableLoading').show()
}

function ocultarCargaTablaRol() {
    $('#dticTableLoading').hide()
    $('#dticTableContainer').fadeIn(250)
}

function rolIniciales(texto) {
    if (!texto) return 'RL'
    return texto.trim().split(/\s+/).slice(0, 2).map(function (p) { return p.charAt(0) }).join('').toUpperCase()
}

function cerrarMenusEstadoRol(excepto) {
    $('.estado-wrap').not(excepto).removeClass('open')
}

function actualizarPaginacionRol(api) {
    const $paginacion = $('#rolPagination')
    if (!$paginacion.length || !api) return

    const info = api.page.info()
    const total = info.recordsDisplay
    const start = total === 0 ? 0 : info.start + 1
    const end = info.end
    const paginaActual = info.page
    const totalPaginas = info.pages

    if (total === 0) {
        $paginacion.find('.pagination-info').html('Mostrando <strong>0</strong> de <strong>0</strong> roles')
    } else {
        $paginacion.find('.pagination-info').html('Mostrando <strong>' + start + '–' + end + '</strong> de <strong>' + total + '</strong> roles')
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

function renderEstadoDropdownRol(codigoActual) {
    const actual = rolEstadoMeta(codigoActual)
    const vigente = rolEstadoMeta(ESTADO_VIGENTE)
    const caduco = rolEstadoMeta(ESTADO_CADUCO)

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
    dt_rol = $("#tablaListaRoles").DataTable({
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
            emptyTable: 'No hay roles registrados',
            zeroRecords: 'No se encontraron coincidencias'
        },
        order: [[1, 'asc']],
        initComplete: function () {
            ocultarCargaTablaRol()
            actualizarContadoresRol()
            numerarFilasRol(this.api())
            actualizarPaginacionRol(this.api())
            if (typeof initRolListadoFiltros === 'function') {
                initRolListadoFiltros()
            }
        },
        drawCallback: function () {
            numerarFilasRol(this.api())
            actualizarContadoresRol()
            actualizarPaginacionRol(this.api())
        },
        ajax: {
            method: "POST",
            dataType: "json",
            url: "index.php?r=GestionUsuarios/rol/listar-todo",
            dataSrc: "data"
        },
        columns: [
            {
                data: null,
                orderable: false,
                searchable: false,
                render: function (data, type, row) {
                    if (type !== 'display') return row['Rol']
                    const estado = rolEstadoMeta(row['CodigoEstado'])
                    return `
                        <div class="card-row">
                            <span class="row-num"></span>
                            <div class="patient">
                                <div class="avatar" style="background:${estado.colorAvatar}">${rolIniciales(row['Rol'])}</div>
                                <div>
                                    <p class="patient-name">${row['Rol']}</p>
                                    <p class="patient-meta">Rol de seguridad</p>
                                </div>
                            </div>
                            <div>${renderEstadoDropdownRol(row['CodigoEstado'])}</div>
                            <div class="actions">
                                <button type="button" class="btn-action-new edit">✏ Editar</button>
                                <button type="button" class="btn-action-new delete">🗑 Eliminar</button>
                            </div>
                        </div>
                    `
                }
            },
            {data: 'Rol', visible: false},
            {data: 'CodigoEstado', visible: false},
            {data: 'IdRol', visible: false, searchable: false}
        ]
    })

    $(document).on("click", "#refreshTable", function () {
        const btn = $(this)
        btn.prop('disabled', true)
        mostrarCargaTablaRol()
        dt_rol.ajax.reload(function () {
            actualizarContadoresRol()
            ocultarCargaTablaRol()
            btn.prop('disabled', false)
        }, false)
    })

    $(document).on('click', function () {
        cerrarMenusEstadoRol()
    })
})
