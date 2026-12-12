let catCatFiltroTexto = ''
let catCatFiltroCodigoEstado = ''

function codigoEstadoDesdeEtiquetaCatCat(etiqueta) {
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

function aplicarFiltrosTablaCatCat() {
    if (typeof dt_catCategoria === 'undefined' || !dt_catCategoria) {
        return
    }
    dt_catCategoria.draw()
}

function sincronizarFiltroEstadoCatCat(codigoEstado) {
    catCatFiltroCodigoEstado = codigoEstado || ''
    $('#filtroEstadoCatCategoria').val(catCatFiltroCodigoEstado)
    $('.stats .stat').removeClass('active')
    if (catCatFiltroCodigoEstado) {
        $('.stats .stat').each(function () {
            const statEtiqueta = $(this).find('.stat-label').text().trim()
            if (codigoEstadoDesdeEtiquetaCatCat(statEtiqueta) === catCatFiltroCodigoEstado) {
                $(this).addClass('active')
            }
        })
    }
    aplicarFiltrosTablaCatCat()
}

function initCatCatListadoFiltros() {
    if ($.fn.dataTable.ext.search.some(function (fn) {
        return fn && fn.__catCatListadoFiltro === true
    })) {
        aplicarFiltrosTablaCatCat()
        return
    }

    const filtroFn = function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'tablaListaCatCategorias') {
            return true
        }

        const row = dt_catCategoria.row(dataIndex).data()
        if (!row) {
            return true
        }

        if (catCatFiltroCodigoEstado && row.CodigoEstado !== catCatFiltroCodigoEstado) {
            return false
        }

        if (!catCatFiltroTexto) {
            return true
        }

        const termino = catCatFiltroTexto.toLowerCase()
        const descripcion = (row.Descripcion || '').toLowerCase()

        return descripcion.indexOf(termino) !== -1
    }
    filtroFn.__catCatListadoFiltro = true
    $.fn.dataTable.ext.search.push(filtroFn)

    $('.stats').on('click', '.stat', function () {
        const etiqueta = $(this).find('.stat-label').text().trim()
        const codigo = codigoEstadoDesdeEtiquetaCatCat(etiqueta)

        if ($(this).hasClass('active')) {
            sincronizarFiltroEstadoCatCat('')
            return
        }

        sincronizarFiltroEstadoCatCat(codigo)
    })

    $('#buscarCatCategoria').on('input', function () {
        catCatFiltroTexto = $(this).val().trim()
        aplicarFiltrosTablaCatCat()
    })

    $('#filtroEstadoCatCategoria').on('change', function () {
        sincronizarFiltroEstadoCatCat($(this).val())
    })
}

$(document).ready(function () {
    const EMPTY_ID = '00000000-0000-0000-0000-000000000000'
    let idCategoriaIndicador = EMPTY_ID
    const baseUrl = 'index.php?r=Planificacion/cat-categorias-indicadores/'
    const dtEvents = $('#tablaListaCatCategorias')
    const $modal = $('#modalCatCategoria')

    function reiniciarCampos() {
        const validator = $('#formCatCategoria').data('validator')
        if (validator) {
            validator.resetForm()
        }
        $('#formCatCategoria *').filter(':input').each(function () {
            $(this).removeClass('is-invalid is-valid')
        })
        $('#formCatCategoria').trigger('reset')
        idCategoriaIndicador = EMPTY_ID
    }

    function mensajeAccion(accion) {
        return `Los datos de la categoría de indicador se ${accion}ron correctamente.`
    }

    function tituloModal(esEdicion) {
        return esEdicion ? 'Edición de datos' : 'Ingreso de datos'
    }

    function abrirModal(esEdicion) {
        $('#catCatModalTitulo').text(tituloModal(esEdicion))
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

        if (!$('#formCatCategoria').valid()) {
            return false
        }

        const datos = new FormData()
        datos.append('idCategoriaIndicador', idCategoriaIndicador)
        datos.append('descripcion', $('#descripcion').val())

        const esEdicion = idCategoriaIndicador !== EMPTY_ID
        const accion = esEdicion ? 'actualizar' : 'guardar'

        try {
            await ajaxPromise({
                url: baseUrl + accion,
                data: datos,
                spinnerBtn: btn,
                cancelBtn: cerrarAlExito ? $('#btnCancelar') : null,
                successMsg: mensajeAccion(accion),
                reloadTable: typeof dt_catCategoria !== 'undefined' ? dt_catCategoria : null,
                onSuccess: function () {
                    if (typeof actualizarContadoresCatCat === 'function') {
                        actualizarContadoresCatCat()
                    }
                    if (continuar) {
                        reiniciarCampos()
                        $('#catCatModalTitulo').text(tituloModal(false))
                    }
                }
            })
            return true
        } catch (err) {
            console.error('Error al procesar:', err)
            return false
        }
    }

    $('#btnNuevoCatCategoria').on('click', function () {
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
        cerrarMenusEstadoCatCat()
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
        const rowApi = dt_catCategoria.row(tr)
        const dt_row = rowApi.data()
        const codigoNuevo = option.data('estado')

        if (!dt_row || codigoNuevo === dt_row.CodigoEstado) {
            wrap.removeClass('open')
            return
        }

        const datos = new FormData()
        datos.append('idCategoriaIndicador', dt_row.IdCategoriaIndicador)
        datos.append('codigoEstado', codigoNuevo)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'cambiar-estado',
                data: datos,
                successMsg: 'Estado actualizado correctamente.'
            })
            dt_row.CodigoEstado = data.data
            rowApi.data(dt_row).draw(false)
            actualizarContadoresCatCat()
        } catch (err) {
            console.error('Error al procesar:', err)
        } finally {
            wrap.removeClass('open')
        }
    })

    dtEvents.on('click', '.btn-action-new.delete', function () {
        const objectBtn = $(this)
        const dt_row = dt_catCategoria.row(objectBtn.closest('tr')).data()
        const id = dt_row.IdCategoriaIndicador

        const datos = new FormData()
        datos.append('idCategoriaIndicador', id)

        Swal.fire({
            icon: 'warning',
            title: 'Confirmación eliminación',
            text: '¿Está seguro de eliminar la categoría de indicador seleccionada?',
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
                    dt_catCategoria.ajax.reload(function () {
                        actualizarContadoresCatCat()
                    }, false)
                } catch (err) {
                    console.error('Error al procesar:', err)
                }
            }
        })
    })

    dtEvents.on('click', '.btn-action-new.edit', async function () {
        const objectBtn = $(this)
        const dt_row = dt_catCategoria.row(objectBtn.closest('tr')).data()
        idCategoriaIndicador = dt_row.IdCategoriaIndicador

        const datos = new FormData()
        datos.append('idCategoriaIndicador', idCategoriaIndicador)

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

    $('#formCatCategoria').validate({
        rules: {
            descripcion: {
                required: true,
                minlength: 2,
                maxlength: 250
            }
        },
        messages: {
            descripcion: {
                required: 'Debe ingresar la descripción de la categoría.',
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
