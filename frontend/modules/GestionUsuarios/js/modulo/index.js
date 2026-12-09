let moduloFiltroTexto = ''
let moduloFiltroCodigoEstado = ''

function moduloEstadoDesdeEtiqueta(etiqueta) {
    const texto = (etiqueta || '').trim().toLowerCase()
    if (!texto || texto.indexOf('todos') === 0) return ''
    if (texto.indexOf('vigent') !== -1) return ESTADO_VIGENTE
    if (texto.indexOf('cancel') !== -1 || texto.indexOf('caduc') !== -1) return ESTADO_CADUCO
    return ''
}

function aplicarFiltrosTablaModulo() {
    if (typeof dt_modulo === 'undefined' || !dt_modulo) return
    dt_modulo.draw()
}

function sincronizarFiltroEstadoModulo(codigoEstado) {
    moduloFiltroCodigoEstado = codigoEstado || ''
    $('#filtroEstadoModulo').val(moduloFiltroCodigoEstado)
    $('.stats .stat').removeClass('active')
    if (moduloFiltroCodigoEstado) {
        $('.stats .stat').each(function () {
            const statEtiqueta = $(this).find('.stat-label').text().trim()
            if (moduloEstadoDesdeEtiqueta(statEtiqueta) === moduloFiltroCodigoEstado) {
                $(this).addClass('active')
            }
        })
    }
    aplicarFiltrosTablaModulo()
}

function initModuloListadoFiltros() {
    if ($.fn.dataTable.ext.search.some(function (fn) { return fn && fn.__moduloListadoFiltro === true })) {
        aplicarFiltrosTablaModulo()
        return
    }

    const filtroFn = function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'tablaListaModulos') return true
        const row = dt_modulo.row(dataIndex).data()
        if (!row) return true
        if (moduloFiltroCodigoEstado && row.CodigoEstado !== moduloFiltroCodigoEstado) return false
        if (!moduloFiltroTexto) return true

        const termino = moduloFiltroTexto.toLowerCase()
        const haystack = [row.Codigo || '', row.Nombre || '', row.RoutePrefix || '', row.DashboardRoute || ''].join(' ').toLowerCase()
        return haystack.indexOf(termino) !== -1
    }
    filtroFn.__moduloListadoFiltro = true
    $.fn.dataTable.ext.search.push(filtroFn)

    $('.stats').on('click', '.stat', function () {
        const codigo = moduloEstadoDesdeEtiqueta($(this).find('.stat-label').text().trim())
        if ($(this).hasClass('active')) {
            sincronizarFiltroEstadoModulo('')
            return
        }
        sincronizarFiltroEstadoModulo(codigo)
    })

    $('#buscarModulo').on('input', function () {
        moduloFiltroTexto = $(this).val().trim()
        aplicarFiltrosTablaModulo()
    })

    $('#filtroEstadoModulo').on('change', function () {
        sincronizarFiltroEstadoModulo($(this).val())
    })
}

$(document).ready(function () {
    const UUID_VACIO = '00000000-0000-0000-0000-000000000000'
    let idModulo = UUID_VACIO
    const baseUrl = "index.php?r=GestionUsuarios/modulo/"
    const dtEvents = $('#tablaListaModulos')
    const $modal = $('#modalModulo')

    function reiniciarCampos() {
        const validator = $('#formModulo').data('validator')
        if (validator) validator.resetForm()
        $('#formModulo *').filter(':input').removeClass('is-invalid is-valid')
        $('#formModulo').trigger('reset')
        $('#color').val('#2563eb')
        $('#icono').val('fas fa-cube')
        $('#orden').val(1)
        $('#visible').prop('checked', true)
        idModulo = UUID_VACIO
    }

    function abrirModal(esEdicion) {
        $('#moduloModalTitulo').text(esEdicion ? 'Edición de módulo' : 'Nuevo módulo')
        $modal.modal('show')
    }

    function cerrarModal() {
        reiniciarCampos()
        $modal.modal('hide')
    }

    async function guardarFormulario(opciones) {
        if (!$('#formModulo').valid()) return false

        const datos = new FormData()
        datos.append('idModulo', idModulo)
        datos.append('codigo', $('#codigo').val())
        datos.append('nombre', $('#nombre').val())
        datos.append('routePrefix', $('#routePrefix').val())
        datos.append('dashboardRoute', $('#dashboardRoute').val())
        datos.append('color', $('#color').val())
        datos.append('icono', $('#icono').val())
        datos.append('orden', $('#orden').val())
        datos.append('visible', $('#visible').is(':checked') ? 1 : 0)

        const esEdicion = idModulo !== UUID_VACIO
        const accion = esEdicion ? 'actualizar' : 'guardar'

        try {
            await ajaxPromise({
                url: baseUrl + accion,
                data: datos,
                spinnerBtn: opciones.spinnerBtn,
                cancelBtn: opciones.cerrarAlExito ? $('#btnCancelar') : null,
                successMsg: `Los datos del módulo se ${accion}ron correctamente.`,
                reloadTable: typeof dt_modulo !== 'undefined' ? dt_modulo : null,
                onSuccess: function () {
                    if (typeof actualizarContadoresModulo === 'function') actualizarContadoresModulo()
                    if (opciones.continuar) {
                        reiniciarCampos()
                        $('#moduloModalTitulo').text('Nuevo módulo')
                    }
                }
            })
            return true
        } catch (err) {
            console.error('Error al procesar:', err)
            return false
        }
    }

    $('#btnNuevoModulo').on('click', function () {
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
        cerrarMenusEstadoModulo()
        wrap.toggleClass('open', !abierto)
    })

    dtEvents.on('click', '.estado-menu', function (e) { e.stopPropagation() })

    dtEvents.on('click', '.estado-option', async function (e) {
        e.preventDefault()
        e.stopPropagation()

        const option = $(this)
        const wrap = option.closest('.estado-wrap')
        const rowApi = dt_modulo.row(option.closest('tr'))
        const dt_row = rowApi.data()
        const codigoNuevo = option.data('estado')

        if (!dt_row || codigoNuevo === dt_row.CodigoEstado) {
            wrap.removeClass('open')
            return
        }

        const datos = new FormData()
        datos.append('idModulo', dt_row.IdModulo)
        datos.append('codigoEstado', codigoNuevo)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'cambiar-estado',
                data: datos,
                successMsg: 'Estado actualizado correctamente.',
            })
            dt_row.CodigoEstado = data.data
            rowApi.data(dt_row).draw(false)
            actualizarContadoresModulo()
        } catch (err) {
            console.error('Error al procesar:', err)
        } finally {
            wrap.removeClass('open')
        }
    })

    dtEvents.on('click', '.btn-action-new.delete', function () {
        const objectBtn = $(this)
        const dt_row = dt_modulo.row(objectBtn.closest('tr')).data()
        const datos = new FormData()
        datos.append('idModulo', dt_row.IdModulo)

        Swal.fire({
            icon: "warning",
            title: "Confirmación eliminación",
            text: "¿Está seguro de eliminar el módulo seleccionado?",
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
                        successMsg: 'El módulo se eliminó correctamente.',
                    })
                    dt_modulo.ajax.reload(function () { actualizarContadoresModulo() }, false)
                } catch (err) {
                    console.error('Error al procesar:', err)
                }
            }
        })
    })

    dtEvents.on('click', '.btn-action-new.edit', async function () {
        const objectBtn = $(this)
        const dt_row = dt_modulo.row(objectBtn.closest('tr')).data()
        idModulo = dt_row.IdModulo

        const datos = new FormData()
        datos.append('idModulo', idModulo)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'buscar',
                data: datos,
                spinnerBtn: objectBtn,
            })
            const reg = data.data
            $('#codigo').val(reg.Codigo)
            $('#nombre').val(reg.Nombre)
            $('#routePrefix').val(reg.RoutePrefix)
            $('#dashboardRoute').val(reg.DashboardRoute)
            $('#color').val(reg.Color || '#2563eb')
            $('#icono').val(reg.Icono || 'fas fa-cube')
            $('#orden').val(reg.Orden)
            $('#visible').prop('checked', parseInt(reg.Visible, 10) === 1)
            abrirModal(true)
        } catch (err) {
            console.error('Error al procesar:', err)
        }
    })

    $('#formModulo').validate({
        rules: {
            codigo: {
                required: true,
                maxlength: 50,
                remote: {
                    url: baseUrl + 'verificar-codigo',
                    type: 'post',
                    dataType: 'json',
                    data: {
                        codigo: function () { return $('#codigo').val() },
                        idModulo: function () { return idModulo }
                    }
                }
            },
            nombre: {required: true, maxlength: 500},
            color: {required: true, maxlength: 50},
            icono: {required: true, maxlength: 50},
            orden: {required: true, digits: true}
        },
        messages: {
            codigo: {
                required: 'Debe ingresar el código del módulo',
                maxlength: 'Máximo 50 caracteres',
                remote: 'El código del módulo ya está registrado'
            },
            nombre: {required: 'Debe ingresar el nombre del módulo', maxlength: 'Máximo 500 caracteres'},
            color: {required: 'Debe seleccionar un color'},
            icono: {required: 'Debe ingresar el ícono'},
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
