let dt_asignacion

function aippaEsVigente(codigo) {
    return codigo === ESTADO_VIGENTE
}

function aippaEstadoMeta(codigo) {
    const vigente = aippaEsVigente(codigo)
    return {
        codigo: vigente ? ESTADO_VIGENTE : ESTADO_CADUCO,
        clase: vigente ? 'vigente' : 'cancelada',
        texto: vigente ? 'Vigente' : 'Caduco',
        colorAvatar: vigente ? '#10b981' : '#f43f5e'
    }
}

function numerarFilasAippa(api) {
    if (!api) {
        return
    }
    const start = parseInt(api.page.info().start, 10) || 0
    api.column(0, {page: 'current', search: 'applied', order: 'applied'}).nodes().each(function (cell, i) {
        $(cell).find('.row-num').text(start + i + 1)
    })
}

function actualizarContadoresAippa() {
    if (typeof dt_asignacion === 'undefined' || !dt_asignacion) {
        return
    }

    let total = 0
    let vigentes = 0
    let caducos = 0

    dt_asignacion.rows({search: 'none'}).data().each(function (row) {
        total++
        if (aippaEsVigente(row.CodigoEstado)) {
            vigentes++
        } else if (row.CodigoEstado === ESTADO_CADUCO) {
            caducos++
        }
    })

    $('#aippaSubtitleTotal').text(total + ' asignaciones registradas')
    $('#aippaCountVigentes').text(vigentes)
    $('#aippaCountCaducos').text(caducos)
}

function mostrarCargaTablaAippa() {
    $('#dticTableContainer').hide()
    $('#dticTableLoading').show()
}

function ocultarCargaTablaAippa() {
    $('#dticTableLoading').hide()
    $('#dticTableContainer').fadeIn(250)
}

function aippaIniciales(texto) {
    if (!texto) {
        return 'IN'
    }
    const palabras = String(texto).trim().split(/\s+/).slice(0, 2)
    return palabras.map(function (p) {
        return p.charAt(0)
    }).join('').toUpperCase()
}

function cerrarMenusEstadoAippa(excepto) {
    $('.estado-wrap').not(excepto).removeClass('open')
}

function rangoPaginasVisibleAippa(paginaActual, totalPaginas, ventana) {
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

function actualizarPaginacionAippa(api) {
    const $paginacion = $('#aippaPagination')
    if (!$paginacion.length || !api) {
        return
    }

    const info = api.page.info()
    const total = info.recordsDisplay
    const start = total === 0 ? 0 : info.start + 1
    const end = info.end
    const paginaActual = info.page
    const totalPaginas = info.pages
    const rango = rangoPaginasVisibleAippa(paginaActual, totalPaginas, 5)

    if (total === 0) {
        $paginacion.find('.pagination-info').html(
            'Mostrando <strong>0</strong> de <strong>0</strong> asignaciones'
        )
    } else {
        $paginacion.find('.pagination-info').html(
            'Mostrando <strong>' + start + '–' + end + '</strong> de <strong>' + total + '</strong> asignaciones'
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

function renderEstadoDropdownAippa(codigoActual) {
    const actual = aippaEstadoMeta(codigoActual)
    const vigente = aippaEstadoMeta(ESTADO_VIGENTE)
    const caduco = aippaEstadoMeta(ESTADO_CADUCO)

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

function textoMetaAippa(row) {
    const programa = '(' + (row.ProgramaCodigo || '') + ') ' + (row.ProgramaDescripcion || '')
    const proyecto = '(' + (row.ProyectoCodigo || '') + ') ' + (row.ProyectoDescripcion || '')
    const actividad = '(' + (row.ActividadCodigo || '') + ') ' + (row.ActividadDescripcion || '')
    return 'Prog: ' + programa + ' · Proy: ' + proyecto + ' · Act: ' + actividad
}

const aippaCfg = window.aippaConfig || {tipo: 'estrategico', idGestion: ''}

$(document).ready(function () {
    dt_asignacion = $('#tablaListaAsignaciones').DataTable({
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
            emptyTable: 'No hay asignaciones registradas',
            zeroRecords: 'No se encontraron coincidencias'
        },
        order: [[1, 'asc']],
        initComplete: function () {
            ocultarCargaTablaAippa()
            actualizarContadoresAippa()
            numerarFilasAippa(this.api())
            actualizarPaginacionAippa(this.api())
            if (typeof initAippaListadoFiltros === 'function') {
                initAippaListadoFiltros()
            }
        },
        drawCallback: function () {
            numerarFilasAippa(this.api())
            actualizarContadoresAippa()
            actualizarPaginacionAippa(this.api())
        },
        ajax: {
            method: 'POST',
            dataType: 'json',
            url: 'index.php?r=Planificacion/indicador-programa-proyecto-actividad/listar-todo',
            data: function () {
                return {
                    tipo: aippaCfg.tipo || 'estrategico',
                    idGestion: aippaCfg.idGestion || ''
                }
            },
            dataSrc: 'data',
            error: function (xhr) {
                try {
                    const data = JSON.parse(xhr.responseText)
                    MostrarMensaje('error', GenerarMensajeError(data['mensaje'] || data['message']), data['errors'])
                } catch (e) {
                    MostrarMensaje('error', GenerarMensajeError('Error al cargar el listado'))
                }
            }
        },
        columns: [
            {
                data: null,
                orderable: false,
                searchable: false,
                render: function (data, type, row) {
                    const descripcion = row.IndicadorDescripcion || ''
                    if (type !== 'display') {
                        return descripcion
                    }

                    const estado = aippaEstadoMeta(row.CodigoEstado)
                    return `
                        <div class="card-row">
                            <span class="row-num"></span>
                            <div class="patient">
                                <div class="avatar" style="background:${estado.colorAvatar}">${aippaIniciales(descripcion)}</div>
                                <div>
                                    <p class="patient-name">${descripcion} <span class="code-badge">${row.IndicadorCodigo || ''}</span></p>
                                    <p class="patient-meta">${textoMetaAippa(row)}</p>
                                </div>
                            </div>
                            <div>${renderEstadoDropdownAippa(row.CodigoEstado)}</div>
                            <div class="actions">
                                <button type="button" class="btn-action-new edit">✏ Editar</button>
                                <button type="button" class="btn-action-new delete">🗑 Eliminar</button>
                            </div>
                        </div>
                    `
                }
            },
            {data: 'IndicadorCodigo', visible: false},
            {data: 'IndicadorDescripcion', visible: false},
            {data: 'ProgramaCodigo', visible: false},
            {data: 'ProyectoCodigo', visible: false},
            {data: 'ActividadCodigo', visible: false},
            {data: 'CodigoEstado', visible: false},
            {data: 'IdAsignacion', visible: false, searchable: false}
        ]
    })

    $(document).on('click', '#refreshTable', function () {
        const btn = $(this)
        btn.prop('disabled', true)
        mostrarCargaTablaAippa()
        dt_asignacion.ajax.reload(function () {
            actualizarContadoresAippa()
            ocultarCargaTablaAippa()
            btn.prop('disabled', false)
        }, false)
    })

    $(document).on('click', function () {
        cerrarMenusEstadoAippa()
    })
})
