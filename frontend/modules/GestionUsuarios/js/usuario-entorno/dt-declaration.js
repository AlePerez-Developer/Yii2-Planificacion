let dt_entorno

function entornoEsVigente(codigo) {
    return codigo === ESTADO_VIGENTE
}

function entornoEstadoMeta(codigo) {
    const vigente = entornoEsVigente(codigo)
    return {
        codigo: vigente ? ESTADO_VIGENTE : ESTADO_CADUCO,
        clase: vigente ? 'vigente' : 'cancelada',
        texto: vigente ? 'Vigente' : 'Caduco',
        colorAvatar: vigente ? '#10b981' : '#f43f5e'
    }
}

function numerarFilasEntorno(api) {
    if (!api) return
    const start = parseInt(api.page.info().start, 10) || 0
    api.column(0, {page: 'current', search: 'applied', order: 'applied'}).nodes().each(function (cell, i) {
        $(cell).find('.row-num').text(start + i + 1)
    })
}

function actualizarContadoresEntorno() {
    if (typeof dt_entorno === 'undefined' || !dt_entorno) return
    let total = 0, vigentes = 0, caducos = 0
    dt_entorno.rows({search: 'none'}).data().each(function (row) {
        total++
        if (entornoEsVigente(row.CodigoEstado)) vigentes++
        else if (row.CodigoEstado === ESTADO_CADUCO) caducos++
    })
    $('#entornoSubtitleTotal').text(total + ' asignaciones registradas')
    $('#entornoCountVigentes').text(vigentes)
    $('#entornoCountCaducos').text(caducos)
}

function mostrarCargaTablaEntorno() {
    $('#dticTableContainer').hide()
    $('#dticTableLoading').show()
}

function ocultarCargaTablaEntorno() {
    $('#dticTableLoading').hide()
    $('#dticTableContainer').fadeIn(250)
}

function entornoIniciales(texto) {
    if (!texto) return 'US'
    return texto.trim().split(/\s+/).slice(0, 2).map(function (p) { return p.charAt(0) }).join('').toUpperCase()
}

function cerrarMenusEstadoEntorno(excepto) {
    $('.estado-wrap').not(excepto).removeClass('open')
}

function actualizarPaginacionEntorno(api) {
    const $paginacion = $('#entornoPagination')
    if (!$paginacion.length || !api) return

    const info = api.page.info()
    const total = info.recordsDisplay
    const start = total === 0 ? 0 : info.start + 1
    const end = info.end
    const paginaActual = info.page
    const totalPaginas = info.pages

    if (total === 0) {
        $paginacion.find('.pagination-info').html('Mostrando <strong>0</strong> de <strong>0</strong> asignaciones')
    } else {
        $paginacion.find('.pagination-info').html('Mostrando <strong>' + start + '–' + end + '</strong> de <strong>' + total + '</strong> asignaciones')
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

function renderEstadoDropdownEntorno(codigoActual) {
    const actual = entornoEstadoMeta(codigoActual)
    const vigente = entornoEstadoMeta(ESTADO_VIGENTE)
    const caduco = entornoEstadoMeta(ESTADO_CADUCO)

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
    dt_entorno = $("#tablaListaEntorno").DataTable({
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
            emptyTable: 'No hay permisos de entorno registrados',
            zeroRecords: 'No se encontraron coincidencias'
        },
        order: [[1, 'asc']],
        initComplete: function () {
            ocultarCargaTablaEntorno()
            actualizarContadoresEntorno()
            numerarFilasEntorno(this.api())
            actualizarPaginacionEntorno(this.api())
            if (typeof initEntornoListadoFiltros === 'function') {
                initEntornoListadoFiltros()
            }
        },
        drawCallback: function () {
            numerarFilasEntorno(this.api())
            actualizarContadoresEntorno()
            actualizarPaginacionEntorno(this.api())
        },
        ajax: {
            method: "POST",
            dataType: "json",
            url: "index.php?r=GestionUsuarios/usuario-entorno/listar-todo",
            dataSrc: "data"
        },
        columns: [
            {
                data: null,
                orderable: false,
                searchable: false,
                render: function (data, type, row) {
                    if (type !== 'display') return row['CodigoUsuario']
                    const estado = entornoEstadoMeta(row['CodigoEstado'])
                    const nombrePrincipal = row['NombrePersona'] || row['Nick'] || row['CodigoUsuario']
                    const nickTxt = row['Nick'] && row['NombrePersona'] ? ` · ${row['Nick']}` : ''

                    return `
                        <div class="card-row">
                            <span class="row-num"></span>
                            <div class="patient">
                                <div class="avatar" style="background:${estado.colorAvatar}">${entornoIniciales(nombrePrincipal)}</div>
                                <div>
                                    <p class="patient-name">${nombrePrincipal} <span class="code-badge">${row['CodigoUsuario']}</span></p>
                                    <p class="patient-meta">CI / Persona: ${row['IdPersona']}${nickTxt}</p>
                                    <div class="ue-chips">
                                        <span class="ue-chip ue-chip-modulo">📦 ${row['ModuloNombre']}</span>
                                        <span class="ue-chip ue-chip-gestion">📅 Gestión ${row['Gestion']}</span>
                                        <span class="ue-chip ue-chip-estado">🚩 ${row['EstadoPoaCodigo']}</span>
                                        <span class="ue-chip">🏢 ${row['UnidadCompuesta']}</span>
                                    </div>
                                </div>
                            </div>
                            <div>${renderEstadoDropdownEntorno(row['CodigoEstado'])}</div>
                            <div class="actions">
                                <button type="button" class="btn-action-new edit">✏ Editar</button>
                                <button type="button" class="btn-action-new delete">🗑 Eliminar</button>
                            </div>
                        </div>
                    `
                }
            },
            {data: 'CodigoUsuario', visible: false},
            {data: 'ModuloNombre', visible: false},
            {data: 'Gestion', visible: false},
            {data: 'CodigoEstado', visible: false},
            {data: 'IdRelacion', visible: false, searchable: false}
        ]
    })

    $(document).on("click", "#refreshTable", function () {
        const btn = $(this)
        btn.prop('disabled', true)
        mostrarCargaTablaEntorno()
        dt_entorno.ajax.reload(function () {
            actualizarContadoresEntorno()
            ocultarCargaTablaEntorno()
            btn.prop('disabled', false)
        }, false)
    })

    $(document).on('click', function () {
        cerrarMenusEstadoEntorno()
    })
})
