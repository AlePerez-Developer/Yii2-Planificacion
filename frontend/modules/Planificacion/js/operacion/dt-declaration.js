let dt_operacion

function operacionEsc(valor) {
    return $('<div>').text(valor == null ? '' : String(valor)).html()
}

function operacionEsVigente(codigo) {
    return codigo === ESTADO_VIGENTE
}

function operacionEstadoMeta(codigo) {
    const vigente = operacionEsVigente(codigo)
    return {
        codigo: vigente ? ESTADO_VIGENTE : ESTADO_CADUCO,
        clase: vigente ? 'vigente' : 'cancelada',
        texto: vigente ? 'Vigente' : 'Caduco',
        colorAvatar: vigente ? '#10b981' : '#f43f5e'
    }
}

function operacionClaseTotal(total) {
    if (total === 100) {
        return 'trim-ok'
    }
    if (total > 100) {
        return 'trim-exceso'
    }
    return 'trim-falta'
}

function operacionPartes(row) {
    return [
        parseInt(row.PrimerTrimestre, 10) || 0,
        parseInt(row.SegundoTrimestre, 10) || 0,
        parseInt(row.TercerTrimestre, 10) || 0,
        parseInt(row.CuartoTrimestre, 10) || 0
    ]
}

function operacionBarraHtml(partes) {
    const suma = partes.reduce(function (acum, valor) { return acum + valor }, 0)
    const base = Math.max(suma, 100)
    const clases = ['trim-q1', 'trim-q2', 'trim-q3', 'trim-q4']
    const barras = partes.map(function (valor, i) {
        const ancho = base === 0 ? 0 : (valor / base) * 100
        return '<span class="' + clases[i] + '" style="width:' + ancho + '%"></span>'
    }).join('')
    return '<div class="trim-bar" title="T1 ' + partes[0] + ' · T2 ' + partes[1] + ' · T3 ' + partes[2] + ' · T4 ' + partes[3] + '">' + barras + '</div>'
}

function operacionEditorTrimestre(row) {
    const partes = operacionPartes(row)
    const suma = partes.reduce(function (acum, valor) { return acum + valor }, 0)
    const editable = !window.permisosPantalla || window.permisosPantalla.editar !== false
    const campos = partes.map(function (valor, i) {
        const numero = i + 1
        if (!editable) {
            return '<span class="trim-fijo"><span>T' + numero + '</span><strong>' + valor + '</strong></span>'
        }
        return '<label class="trim-campo"><span>T' + numero + '</span><input type="number" class="trim-input" data-trimestre="' + numero + '" min="0" max="100" step="1" value="' + valor + '"></label>'
    }).join('')
    return `
        <div class="trim-editor" title="Enter guarda el trimestre">
            ${operacionBarraHtml(partes)}
            <div class="trim-campos">
                ${campos}
                <span class="trim-total ${operacionClaseTotal(suma)}">${suma}%</span>
            </div>
        </div>`
}

function pintarBarraOperacion($editor, partes) {
    const suma = partes.reduce(function (acum, valor) { return acum + valor }, 0)
    const base = Math.max(suma, 100)
    $editor.find('.trim-bar span').each(function (i) {
        const ancho = base === 0 ? 0 : (partes[i] / base) * 100
        this.style.width = ancho + '%'
    })
    $editor.find('.trim-bar').attr('title', 'T1 ' + partes[0] + ' · T2 ' + partes[1] + ' · T3 ' + partes[2] + ' · T4 ' + partes[3])
    $editor.find('.trim-total')
        .removeClass('trim-ok trim-falta trim-exceso')
        .addClass(operacionClaseTotal(suma))
        .text(suma + '%')
}

function numerarFilasOperacion(api) {
    if (!api) {
        return
    }
    const start = parseInt(api.page.info().start, 10) || 0
    api.column(0, {page: 'current', search: 'applied', order: 'applied'}).nodes().each(function (cell, i) {
        $(cell).find('.row-num').text(start + i + 1)
    })
}

function actualizarContadoresOperacion() {
    if (typeof dt_operacion === 'undefined' || !dt_operacion) {
        return
    }
    let total = 0
    let vigentes = 0
    let caducos = 0
    let incompletas = 0
    dt_operacion.rows({search: 'none'}).data().each(function (row) {
        total++
        if (operacionEsVigente(row.CodigoEstado)) {
            vigentes++
        } else if (row.CodigoEstado === ESTADO_CADUCO) {
            caducos++
        }
        if ((parseInt(row.TotalTrimestral, 10) || 0) !== 100) {
            incompletas++
        }
    })
    $('#operacionSubtitleTotal').text(total + ' operaciones registradas')
    $('#operacionCountVigentes').text(vigentes)
    $('#operacionCountCaducos').text(caducos)
    $('#operacionCountIncompletas').text(incompletas)
}

function mostrarCargaTablaOperacion() {
    $('#dticTableContainer').hide()
    $('#dticTableLoading').show()
}

function ocultarCargaTablaOperacion() {
    $('#dticTableLoading').hide()
    $('#dticTableContainer').fadeIn(250)
}

function cerrarMenusEstadoOperacion(excepto) {
    $('.estado-wrap').not(excepto).removeClass('open')
}

function operacionRangoPaginas(paginaActual, totalPaginas, ventana) {
    const size = ventana || 5
    if (totalPaginas <= 0) {
        return {desde: 0, hasta: -1}
    }
    if (totalPaginas <= size) {
        return {desde: 0, hasta: totalPaginas - 1}
    }
    const hasta = Math.min(totalPaginas - 1, Math.max(paginaActual, size - 1))
    return {desde: Math.max(0, hasta - size + 1), hasta: hasta}
}

function actualizarPaginacionOperacion(api) {
    const $paginacion = $('#operacionPagination')
    if (!$paginacion.length || !api) {
        return
    }
    const info = api.page.info()
    const total = info.recordsDisplay
    const start = total === 0 ? 0 : info.start + 1
    const paginaActual = info.page
    const totalPaginas = info.pages
    const rango = operacionRangoPaginas(paginaActual, totalPaginas, 5)
    const texto = total === 0
        ? 'Mostrando <strong>0</strong> de <strong>0</strong> operaciones'
        : 'Mostrando <strong>' + start + '–' + info.end + '</strong> de <strong>' + total + '</strong> operaciones'
    $paginacion.find('.pagination-info').html(texto)
    const $nav = $paginacion.find('.pagination-nav').empty()
    const $anterior = $('<button type="button" class="page-btn">‹ Anterior</button>')
    if (paginaActual <= 0 || totalPaginas === 0) {
        $anterior.prop('disabled', true)
    } else {
        $anterior.on('click', function () { api.page('previous').draw('page') })
    }
    $nav.append($anterior)
    for (let i = rango.desde; i <= rango.hasta; i++) {
        const $btn = $('<button type="button" class="page-btn"></button>').text(i + 1)
        if (i === paginaActual) {
            $btn.addClass('current')
        } else {
            $btn.on('click', (function (pageIndex) {
                return function () { api.page(pageIndex).draw('page') }
            })(i))
        }
        $nav.append($btn)
    }
    const $siguiente = $('<button type="button" class="page-btn">Siguiente ›</button>')
    if (paginaActual >= totalPaginas - 1 || totalPaginas === 0) {
        $siguiente.prop('disabled', true)
    } else {
        $siguiente.on('click', function () { api.page('next').draw('page') })
    }
    $nav.append($siguiente)
}

function renderEstadoDropdownOperacion(codigoActual) {
    const actual = operacionEstadoMeta(codigoActual)
    function opcion(meta) {
        const activo = meta.codigo === actual.codigo
        return `
            <button type="button" class="estado-option ${meta.clase}${activo ? ' selected' : ''}" data-estado="${meta.codigo}">
                <span class="dot"></span>
                <span>${meta.texto}</span>
                ${activo ? '<span class="check">✓</span>' : ''}
            </button>`
    }
    const vigente = operacionEstadoMeta(ESTADO_VIGENTE)
    const caduco = operacionEstadoMeta(ESTADO_CADUCO)
    return `
        <div class="estado-wrap">
            <button type="button" class="estado ${actual.clase} estado-trigger" data-estado="${actual.codigo}">
                <span class="dot"></span>${actual.texto}<span class="chevron">▾</span>
            </button>
            <div class="estado-menu">
                ${opcion(vigente)}
                ${opcion(caduco)}
            </div>
        </div>`
}

$(document).ready(function () {
    const opciones = {
        layout: { topStart: null, topEnd: null, bottomStart: null, bottomEnd: null, bottom: null },
        pageLength: 10,
        paging: true,
        info: false,
        language: {
            emptyTable: 'No hay operaciones registradas',
            zeroRecords: 'No se encontraron coincidencias'
        },
        order: [[1, 'asc']],
        initComplete: function () {
            ocultarCargaTablaOperacion()
            actualizarContadoresOperacion()
            numerarFilasOperacion(this.api())
            actualizarPaginacionOperacion(this.api())
            if (typeof initOperacionListadoFiltros === 'function') {
                initOperacionListadoFiltros()
            }
        },
        drawCallback: function () {
            numerarFilasOperacion(this.api())
            actualizarContadoresOperacion()
            actualizarPaginacionOperacion(this.api())
        },
        ajax: {
            method: 'POST',
            dataType: 'json',
            url: 'index.php?r=Planificacion/operacion/listar-todo',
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
                    const estado = operacionEstadoMeta(row.CodigoEstado)
                    const indicador = operacionEsc(row.IndicadorTipo) + ' ' + operacionEsc(row.IndicadorCodigo)
                    return `
                        <div class="card-row">
                            <span class="row-num"></span>
                            <div class="patient">
                                <div class="avatar" style="background:${estado.colorAvatar}">${operacionEsc(row.Codigo)}</div>
                                <div>
                                    <p class="patient-name">${operacionEsc(row.Descripcion)} <span class="code-badge">${operacionEsc(row.TipoOperacionTexto)}</span></p>
                                    <p class="patient-meta">${operacionEsc(row.Llave)} · ${operacionEsc(row.Unidad)}</p>
                                    <p class="patient-meta">${indicador} · ${operacionEsc(row.IndicadorDescripcion)}</p>
                                </div>
                            </div>
                            <div>
                                ${renderEstadoDropdownOperacion(row.CodigoEstado)}
                                ${operacionEditorTrimestre(row)}
                            </div>
                            <div class="actions">
                                <button type="button" class="btn-action-new edit">✏ Editar</button>
                                <button type="button" class="btn-action-new delete">🗑 Eliminar</button>
                            </div>
                        </div>`
                }
            },
            {data: 'Codigo', visible: false},
            {data: 'Descripcion', visible: false},
            {data: 'Llave', visible: false},
            {data: 'IndicadorDescripcion', visible: false},
            {data: 'TipoOperacion', visible: false},
            {data: 'CodigoEstado', visible: false},
            {data: 'IdOperacion', visible: false, searchable: false}
        ]
    }
    if (window.operacionContextoListo === false) {
        delete opciones.ajax
        opciones.data = []
    }
    dt_operacion = $('#tablaListaOperaciones').DataTable(opciones)

    $(document).on('click', '#refreshTable', function () {
        const btn = $(this)
        btn.prop('disabled', true)
        if (window.operacionContextoListo === false || !dt_operacion.ajax.url()) {
            btn.prop('disabled', false)
            return
        }
        mostrarCargaTablaOperacion()
        dt_operacion.ajax.reload(function () {
            btn.prop('disabled', false)
            ocultarCargaTablaOperacion()
        }, false)
    })

    $(document).on('click', function () {
        cerrarMenusEstadoOperacion()
    })
})
