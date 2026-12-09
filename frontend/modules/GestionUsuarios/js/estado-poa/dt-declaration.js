let dt_estado_poa

function estadoPoaEsVigente(codigo) {
    return codigo === ESTADO_VIGENTE
}

function estadoPoaEstadoMeta(codigo) {
    const vigente = estadoPoaEsVigente(codigo)
    return {
        codigo: vigente ? ESTADO_VIGENTE : ESTADO_CADUCO,
        clase: vigente ? 'vigente' : 'cancelada',
        texto: vigente ? 'Vigente' : 'Caduco',
        colorAvatar: vigente ? '#10b981' : '#f43f5e'
    }
}

function numerarFilasEstadoPoa(api) {
    if (!api) return
    const start = parseInt(api.page.info().start, 10) || 0
    api.column(0, {page: 'current', search: 'applied', order: 'applied'}).nodes().each(function (cell, i) {
        $(cell).find('.row-num').text(start + i + 1)
    })
}

function actualizarContadoresEstadoPoa() {
    if (typeof dt_estado_poa === 'undefined' || !dt_estado_poa) return
    let total = 0, vigentes = 0, caducos = 0
    dt_estado_poa.rows({search: 'none'}).data().each(function (row) {
        total++
        if (estadoPoaEsVigente(row.CodigoEstado)) vigentes++
        else if (row.CodigoEstado === ESTADO_CADUCO) caducos++
    })
    $('#estadoPoaSubtitleTotal').text(total + ' estados POA registrados')
    $('#estadoPoaCountVigentes').text(vigentes)
    $('#estadoPoaCountCaducos').text(caducos)
}

function mostrarCargaTablaEstadoPoa() {
    $('#dticTableContainer').hide()
    $('#dticTableLoading').show()
}

function ocultarCargaTablaEstadoPoa() {
    $('#dticTableLoading').hide()
    $('#dticTableContainer').fadeIn(250)
}

function cerrarMenusEstadoPoa(excepto) {
    $('.estado-wrap').not(excepto).removeClass('open')
}

function actualizarPaginacionEstadoPoa(api) {
    const $paginacion = $('#estadoPoaPagination')
    if (!$paginacion.length || !api) return

    const info = api.page.info()
    const total = info.recordsDisplay
    const start = total === 0 ? 0 : info.start + 1
    const end = info.end
    const paginaActual = info.page
    const totalPaginas = info.pages

    if (total === 0) {
        $paginacion.find('.pagination-info').html('Mostrando <strong>0</strong> de <strong>0</strong> estados POA')
    } else {
        $paginacion.find('.pagination-info').html('Mostrando <strong>' + start + '–' + end + '</strong> de <strong>' + total + '</strong> estados POA')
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

function renderEstadoDropdownEstadoPoa(codigoActual) {
    const actual = estadoPoaEstadoMeta(codigoActual)
    const vigente = estadoPoaEstadoMeta(ESTADO_VIGENTE)
    const caduco = estadoPoaEstadoMeta(ESTADO_CADUCO)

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
    dt_estado_poa = $("#tablaListaEstadosPoa").DataTable({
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
            emptyTable: 'No hay estados POA registrados',
            zeroRecords: 'No se encontraron coincidencias'
        },
        order: [[1, 'asc']],
        initComplete: function () {
            ocultarCargaTablaEstadoPoa()
            actualizarContadoresEstadoPoa()
            numerarFilasEstadoPoa(this.api())
            actualizarPaginacionEstadoPoa(this.api())
            if (typeof initEstadoPoaListadoFiltros === 'function') {
                initEstadoPoaListadoFiltros()
            }
        },
        drawCallback: function () {
            numerarFilasEstadoPoa(this.api())
            actualizarContadoresEstadoPoa()
            actualizarPaginacionEstadoPoa(this.api())
        },
        ajax: {
            method: "POST",
            dataType: "json",
            url: "index.php?r=GestionUsuarios/estado-poa/listar-todo",
            dataSrc: "data"
        },
        columns: [
            {
                data: null,
                orderable: false,
                searchable: false,
                render: function (data, type, row) {
                    if (type !== 'display') return row['Descripcion']
                    const estado = estadoPoaEstadoMeta(row['CodigoEstado'])
                    const badgePred = (row['EtapaPredeterminada'] === 1 || row['EtapaPredeterminada'] === '1' || row['EtapaPredeterminada'] === true)
                        ? ' <span class="code-badge" title="Etapa predeterminada">Predeterminada</span>'
                        : ''

                    return `
                        <div class="card-row">
                            <span class="row-num"></span>
                            <div class="patient">
                                <div class="avatar" style="background:${estado.colorAvatar}">${(row['Codigo'] || 'EP').substring(0, 2).toUpperCase()}</div>
                                <div>
                                    <p class="patient-name">${row['Descripcion']} <span class="code-badge">${row['Codigo']}</span>${badgePred}</p>
                                    <p class="patient-meta">Orden: ${row['Orden']}</p>
                                </div>
                            </div>
                            <div>${renderEstadoDropdownEstadoPoa(row['CodigoEstado'])}</div>
                            <div class="actions">
                                <button type="button" class="btn-action-new edit">✏ Editar</button>
                                <button type="button" class="btn-action-new delete">🗑 Eliminar</button>
                            </div>
                        </div>
                    `
                }
            },
            {data: 'Orden', visible: false},
            {data: 'Codigo', visible: false},
            {data: 'Descripcion', visible: false},
            {data: 'CodigoEstado', visible: false},
            {data: 'IdEstadoPoa', visible: false, searchable: false}
        ]
    })

    $(document).on("click", "#refreshTable", function () {
        const btn = $(this)
        btn.prop('disabled', true)
        mostrarCargaTablaEstadoPoa()
        dt_estado_poa.ajax.reload(function () {
            actualizarContadoresEstadoPoa()
            ocultarCargaTablaEstadoPoa()
            btn.prop('disabled', false)
        }, false)
    })

    $(document).on('click', function () {
        cerrarMenusEstadoPoa()
    })
})
