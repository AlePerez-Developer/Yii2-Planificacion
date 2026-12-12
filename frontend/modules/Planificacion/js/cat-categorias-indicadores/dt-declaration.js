let dt_catCategoria

function catCatEsVigente(codigo) {
    return codigo === ESTADO_VIGENTE
}

function catCatEstadoMeta(codigo) {
    const vigente = catCatEsVigente(codigo)
    return {
        codigo: vigente ? ESTADO_VIGENTE : ESTADO_CADUCO,
        clase: vigente ? 'vigente' : 'cancelada',
        texto: vigente ? 'Vigente' : 'Caduco',
        colorAvatar: vigente ? '#10b981' : '#f43f5e'
    }
}

function catCatTexto(valor) {
    return $('<div>').text(valor == null ? '' : String(valor)).html()
}

function numerarFilasCatCat(api) {
    if (!api) {
        return
    }
    const start = parseInt(api.page.info().start, 10) || 0
    api.column(0, {page: 'current', search: 'applied', order: 'applied'}).nodes().each(function (cell, i) {
        $(cell).find('.row-num').text(start + i + 1)
    })
}

function actualizarContadoresCatCat() {
    if (typeof dt_catCategoria === 'undefined' || !dt_catCategoria) {
        return
    }

    let total = 0
    let vigentes = 0
    let caducos = 0

    dt_catCategoria.rows({search: 'none'}).data().each(function (row) {
        total++
        if (catCatEsVigente(row.CodigoEstado)) {
            vigentes++
        } else if (row.CodigoEstado === ESTADO_CADUCO) {
            caducos++
        }
    })

    $('#catCatSubtitleTotal').text(total + ' categorías registradas')
    $('#catCatCountVigentes').text(vigentes)
    $('#catCatCountCaducos').text(caducos)
}

function mostrarCargaTablaCatCat() {
    $('#dticTableContainer').hide()
    $('#dticTableLoading').show()
}

function ocultarCargaTablaCatCat() {
    $('#dticTableLoading').hide()
    $('#dticTableContainer').fadeIn(250)
}

function catCatIniciales(descripcion) {
    if (!descripcion) {
        return 'CI'
    }
    const palabras = String(descripcion).trim().split(/\s+/).slice(0, 2)
    return palabras.map(function (p) {
        return p.charAt(0)
    }).join('').toUpperCase()
}

function cerrarMenusEstadoCatCat(excepto) {
    $('.estado-wrap').not(excepto).removeClass('open')
}

function rangoPaginasVisibleCatCat(paginaActual, totalPaginas, ventana) {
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

function actualizarPaginacionCatCat(api) {
    const $paginacion = $('#catCatPagination')
    if (!$paginacion.length || !api) {
        return
    }

    const info = api.page.info()
    const total = info.recordsDisplay
    const start = total === 0 ? 0 : info.start + 1
    const end = info.end
    const paginaActual = info.page
    const totalPaginas = info.pages
    const rango = rangoPaginasVisibleCatCat(paginaActual, totalPaginas, 5)

    if (total === 0) {
        $paginacion.find('.pagination-info').html('Mostrando <strong>0</strong> de <strong>0</strong> categorías')
    } else {
        $paginacion.find('.pagination-info').html(
            'Mostrando <strong>' + start + '–' + end + '</strong> de <strong>' + total + '</strong> categorías'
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

function renderEstadoDropdownCatCat(codigoActual) {
    const actual = catCatEstadoMeta(codigoActual)
    const vigente = catCatEstadoMeta(ESTADO_VIGENTE)
    const caduco = catCatEstadoMeta(ESTADO_CADUCO)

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
    dt_catCategoria = $('#tablaListaCatCategorias').DataTable({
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
            emptyTable: 'No hay categorías de indicadores registradas',
            zeroRecords: 'No se encontraron coincidencias'
        },
        order: [[1, 'asc']],
        orderFixed: {
            pre: [[1, 'asc']]
        },
        initComplete: function () {
            ocultarCargaTablaCatCat()
            actualizarContadoresCatCat()
            numerarFilasCatCat(this.api())
            actualizarPaginacionCatCat(this.api())
            if (typeof initCatCatListadoFiltros === 'function') {
                initCatCatListadoFiltros()
            }
        },
        drawCallback: function () {
            numerarFilasCatCat(this.api())
            actualizarContadoresCatCat()
            actualizarPaginacionCatCat(this.api())
        },
        ajax: {
            method: 'POST',
            dataType: 'json',
            url: 'index.php?r=Planificacion/cat-categorias-indicadores/listar-todo',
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

                    const estado = catCatEstadoMeta(row.CodigoEstado)
                    const desc = catCatTexto(row.Descripcion)

                    return `
                        <div class="card-row">
                            <span class="row-num"></span>
                            <div class="patient">
                                <div class="avatar" style="background:${estado.colorAvatar}">${catCatIniciales(row.Descripcion)}</div>
                                <div>
                                    <p class="patient-name">${desc}</p>
                                    <p class="patient-meta">Categoría de indicador</p>
                                </div>
                            </div>
                            <div>${renderEstadoDropdownCatCat(row.CodigoEstado)}</div>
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
            {data: 'IdCategoriaIndicador', visible: false, searchable: false}
        ]
    })

    $(document).on('click', '#refreshTable', function () {
        const btn = $(this)
        btn.prop('disabled', true)
        mostrarCargaTablaCatCat()
        dt_catCategoria.ajax.reload(function () {
            actualizarContadoresCatCat()
            ocultarCargaTablaCatCat()
            btn.prop('disabled', false)
        }, false)
    })

    $(document).on('click', function () {
        cerrarMenusEstadoCatCat()
    })
})
