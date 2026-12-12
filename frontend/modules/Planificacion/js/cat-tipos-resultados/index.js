let catTipoFiltroTexto = ''
let catTipoFiltroCodigoEstado = ''

function codigoEstadoDesdeEtiquetaCatTipo(etiqueta) {
    const texto = (etiqueta || '').trim().toLowerCase()
    if (!texto || texto.indexOf('todos') === 0) {
        return ''
    }
    if (texto.indexOf('vigent') !== -1) {
        return ESTADO_VIGENTE
    }
    if (texto.indexOf('cancel') !== -1 || texto.indexOf('caduc') !== -1) {
        return ESTADO_CADUCO
    }
    return ''
}

function aplicarFiltrosTablaCatTipo() {
    if (typeof dt_catTipo === 'undefined' || !dt_catTipo) {
        return
    }
    dt_catTipo.draw()
}

function sincronizarFiltroEstadoCatTipo(codigoEstado) {
    catTipoFiltroCodigoEstado = codigoEstado || ''
    $('#filtroEstadoCatTipo').val(catTipoFiltroCodigoEstado)
    $('.stats .stat').removeClass('active')
    if (catTipoFiltroCodigoEstado) {
        $('.stats .stat').each(function () {
            const statEtiqueta = $(this).find('.stat-label').text().trim()
            if (codigoEstadoDesdeEtiquetaCatTipo(statEtiqueta) === catTipoFiltroCodigoEstado) {
                $(this).addClass('active')
            }
        })
    }
    aplicarFiltrosTablaCatTipo()
}

function initCatTipoListadoFiltros() {
    if ($.fn.dataTable.ext.search.some(function (fn) {
        return fn && fn.__catTipoListadoFiltro === true
    })) {
        aplicarFiltrosTablaCatTipo()
        return
    }

    const filtroFn = function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'tablaListaCatTipos') {
            return true
        }

        const row = dt_catTipo.row(dataIndex).data()
        if (!row) {
            return true
        }

        if (catTipoFiltroCodigoEstado && row.CodigoEstado !== catTipoFiltroCodigoEstado) {
            return false
        }

        if (!catTipoFiltroTexto) {
            return true
        }

        const termino = catTipoFiltroTexto.toLowerCase()
        const descripcion = (row.Descripcion || '').toLowerCase()

        return descripcion.indexOf(termino) !== -1
    }
    filtroFn.__catTipoListadoFiltro = true
    $.fn.dataTable.ext.search.push(filtroFn)

    $('.stats').on('click', '.stat', function () {
        const etiqueta = $(this).find('.stat-label').text().trim()
        const codigo = codigoEstadoDesdeEtiquetaCatTipo(etiqueta)

        if ($(this).hasClass('active')) {
            sincronizarFiltroEstadoCatTipo('')
            return
        }

        sincronizarFiltroEstadoCatTipo(codigo)
    })

    $('#buscarCatTipo').on('input', function () {
        catTipoFiltroTexto = $(this).val().trim()
        aplicarFiltrosTablaCatTipo()
    })

    $('#filtroEstadoCatTipo').on('change', function () {
        sincronizarFiltroEstadoCatTipo($(this).val())
    })
}

$(document).ready(function () {
    const EMPTY_ID = '00000000-0000-0000-0000-000000000000'
    let idTipoResultado = EMPTY_ID
    const baseUrl = 'index.php?r=Planificacion/cat-tipos-resultados/'
    const dtEvents = $('#tablaListaCatTipos')
    const $modal = $('#modalCatTipo')

    function reiniciarCampos() {
        const validator = $('#formCatTipo').data('validator')
        if (validator) {
            validator.resetForm()
        }
        $('#formCatTipo *').filter(':input').each(function () {
            $(this).removeClass('is-invalid is-valid')
        })
        $('#formCatTipo').trigger('reset')
        idTipoResultado = EMPTY_ID
    }

    function mensajeAccion(accion) {
        return `Los datos del tipo de resultado se ${accion}ron correctamente.`
    }

    function tituloModal(esEdicion) {
        return esEdicion ? 'Edición de datos' : 'Ingreso de datos'
    }

    function abrirModal(esEdicion) {
        $('#catTipoModalTitulo').text(tituloModal(esEdicion))
        $modal.modal('show')
    }

    function cerrarModal() {
        reiniciarCampos()
        $modal.modal('hide')
    }

    async function guardarFormulario(opciones) {
        const btn = opciones.spinnerBtn
        const cerrarAlExito = !!opciones.cerrarAlExito
        const continuar = !!opciones.continuar

        if (!$('#formCatTipo').valid()) {
            return false
        }

        const datos = new FormData()
        datos.append('idTipoResultado', idTipoResultado)
        datos.append('descripcion', $('#descripcion').val())

        const esEdicion = idTipoResultado !== EMPTY_ID
        const accion = esEdicion ? 'actualizar' : 'guardar'

        try {
            await ajaxPromise({
                url: baseUrl + accion,
                data: datos,
                spinnerBtn: btn,
                cancelBtn: cerrarAlExito ? $('#btnCancelar') : null,
                successMsg: mensajeAccion(accion),
                reloadTable: typeof dt_catTipo !== 'undefined' ? dt_catTipo : null,
                onSuccess: function () {
                    if (typeof actualizarContadoresCatTipo === 'function') {
                        actualizarContadoresCatTipo()
                    }
                    if (continuar) {
                        reiniciarCampos()
                        $('#catTipoModalTitulo').text(tituloModal(false))
                    }
                }
            })
            return true
        } catch (err) {
            console.error('Error al procesar:', err)
            return false
        }
    }

    $('#btnNuevoCatTipo').on('click', function () {
        reiniciarCampos()
        abrirModal(false)
    })

    $('#btnCancelar').on('click', function () {
        cerrarModal()
    })

    $modal.on('hidden.bs.modal', function () {
        reiniciarCampos()
    })

    $('#btnGuardar').on('click', function () {
        guardarFormulario({
            spinnerBtn: $(this),
            cerrarAlExito: true,
            continuar: false
        })
    })

    $('#btnGuardarContinuar').on('click', function () {
        guardarFormulario({
            spinnerBtn: $(this),
            cerrarAlExito: false,
            continuar: true
        })
    })

    dtEvents.on('click', '.estado-trigger', function (e) {
        e.preventDefault()
        e.stopPropagation()
        const wrap = $(this).closest('.estado-wrap')
        const abierto = wrap.hasClass('open')
        cerrarMenusEstadoCatTipo()
        wrap.toggleClass('open', !abierto)
    })

    dtEvents.on('click', '.estado-menu', function (e) {
        e.stopPropagation()
    })

    dtEvents.on('click', '.estado-option', async function (e) {
        e.preventDefault()
        e.stopPropagation()

        const option = $(this)
        const wrap = option.closest('.estado-wrap')
        const tr = option.closest('tr')
        const rowApi = dt_catTipo.row(tr)
        const dt_row = rowApi.data()
        const codigoNuevo = option.data('estado')

        if (!dt_row || codigoNuevo === dt_row.CodigoEstado) {
            wrap.removeClass('open')
            return
        }

        const datos = new FormData()
        datos.append('idTipoResultado', dt_row.IdTipoResultado)
        datos.append('codigoEstado', codigoNuevo)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'cambiar-estado',
                data: datos,
                successMsg: 'Estado actualizado correctamente.'
            })
            dt_row.CodigoEstado = data.data
            rowApi.data(dt_row).draw(false)
            actualizarContadoresCatTipo()
        } catch (err) {
            console.error('Error al procesar:', err)
        } finally {
            wrap.removeClass('open')
        }
    })

    dtEvents.on('click', '.btn-action-new.delete', function () {
        const objectBtn = $(this)
        const dt_row = dt_catTipo.row(objectBtn.closest('tr')).data()
        const id = dt_row.IdTipoResultado

        const datos = new FormData()
        datos.append('idTipoResultado', id)

        Swal.fire({
            icon: 'warning',
            title: 'Confirmación eliminación',
            text: '¿Está seguro de eliminar el tipo de resultado seleccionado?',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            confirmButtonText: 'Borrar',
            cancelButtonColor: '#d33',
            cancelButtonText: 'Cancelar'
        }).then(async function (resultado) {
            if (resultado.value) {
                try {
                    await ajaxPromise({
                        url: baseUrl + 'eliminar',
                        data: datos,
                        spinnerBtn: objectBtn,
                        successMsg: mensajeAccion('eliminar')
                    })
                    dt_catTipo.ajax.reload(function () {
                        actualizarContadoresCatTipo()
                    }, false)
                } catch (err) {
                    console.error('Error al procesar:', err)
                }
            }
        })
    })

    dtEvents.on('click', '.btn-action-new.edit', async function () {
        const objectBtn = $(this)
        const dt_row = dt_catTipo.row(objectBtn.closest('tr')).data()
        idTipoResultado = dt_row.IdTipoResultado

        const datos = new FormData()
        datos.append('idTipoResultado', idTipoResultado)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'buscar',
                data: datos,
                spinnerBtn: objectBtn
            })
            const registro = data.data
            $('#descripcion').val(registro.Descripcion)
            abrirModal(true)
        } catch (err) {
            console.error('Error al procesar:', err)
        }
    })

    $('#formCatTipo').validate({
        rules: {
            descripcion: {
                required: true,
                minlength: 2,
                maxlength: 250
            }
        },
        messages: {
            descripcion: {
                required: 'Debe ingresar la descripción del tipo de resultado.',
                minlength: 'La descripción debe tener por lo menos 2 caracteres.',
                maxlength: 'La descripción debe tener máximo 250 caracteres.'
            }
        },
        errorElement: 'div',
        errorPlacement: function (error, element) {
            error.addClass('invalid-feedback')
            error.insertAfter(element)
        },
        highlight: function (element) {
            $(element).addClass('is-invalid').removeClass('is-valid')
        },
        unhighlight: function (element) {
            $(element).addClass('is-valid').removeClass('is-invalid')
        }
    })
})
