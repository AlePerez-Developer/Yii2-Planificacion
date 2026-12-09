let estadoPoaFiltroTexto = ''
let estadoPoaFiltroCodigoEstado = ''

function estadoPoaEstadoDesdeEtiqueta(etiqueta) {
    const texto = (etiqueta || '').trim().toLowerCase()
    if (!texto || texto.indexOf('todos') === 0) return ''
    if (texto.indexOf('vigent') !== -1) return ESTADO_VIGENTE
    if (texto.indexOf('cancel') !== -1 || texto.indexOf('caduc') !== -1) return ESTADO_CADUCO
    return ''
}

function aplicarFiltrosTablaEstadoPoa() {
    if (typeof dt_estado_poa === 'undefined' || !dt_estado_poa) return
    dt_estado_poa.draw()
}

function sincronizarFiltroEstadoPoa(codigoEstado) {
    estadoPoaFiltroCodigoEstado = codigoEstado || ''
    $('#filtroEstadoPoa').val(estadoPoaFiltroCodigoEstado)
    $('.stats .stat').removeClass('active')
    if (estadoPoaFiltroCodigoEstado) {
        $('.stats .stat').each(function () {
            const statEtiqueta = $(this).find('.stat-label').text().trim()
            if (estadoPoaEstadoDesdeEtiqueta(statEtiqueta) === estadoPoaFiltroCodigoEstado) {
                $(this).addClass('active')
            }
        })
    }
    aplicarFiltrosTablaEstadoPoa()
}

function initEstadoPoaListadoFiltros() {
    if ($.fn.dataTable.ext.search.some(function (fn) { return fn && fn.__estadoPoaListadoFiltro === true })) {
        aplicarFiltrosTablaEstadoPoa()
        return
    }

    const filtroFn = function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'tablaListaEstadosPoa') return true
        const row = dt_estado_poa.row(dataIndex).data()
        if (!row) return true
        if (estadoPoaFiltroCodigoEstado && row.CodigoEstado !== estadoPoaFiltroCodigoEstado) return false
        if (!estadoPoaFiltroTexto) return true

        const termino = estadoPoaFiltroTexto.toLowerCase()
        return ((row.Codigo || '') + ' ' + (row.Descripcion || '')).toLowerCase().indexOf(termino) !== -1
    }
    filtroFn.__estadoPoaListadoFiltro = true
    $.fn.dataTable.ext.search.push(filtroFn)

    $('.stats').on('click', '.stat', function () {
        const codigo = estadoPoaEstadoDesdeEtiqueta($(this).find('.stat-label').text().trim())
        if ($(this).hasClass('active')) {
            sincronizarFiltroEstadoPoa('')
            return
        }
        sincronizarFiltroEstadoPoa(codigo)
    })

    $('#buscarEstadoPoa').on('input', function () {
        estadoPoaFiltroTexto = $(this).val().trim()
        aplicarFiltrosTablaEstadoPoa()
    })

    $('#filtroEstadoPoa').on('change', function () {
        sincronizarFiltroEstadoPoa($(this).val())
    })
}

$(document).ready(function () {
    const UUID_VACIO = '00000000-0000-0000-0000-000000000000'
    let idEstadoPoa = UUID_VACIO
    const baseUrl = "index.php?r=GestionUsuarios/estado-poa/"
    const dtEvents = $('#tablaListaEstadosPoa')
    const $modal = $('#modalEstadoPoa')

    function reiniciarCampos() {
        const validator = $('#formEstadoPoa').data('validator')
        if (validator) validator.resetForm()
        $('#formEstadoPoa *').filter(':input').removeClass('is-invalid is-valid')
        $('#formEstadoPoa').trigger('reset')
        $('#orden').val(1)
        $('#etapaPredeterminada').prop('checked', false)
        idEstadoPoa = UUID_VACIO
    }

    function abrirModal(esEdicion) {
        $('#estadoPoaModalTitulo').text(esEdicion ? 'Edición de estado POA' : 'Nuevo estado POA')
        $modal.modal('show')
    }

    function cerrarModal() {
        reiniciarCampos()
        $modal.modal('hide')
    }

    async function guardarFormulario(opciones) {
        if (!$('#formEstadoPoa').valid()) return false

        const datos = new FormData()
        datos.append('idEstadoPoa', idEstadoPoa)
        datos.append('codigo', $('#codigo').val())
        datos.append('descripcion', $('#descripcion').val())
        datos.append('orden', $('#orden').val())
        datos.append('etapaPredeterminada', $('#etapaPredeterminada').is(':checked') ? 1 : 0)

        const esEdicion = idEstadoPoa !== UUID_VACIO
        const accion = esEdicion ? 'actualizar' : 'guardar'

        try {
            await ajaxPromise({
                url: baseUrl + accion,
                data: datos,
                spinnerBtn: opciones.spinnerBtn,
                cancelBtn: opciones.cerrarAlExito ? $('#btnCancelar') : null,
                successMsg: `Los datos del estado POA se ${accion}ron correctamente.`,
                reloadTable: typeof dt_estado_poa !== 'undefined' ? dt_estado_poa : null,
                onSuccess: function () {
                    if (typeof actualizarContadoresEstadoPoa === 'function') actualizarContadoresEstadoPoa()
                    if (opciones.continuar) {
                        reiniciarCampos()
                        $('#estadoPoaModalTitulo').text('Nuevo estado POA')
                    }
                }
            })
            return true
        } catch (err) {
            console.error('Error al procesar:', err)
            return false
        }
    }

    $('#btnNuevoEstadoPoa').on('click', function () {
        reiniciarCampos()
        abrirModal(false)
    })

    $('#btnCancelar').on('click', cerrarModal)
    $modal.on('hidden.bs.modal', reiniciarCampos)

    $('#btnGuardar').on('click', function () {
        guardarFormulario({spinnerBtn: $(this), cerrarAlExito: true, continuar: false})
    })

    $('#btnGuardarContinuar').on('click', function () {
        guardarFormulario({spinnerBtn: $(this), cerrarAlExito: false, continuar: true})
    })

    dtEvents.on('click', '.estado-trigger', function (e) {
        e.preventDefault()
        e.stopPropagation()
        const wrap = $(this).closest('.estado-wrap')
        const abierto = wrap.hasClass('open')
        cerrarMenusEstadoPoa()
        wrap.toggleClass('open', !abierto)
    })

    dtEvents.on('click', '.estado-menu', function (e) { e.stopPropagation() })

    dtEvents.on('click', '.estado-option', async function (e) {
        e.preventDefault()
        e.stopPropagation()

        const option = $(this)
        const wrap = option.closest('.estado-wrap')
        const rowApi = dt_estado_poa.row(option.closest('tr'))
        const dt_row = rowApi.data()
        const codigoNuevo = option.data('estado')

        if (!dt_row || codigoNuevo === dt_row.CodigoEstado) {
            wrap.removeClass('open')
            return
        }

        const datos = new FormData()
        datos.append('idEstadoPoa', dt_row.IdEstadoPoa)
        datos.append('codigoEstado', codigoNuevo)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'cambiar-estado',
                data: datos,
                successMsg: 'Estado actualizado correctamente.',
            })
            dt_row.CodigoEstado = data.data
            rowApi.data(dt_row).draw(false)
            actualizarContadoresEstadoPoa()
        } catch (err) {
            console.error('Error al procesar:', err)
        } finally {
            wrap.removeClass('open')
        }
    })

    dtEvents.on('click', '.btn-action-new.delete', function () {
        const objectBtn = $(this)
        const dt_row = dt_estado_poa.row(objectBtn.closest('tr')).data()
        const datos = new FormData()
        datos.append('idEstadoPoa', dt_row.IdEstadoPoa)

        Swal.fire({
            icon: "warning",
            title: "Confirmación eliminación",
            text: "¿Está seguro de eliminar el estado POA seleccionado?",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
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
                        successMsg: 'El estado POA se eliminó correctamente.',
                    })
                    dt_estado_poa.ajax.reload(function () { actualizarContadoresEstadoPoa() }, false)
                } catch (err) {
                    console.error('Error al procesar:', err)
                }
            }
        })
    })

    dtEvents.on('click', '.btn-action-new.edit', async function () {
        const objectBtn = $(this)
        const dt_row = dt_estado_poa.row(objectBtn.closest('tr')).data()
        idEstadoPoa = dt_row.IdEstadoPoa

        const datos = new FormData()
        datos.append('idEstadoPoa', idEstadoPoa)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'buscar',
                data: datos,
                spinnerBtn: objectBtn,
            })
            const reg = data.data
            $('#codigo').val(reg.Codigo)
            $('#descripcion').val(reg.Descripcion)
            $('#orden').val(reg.Orden)
            $('#etapaPredeterminada').prop('checked', parseInt(reg.EtapaPredeterminada, 10) === 1)
            abrirModal(true)
        } catch (err) {
            console.error('Error al procesar:', err)
        }
    })

    $('#formEstadoPoa').validate({
        rules: {
            codigo: {
                required: true,
                maxlength: 10,
                remote: {
                    url: baseUrl + 'verificar-codigo',
                    type: 'post',
                    dataType: 'json',
                    data: {
                        codigo: function () { return $('#codigo').val() },
                        idEstadoPoa: function () { return idEstadoPoa }
                    }
                }
            },
            descripcion: {required: true, maxlength: 500},
            orden: {required: true, digits: true}
        },
        messages: {
            codigo: {
                required: 'Debe ingresar el código',
                maxlength: 'Máximo 10 caracteres',
                remote: 'El código ya se encuentra registrado'
            },
            descripcion: {required: 'Debe ingresar la descripción', maxlength: 'Máximo 500 caracteres'},
            orden: {required: 'Debe ingresar el orden', digits: 'Solo números enteros'}
        },
        errorElement: "div",
        errorPlacement: function (error, element) {
            error.addClass("invalid-feedback")
            error.insertAfter(element)
        },
        highlight: function (element) {
            $(element).addClass("is-invalid").removeClass("is-valid")
        },
        unhighlight: function (element) {
            $(element).addClass("is-valid").removeClass("is-invalid")
        }
    })
})
