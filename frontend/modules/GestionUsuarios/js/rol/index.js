let rolFiltroTexto = ''
let rolFiltroCodigoEstado = ''

function rolEstadoDesdeEtiqueta(etiqueta) {
    const texto = (etiqueta || '').trim().toLowerCase()
    if (!texto || texto.indexOf('todos') === 0) return ''
    if (texto.indexOf('vigent') !== -1) return ESTADO_VIGENTE
    if (texto.indexOf('cancel') !== -1 || texto.indexOf('caduc') !== -1) return ESTADO_CADUCO
    return ''
}

function aplicarFiltrosTablaRol() {
    if (typeof dt_rol === 'undefined' || !dt_rol) return
    dt_rol.draw()
}

function sincronizarFiltroEstadoRol(codigoEstado) {
    rolFiltroCodigoEstado = codigoEstado || ''
    $('#filtroEstadoRol').val(rolFiltroCodigoEstado)
    $('.stats .stat').removeClass('active')
    if (rolFiltroCodigoEstado) {
        $('.stats .stat').each(function () {
            const statEtiqueta = $(this).find('.stat-label').text().trim()
            if (rolEstadoDesdeEtiqueta(statEtiqueta) === rolFiltroCodigoEstado) {
                $(this).addClass('active')
            }
        })
    }
    aplicarFiltrosTablaRol()
}

function initRolListadoFiltros() {
    if ($.fn.dataTable.ext.search.some(function (fn) { return fn && fn.__rolListadoFiltro === true })) {
        aplicarFiltrosTablaRol()
        return
    }

    const filtroFn = function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'tablaListaRoles') return true
        const row = dt_rol.row(dataIndex).data()
        if (!row) return true
        if (rolFiltroCodigoEstado && row.CodigoEstado !== rolFiltroCodigoEstado) return false
        if (!rolFiltroTexto) return true
        return (row.Rol || '').toLowerCase().indexOf(rolFiltroTexto.toLowerCase()) !== -1
    }
    filtroFn.__rolListadoFiltro = true
    $.fn.dataTable.ext.search.push(filtroFn)

    $('.stats').on('click', '.stat', function () {
        const codigo = rolEstadoDesdeEtiqueta($(this).find('.stat-label').text().trim())
        if ($(this).hasClass('active')) {
            sincronizarFiltroEstadoRol('')
            return
        }
        sincronizarFiltroEstadoRol(codigo)
    })

    $('#buscarRol').on('input', function () {
        rolFiltroTexto = $(this).val().trim()
        aplicarFiltrosTablaRol()
    })

    $('#filtroEstadoRol').on('change', function () {
        sincronizarFiltroEstadoRol($(this).val())
    })
}

$(document).ready(function () {
    const UUID_VACIO = '00000000-0000-0000-0000-000000000000'
    let idRol = UUID_VACIO
    const baseUrl = "index.php?r=GestionUsuarios/rol/"
    const dtEvents = $('#tablaListaRoles')
    const $modal = $('#modalRol')

    function reiniciarCampos() {
        const validator = $('#formRol').data('validator')
        if (validator) validator.resetForm()
        $('#formRol *').filter(':input').removeClass('is-invalid is-valid')
        $('#formRol').trigger('reset')
        idRol = UUID_VACIO
    }

    function abrirModal(esEdicion) {
        $('#rolModalTitulo').text(esEdicion ? 'Edición de rol' : 'Nuevo rol')
        $modal.modal('show')
    }

    function cerrarModal() {
        reiniciarCampos()
        $modal.modal('hide')
    }

    async function guardarFormulario(opciones) {
        if (!$('#formRol').valid()) return false

        const datos = new FormData()
        datos.append('idRol', idRol)
        datos.append('rol', $('#rol').val())

        const esEdicion = idRol !== UUID_VACIO
        const accion = esEdicion ? 'actualizar' : 'guardar'

        try {
            await ajaxPromise({
                url: baseUrl + accion,
                data: datos,
                spinnerBtn: opciones.spinnerBtn,
                cancelBtn: opciones.cerrarAlExito ? $('#btnCancelar') : null,
                successMsg: `Los datos del rol se ${accion}ron correctamente.`,
                reloadTable: typeof dt_rol !== 'undefined' ? dt_rol : null,
                onSuccess: function () {
                    if (typeof actualizarContadoresRol === 'function') actualizarContadoresRol()
                    if (opciones.continuar) {
                        reiniciarCampos()
                        $('#rolModalTitulo').text('Nuevo rol')
                    }
                }
            })
            return true
        } catch (err) {
            console.error('Error al procesar:', err)
            return false
        }
    }

    $('#btnNuevoRol').on('click', function () {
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
        cerrarMenusEstadoRol()
        wrap.toggleClass('open', !abierto)
    })

    dtEvents.on('click', '.estado-menu', function (e) { e.stopPropagation() })

    dtEvents.on('click', '.estado-option', async function (e) {
        e.preventDefault()
        e.stopPropagation()

        const option = $(this)
        const wrap = option.closest('.estado-wrap')
        const rowApi = dt_rol.row(option.closest('tr'))
        const dt_row = rowApi.data()
        const codigoNuevo = option.data('estado')

        if (!dt_row || codigoNuevo === dt_row.CodigoEstado) {
            wrap.removeClass('open')
            return
        }

        const datos = new FormData()
        datos.append('idRol', dt_row.IdRol)
        datos.append('codigoEstado', codigoNuevo)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'cambiar-estado',
                data: datos,
                successMsg: 'Estado actualizado correctamente.',
            })
            dt_row.CodigoEstado = data.data
            rowApi.data(dt_row).draw(false)
            actualizarContadoresRol()
        } catch (err) {
            console.error('Error al procesar:', err)
        } finally {
            wrap.removeClass('open')
        }
    })

    dtEvents.on('click', '.btn-action-new.delete', function () {
        const objectBtn = $(this)
        const dt_row = dt_rol.row(objectBtn.closest('tr')).data()
        const datos = new FormData()
        datos.append('idRol', dt_row.IdRol)

        Swal.fire({
            icon: "warning",
            title: "Confirmación eliminación",
            text: "¿Está seguro de eliminar el rol seleccionado?",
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
                        successMsg: 'El rol se eliminó correctamente.',
                    })
                    dt_rol.ajax.reload(function () { actualizarContadoresRol() }, false)
                } catch (err) {
                    console.error('Error al procesar:', err)
                }
            }
        })
    })

    dtEvents.on('click', '.btn-action-new.edit', async function () {
        const objectBtn = $(this)
        const dt_row = dt_rol.row(objectBtn.closest('tr')).data()
        idRol = dt_row.IdRol

        const datos = new FormData()
        datos.append('idRol', idRol)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'buscar',
                data: datos,
                spinnerBtn: objectBtn,
            })
            $('#rol').val(data.data.Rol)
            abrirModal(true)
        } catch (err) {
            console.error('Error al procesar:', err)
        }
    })

    $('#formRol').validate({
        rules: {
            rol: {
                required: true,
                minlength: 2,
                maxlength: 500,
                remote: {
                    url: baseUrl + 'verificar-codigo',
                    type: 'post',
                    dataType: 'json',
                    data: {
                        rol: function () { return $('#rol').val() },
                        idRol: function () { return idRol }
                    }
                }
            }
        },
        messages: {
            rol: {
                required: 'Debe ingresar el nombre del rol',
                minlength: 'Debe tener al menos 2 caracteres',
                maxlength: 'Máximo 500 caracteres',
                remote: 'El nombre del rol ya se encuentra registrado'
            }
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
