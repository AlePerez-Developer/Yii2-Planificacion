let dt_catUnidad

function catUnidadEsVigente(codigo) {
    return codigo === ESTADO_VIGENTE
}

function catUnidadEstadoMeta(codigo) {
    const vigente = catUnidadEsVigente(codigo)
    return {
        codigo: vigente ? ESTADO_VIGENTE : ESTADO_CADUCO,
        clase: vigente ? 'vigente' : 'cancelada',
        texto: vigente ? 'Vigente' : 'Caduco',
        colorAvatar: vigente ? '#10b981' : '#f43f5e'
    }
}

function catUnidadTexto(valor) {
    return $('<div>').text(valor == null ? '' : String(valor)).html()
}

function numerarFilasCatUnidad(api) {
    if (!api) {
        return
    }
    const start = parseInt(api.page.info().start, 10) || 0
    api.column(0, {page: 'current', search: 'applied', order: 'applied'}).nodes().each(function (cell, i) {
        $(cell).find('.row-num').text(start + i + 1)
    })
}

function actualizarContadoresCatUnidad() {
    if (typeof dt_catUnidad === 'undefined' || !dt_catUnidad) {
        return
    }

    let total = 0
    let vigentes = 0
    let caducos = 0

    dt_catUnidad.rows({search: 'none'}).data().each(function (row) {
        total++
        if (catUnidadEsVigente(row.CodigoEstado)) {
            vigentes++
        } else if (row.CodigoEstado === ESTADO_CADUCO) {
            caducos++
        }
    })

    $('#catUnidadSubtitleTotal').text(total + ' unidades registradas')
    $('#catUnidadCountVigentes').text(vigentes)
    $('#catUnidadCountCaducos').text(caducos)
}

function mostrarCargaTablaCatUnidad() {
    $('#dticTableContainer').hide()
    $('#dticTableLoading').show()
}

function ocultarCargaTablaCatUnidad() {
    $('#dticTableLoading').hide()
    $('#dticTableContainer').fadeIn(250)
}

function catUnidadIniciales(descripcion) {
    if (!descripcion) {
        return 'UI'
    }
    const palabras = String(descripcion).trim().split(/\s+/).slice(0, 2)
    return palabras.map(function (p) {
        return p.charAt(0)
    }).join('').toUpperCase()
}

function cerrarMenusEstadoCatUnidad(excepto) {
    $('.estado-wrap').not(excepto).removeClass('open')
}

function rangoPaginasVisibleCatUnidad(paginaActual, totalPaginas, ventana) {
    const size = ventana || 5
    if (totalPaginas <= 0) {
        return {desde: 0, hasta: -1}
    }
    if (totalPaginas <= size) {
        return {desde: 0, hasta: totalPaginas - 1}
    }
    const hasta = Math.min(totalPaginas - 1, Math.max(paginaActual, size - 1))
    const desde = Math.max(0, hasta - size + 1)
    return {desde: desde, hasta: hasta}
}

function actualizarPaginacionCatUnidad(api) {
    const $paginacion = $('#catUnidadPagination')
    if (!$paginacion.length || !api) {
        return
    }

    const info = api.page.info()
    const total = info.recordsDisplay
    const start = total === 0 ? 0 : info.start + 1
    const end = info.end
    const paginaActual = info.page
    const totalPaginas = info.pages
    const rango = rangoPaginasVisibleCatUnidad(paginaActual, totalPaginas, 5)

    if (total === 0) {
        $paginacion.find('.pagination-info').html('Mostrando <strong>0</strong> de <strong>0</strong> unidades')
    } else {
        $paginacion.find('.pagination-info').html(
            'Mostrando <strong>' + start + '–' + end + '</strong> de <strong>' + total + '</strong> unidades'
        )
    }

    const $nav = $paginacion.find('.pagination-nav').empty()

    const $btnAnterior = $('<button type="button" class="page-btn">‹ Anterior</button>')
    if (paginaActual <= 0 || totalPaginas === 0) {
        $btnAnterior.prop('disabled', true)
    } else {
        $btnAnterior.on('click', function () {
            api.page('previous').draw('page')
        })
    }
    $nav.append($btnAnterior)

    for (let i = rango.desde; i <= rango.hasta; i++) {
        const $btnPagina = $('<button type="button" class="page-btn"></button>').text(i + 1)
        if (i === paginaActual) {
            $btnPagina.addClass('current')
        } else {
            $btnPagina.on('click', (function (pageIndex) {
                return function () {
                    api.page(pageIndex).draw('page')
                }
            })(i))
        }
        $nav.append($btnPagina)
    }

    const $btnSiguiente = $('<button type="button" class="page-btn">Siguiente ›</button>')
    if (paginaActual >= totalPaginas - 1 || totalPaginas === 0) {
        $btnSiguiente.prop('disabled', true)
    } else {
        $btnSiguiente.on('click', function () {
            api.page('next').draw('page')
        })
    }
    $nav.append($btnSiguiente)
}

function renderEstadoDropdownCatUnidad(codigoActual) {
    const actual = catUnidadEstadoMeta(codigoActual)
    const vigente = catUnidadEstadoMeta(ESTADO_VIGENTE)
    const caduco = catUnidadEstadoMeta(ESTADO_CADUCO)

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
    dt_catUnidad = $('#tablaListaCatUnidades').DataTable({
        layout: {
            topStart: null,
            topEnd: null,
            bottomStart: null,
            bottomEnd: null,
            bottom: null
        },
        pageLength: 10,
        paging: true,
        info: false,
        language: {
            emptyTable: 'No hay unidades de indicador registradas',
            zeroRecords: 'No se encontraron coincidencias'
        },
        order: [[1, 'asc']],
        orderFixed: {
            pre: [[1, 'asc']]
        },
        initComplete: function () {
            ocultarCargaTablaCatUnidad()
            actualizarContadoresCatUnidad()
            numerarFilasCatUnidad(this.api())
            actualizarPaginacionCatUnidad(this.api())
            if (typeof initCatUnidadListadoFiltros === 'function') {
                initCatUnidadListadoFiltros()
            }
        },
        drawCallback: function () {
            numerarFilasCatUnidad(this.api())
            actualizarContadoresCatUnidad()
            actualizarPaginacionCatUnidad(this.api())
        },
        ajax: {
            method: 'POST',
            dataType: 'json',
            url: 'index.php?r=Planificacion/cat-unidades-indicadores/listar-todo',
            dataSrc: 'data'
        },
        columns: [
            {
                data: null,
                orderable: false,
                searchable: false,
                render: function (data, type, row) {
                    if (type !== 'display') {
                        return row.Descripcion
                    }

                    const estado = catUnidadEstadoMeta(row.CodigoEstado)
                    const desc = catUnidadTexto(row.Descripcion)

                    return `
                        <div class="card-row">
                            <span class="row-num"></span>
                            <div class="patient">
                                <div class="avatar" style="background:${estado.colorAvatar}">${catUnidadIniciales(row.Descripcion)}</div>
                                <div>
                                    <p class="patient-name">${desc}</p>
                                    <p class="patient-meta">Unidad de indicador</p>
                                </div>
                            </div>
                            <div>${renderEstadoDropdownCatUnidad(row.CodigoEstado)}</div>
                            <div class="actions">
                                <button type="button" class="btn-action-new edit">✏ Editar</button>
                                <button type="button" class="btn-action-new delete">🗑 Eliminar</button>
                            </div>
                        </div>
                    `
                }
            },
            {data: 'Descripcion', visible: false},
            {data: 'CodigoEstado', visible: false},
            {data: 'IdUnidadIndicador', visible: false, searchable: false}
        ]
    })

    $(document).on('click', '#refreshTable', function () {
        const btn = $(this)
        btn.prop('disabled', true)
        mostrarCargaTablaCatUnidad()
        dt_catUnidad.ajax.reload(function () {
            actualizarContadoresCatUnidad()
            ocultarCargaTablaCatUnidad()
            btn.prop('disabled', false)
        }, false)
    })

    $(document).on('click', function () {
        cerrarMenusEstadoCatUnidad()
    })
})
