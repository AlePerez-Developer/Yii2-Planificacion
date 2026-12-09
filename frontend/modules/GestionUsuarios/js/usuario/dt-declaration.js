let dt_usuario

function usuarioEsVigente(codigo) {
    return codigo === ESTADO_VIGENTE
}

function usuarioEstadoMeta(codigo) {
    const vigente = usuarioEsVigente(codigo)
    return {
        codigo: vigente ? ESTADO_VIGENTE : ESTADO_CADUCO,
        clase: vigente ? 'vigente' : 'cancelada',
        texto: vigente ? 'Vigente' : 'Caduco',
        colorAvatar: vigente ? '#10b981' : '#f43f5e'
    }
}

function numerarFilasUsuario(api) {
    if (!api) return
    const start = parseInt(api.page.info().start, 10) || 0
    api.column(0, {page: 'current', search: 'applied', order: 'applied'}).nodes().each(function (cell, i) {
        $(cell).find('.row-num').text(start + i + 1)
    })
}

function actualizarContadoresUsuario() {
    if (typeof dt_usuario === 'undefined' || !dt_usuario) return
    let total = 0, vigentes = 0, caducos = 0
    dt_usuario.rows({search: 'none'}).data().each(function (row) {
        total++
        if (usuarioEsVigente(row.CodigoEstado)) vigentes++
        else if (row.CodigoEstado === ESTADO_CADUCO) caducos++
    })
    $('#usuarioSubtitleTotal').text(total + ' usuarios registrados')
    $('#usuarioCountVigentes').text(vigentes)
    $('#usuarioCountCaducos').text(caducos)
}

function mostrarCargaTablaUsuario() {
    $('#dticTableContainer').hide()
    $('#dticTableLoading').show()
}

function ocultarCargaTablaUsuario() {
    $('#dticTableLoading').hide()
    $('#dticTableContainer').fadeIn(250)
}

function usuarioIniciales(texto) {
    if (!texto) return 'US'
    const palabras = texto.trim().split(/\s+/).slice(0, 2)
    return palabras.map(function (p) { return p.charAt(0) }).join('').toUpperCase()
}

function cerrarMenusEstadoUsuario(excepto) {
    $('.estado-wrap').not(excepto).removeClass('open')
}

function actualizarPaginacionUsuario(api) {
    const $paginacion = $('#usuarioPagination')
    if (!$paginacion.length || !api) return

    const info = api.page.info()
    const total = info.recordsDisplay
    const start = total === 0 ? 0 : info.start + 1
    const end = info.end
    const paginaActual = info.page
    const totalPaginas = info.pages

    if (total === 0) {
        $paginacion.find('.pagination-info').html('Mostrando <strong>0</strong> de <strong>0</strong> usuarios')
    } else {
        $paginacion.find('.pagination-info').html('Mostrando <strong>' + start + '–' + end + '</strong> de <strong>' + total + '</strong> usuarios')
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

function renderEstadoDropdownUsuario(codigoActual) {
    const actual = usuarioEstadoMeta(codigoActual)
    const vigente = usuarioEstadoMeta(ESTADO_VIGENTE)
    const caduco = usuarioEstadoMeta(ESTADO_CADUCO)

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
    dt_usuario = $("#tablaListaUsuarios").DataTable({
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
            emptyTable: 'No hay usuarios registrados',
            zeroRecords: 'No se encontraron coincidencias'
        },
        order: [[1, 'asc']],
        initComplete: function () {
            ocultarCargaTablaUsuario()
            actualizarContadoresUsuario()
            numerarFilasUsuario(this.api())
            actualizarPaginacionUsuario(this.api())
            if (typeof initUsuarioListadoFiltros === 'function') {
                initUsuarioListadoFiltros()
            }
        },
        drawCallback: function () {
            numerarFilasUsuario(this.api())
            actualizarContadoresUsuario()
            actualizarPaginacionUsuario(this.api())
        },
        ajax: {
            method: "POST",
            dataType: "json",
            url: "index.php?r=GestionUsuarios/usuario/listar-todo",
            dataSrc: "data"
        },
        columns: [
            {
                data: null,
                orderable: false,
                searchable: false,
                render: function (data, type, row) {
                    if (type !== 'display') return row['CodigoUsuario']
                    const estado = usuarioEstadoMeta(row['CodigoEstado'])
                    const titulo = row['Nick'] || row['CodigoUsuario']
                    const personaTxt = row['NombrePersona'] ? ` · ${row['NombrePersona']}` : ''
                    const accesoTxt = row['UltimoAcceso'] ? ` · Último acceso: ${row['UltimoAcceso']}` : ''

                    return `
                        <div class="card-row">
                            <span class="row-num"></span>
                            <div class="patient">
                                <div class="avatar" style="background:${estado.colorAvatar}">${usuarioIniciales(titulo)}</div>
                                <div>
                                    <p class="patient-name">${titulo} <span class="code-badge">${row['CodigoUsuario']}</span></p>
                                    <p class="patient-meta">Persona: ${row['IdPersona']}${personaTxt}${accesoTxt}</p>
                                </div>
                            </div>
                            <div>${renderEstadoDropdownUsuario(row['CodigoEstado'])}</div>
                            <div class="actions">
                                <button type="button" class="btn-action-new edit">✏ Editar</button>
                                <button type="button" class="btn-action-new delete">🗑 Eliminar</button>
                            </div>
                        </div>
                    `
                }
            },
            {data: 'CodigoUsuario', visible: false},
            {data: 'Nick', visible: false},
            {data: 'IdPersona', visible: false},
            {data: 'CodigoEstado', visible: false},
            {data: 'IdUsuario', visible: false, searchable: false}
        ]
    })

    $(document).on("click", "#refreshTable", function () {
        const btn = $(this)
        btn.prop('disabled', true)
        mostrarCargaTablaUsuario()
        dt_usuario.ajax.reload(function () {
            actualizarContadoresUsuario()
            ocultarCargaTablaUsuario()
            btn.prop('disabled', false)
        }, false)
    })

    $(document).on('click', function () {
        cerrarMenusEstadoUsuario()
    })
})
