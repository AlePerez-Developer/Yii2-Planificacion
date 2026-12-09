let permisoFiltroTexto = ''
let permisoFiltroCodigoEstado = ''

function permisoEstadoDesdeEtiqueta(etiqueta) {
    const texto = (etiqueta || '').trim().toLowerCase()
    if (!texto || texto.indexOf('todos') === 0) return ''
    if (texto.indexOf('vigent') !== -1) return ESTADO_VIGENTE
    if (texto.indexOf('cancel') !== -1 || texto.indexOf('caduc') !== -1) return ESTADO_CADUCO
    return ''
}

function aplicarFiltrosTablaPermiso() {
    if (typeof dt_permiso === 'undefined' || !dt_permiso) return
    dt_permiso.draw()
}

function sincronizarFiltroEstadoPermiso(codigoEstado) {
    permisoFiltroCodigoEstado = codigoEstado || ''
    $('#filtroEstadoPermiso').val(permisoFiltroCodigoEstado)
    $('.stats .stat').removeClass('active')
    if (permisoFiltroCodigoEstado) {
        $('.stats .stat').each(function () {
            const statEtiqueta = $(this).find('.stat-label').text().trim()
            if (permisoEstadoDesdeEtiqueta(statEtiqueta) === permisoFiltroCodigoEstado) {
                $(this).addClass('active')
            }
        })
    }
    aplicarFiltrosTablaPermiso()
}

function initPermisoListadoFiltros() {
    if ($.fn.dataTable.ext.search.some(function (fn) { return fn && fn.__permisoListadoFiltro === true })) {
        aplicarFiltrosTablaPermiso()
        return
    }

    const filtroFn = function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'tablaListaPermisos') return true
        const row = dt_permiso.row(dataIndex).data()
        if (!row) return true
        if (permisoFiltroCodigoEstado && row.CodigoEstado !== permisoFiltroCodigoEstado) return false
        if (!permisoFiltroTexto) return true

        const termino = permisoFiltroTexto.toLowerCase()
        return ((row.CodigoPermiso || '') + ' ' + (row.Descripcion || '')).toLowerCase().indexOf(termino) !== -1
    }
    filtroFn.__permisoListadoFiltro = true
    $.fn.dataTable.ext.search.push(filtroFn)

    $('.stats').on('click', '.stat', function () {
        const codigo = permisoEstadoDesdeEtiqueta($(this).find('.stat-label').text().trim())
        if ($(this).hasClass('active')) {
            sincronizarFiltroEstadoPermiso('')
            return
        }
        sincronizarFiltroEstadoPermiso(codigo)
    })

    $('#buscarPermiso').on('input', function () {
        permisoFiltroTexto = $(this).val().trim()
        aplicarFiltrosTablaPermiso()
    })

    $('#filtroEstadoPermiso').on('change', function () {
        sincronizarFiltroEstadoPermiso($(this).val())
    })
}

$(document).ready(function () {
    const UUID_VACIO = '00000000-0000-0000-0000-000000000000'
    let idPermiso = UUID_VACIO
    const baseUrl = "index.php?r=GestionUsuarios/permiso/"
    const dtEvents = $('#tablaListaPermisos')
    const $modal = $('#modalPermiso')

    function reiniciarCampos() {
        const validator = $('#formPermiso').data('validator')
        if (validator) validator.resetForm()
        $('#formPermiso *').filter(':input').removeClass('is-invalid is-valid')
        $('#formPermiso').trigger('reset')
        idPermiso = UUID_VACIO
    }

    function abrirModal(esEdicion) {
        $('#permisoModalTitulo').text(esEdicion ? 'Edición de permiso' : 'Nuevo permiso')
        $modal.modal('show')
    }

    function cerrarModal() {
        reiniciarCampos()
        $modal.modal('hide')
    }

    async function guardarFormulario(opciones) {
        if (!$('#formPermiso').valid()) return false

        const datos = new FormData()
        datos.append('idPermiso', idPermiso)
        datos.append('codigoPermiso', $('#codigoPermiso').val())
        datos.append('descripcion', $('#descripcion').val())

        const esEdicion = idPermiso !== UUID_VACIO
        const accion = esEdicion ? 'actualizar' : 'guardar'

        try {
            await ajaxPromise({
                url: baseUrl + accion,
                data: datos,
                spinnerBtn: opciones.spinnerBtn,
                cancelBtn: opciones.cerrarAlExito ? $('#btnCancelar') : null,
                successMsg: `Los datos del permiso se ${accion}ron correctamente.`,
                reloadTable: typeof dt_permiso !== 'undefined' ? dt_permiso : null,
                onSuccess: function () {
                    if (typeof actualizarContadoresPermiso === 'function') actualizarContadoresPermiso()
                    if (opciones.continuar) {
                        reiniciarCampos()
                        $('#permisoModalTitulo').text('Nuevo permiso')
                    }
                }
            })
            return true
        } catch (err) {
            console.error('Error al procesar:', err)
            return false
        }
    }

    $('#btnNuevoPermiso').on('click', function () {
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
        cerrarMenusEstadoPermiso()
        wrap.toggleClass('open', !abierto)
    })

    dtEvents.on('click', '.estado-menu', function (e) { e.stopPropagation() })

    dtEvents.on('click', '.estado-option', async function (e) {
        e.preventDefault()
        e.stopPropagation()

        const option = $(this)
        const wrap = option.closest('.estado-wrap')
        const rowApi = dt_permiso.row(option.closest('tr'))
        const dt_row = rowApi.data()
        const codigoNuevo = option.data('estado')

        if (!dt_row || codigoNuevo === dt_row.CodigoEstado) {
            wrap.removeClass('open')
            return
        }

        const datos = new FormData()
        datos.append('idPermiso', dt_row.IdPermiso)
        datos.append('codigoEstado', codigoNuevo)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'cambiar-estado',
                data: datos,
                successMsg: 'Estado actualizado correctamente.',
            })
            dt_row.CodigoEstado = data.data
            rowApi.data(dt_row).draw(false)
            actualizarContadoresPermiso()
        } catch (err) {
            console.error('Error al procesar:', err)
        } finally {
            wrap.removeClass('open')
        }
    })

    dtEvents.on('click', '.btn-action-new.delete', function () {
        const objectBtn = $(this)
        const dt_row = dt_permiso.row(objectBtn.closest('tr')).data()
        const datos = new FormData()
        datos.append('idPermiso', dt_row.IdPermiso)

        Swal.fire({
            icon: "warning",
            title: "Confirmación eliminación",
            text: "¿Está seguro de eliminar el permiso seleccionado?",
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
                        successMsg: 'El permiso se eliminó correctamente.',
                    })
                    dt_permiso.ajax.reload(function () { actualizarContadoresPermiso() }, false)
                } catch (err) {
                    console.error('Error al procesar:', err)
                }
            }
        })
    })

    dtEvents.on('click', '.btn-action-new.edit', async function () {
        const objectBtn = $(this)
        const dt_row = dt_permiso.row(objectBtn.closest('tr')).data()
        idPermiso = dt_row.IdPermiso

        const datos = new FormData()
        datos.append('idPermiso', idPermiso)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'buscar',
                data: datos,
                spinnerBtn: objectBtn,
            })
            const reg = data.data
            $('#codigoPermiso').val(reg.CodigoPermiso)
            $('#descripcion').val(reg.Descripcion)
            abrirModal(true)
        } catch (err) {
            console.error('Error al procesar:', err)
        }
    })

    $('#formPermiso').validate({
        rules: {
            codigoPermiso: {
                required: true,
                maxlength: 50,
                remote: {
                    url: baseUrl + 'verificar-codigo',
                    type: 'post',
                    dataType: 'json',
                    data: {
                        codigoPermiso: function () { return $('#codigoPermiso').val() },
                        idPermiso: function () { return idPermiso }
                    }
                }
            },
            descripcion: {required: true, maxlength: 500}
        },
        messages: {
            codigoPermiso: {
                required: 'Debe ingresar el código del permiso',
                maxlength: 'Máximo 50 caracteres',
                remote: 'El código de permiso ya se encuentra registrado'
            },
            descripcion: {required: 'Debe ingresar la descripción del permiso', maxlength: 'Máximo 500 caracteres'}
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
