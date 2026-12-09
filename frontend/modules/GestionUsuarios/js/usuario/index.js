let usuarioFiltroTexto = ''
let usuarioFiltroCodigoEstado = ''

function usuarioEstadoDesdeEtiqueta(etiqueta) {
    const texto = (etiqueta || '').trim().toLowerCase()
    if (!texto || texto.indexOf('todos') === 0) return ''
    if (texto.indexOf('vigent') !== -1) return ESTADO_VIGENTE
    if (texto.indexOf('cancel') !== -1 || texto.indexOf('caduc') !== -1) return ESTADO_CADUCO
    return ''
}

function aplicarFiltrosTablaUsuario() {
    if (typeof dt_usuario === 'undefined' || !dt_usuario) return
    dt_usuario.draw()
}

function sincronizarFiltroEstadoUsuario(codigoEstado) {
    usuarioFiltroCodigoEstado = codigoEstado || ''
    $('#filtroEstadoUsuario').val(usuarioFiltroCodigoEstado)
    $('.stats .stat').removeClass('active')
    if (usuarioFiltroCodigoEstado) {
        $('.stats .stat').each(function () {
            const statEtiqueta = $(this).find('.stat-label').text().trim()
            if (usuarioEstadoDesdeEtiqueta(statEtiqueta) === usuarioFiltroCodigoEstado) {
                $(this).addClass('active')
            }
        })
    }
    aplicarFiltrosTablaUsuario()
}

function initUsuarioListadoFiltros() {
    if ($.fn.dataTable.ext.search.some(function (fn) { return fn && fn.__usuarioListadoFiltro === true })) {
        aplicarFiltrosTablaUsuario()
        return
    }

    const filtroFn = function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'tablaListaUsuarios') return true
        const row = dt_usuario.row(dataIndex).data()
        if (!row) return true
        if (usuarioFiltroCodigoEstado && row.CodigoEstado !== usuarioFiltroCodigoEstado) return false
        if (!usuarioFiltroTexto) return true

        const termino = usuarioFiltroTexto.toLowerCase()
        const haystack = [
            row.CodigoUsuario || '',
            row.Nick || '',
            row.IdPersona || '',
            row.NombrePersona || '',
            row.TokenPortal || ''
        ].join(' ').toLowerCase()
        return haystack.indexOf(termino) !== -1
    }
    filtroFn.__usuarioListadoFiltro = true
    $.fn.dataTable.ext.search.push(filtroFn)

    $('.stats').on('click', '.stat', function () {
        const codigo = usuarioEstadoDesdeEtiqueta($(this).find('.stat-label').text().trim())
        if ($(this).hasClass('active')) {
            sincronizarFiltroEstadoUsuario('')
            return
        }
        sincronizarFiltroEstadoUsuario(codigo)
    })

    $('#buscarUsuario').on('input', function () {
        usuarioFiltroTexto = $(this).val().trim()
        aplicarFiltrosTablaUsuario()
    })

    $('#filtroEstadoUsuario').on('change', function () {
        sincronizarFiltroEstadoUsuario($(this).val())
    })
}

$(document).ready(function () {
    const UUID_VACIO = '00000000-0000-0000-0000-000000000000'
    let idUsuario = UUID_VACIO
    const baseUrl = "index.php?r=GestionUsuarios/usuario/"
    const dtEvents = $('#tablaListaUsuarios')
    const $modal = $('#modalUsuario')

    function reiniciarCampos() {
        const validator = $('#formUsuario').data('validator')
        if (validator) validator.resetForm()
        $('#formUsuario *').filter(':input').removeClass('is-invalid is-valid')
        $('#formUsuario').trigger('reset')
        idUsuario = UUID_VACIO
    }

    function abrirModal(esEdicion) {
        $('#usuarioModalTitulo').text(esEdicion ? 'Edición de usuario' : 'Nuevo usuario')
        $modal.modal('show')
    }

    function cerrarModal() {
        reiniciarCampos()
        $modal.modal('hide')
    }

    async function guardarFormulario(opciones) {
        if (!$('#formUsuario').valid()) return false

        const datos = new FormData()
        datos.append('idUsuario', idUsuario)
        datos.append('idPersona', $('#idPersona').val())
        datos.append('codigoUsuario', $('#codigoUsuario').val())
        datos.append('nick', $('#nick').val())
        datos.append('tokenPortal', $('#tokenPortal').val())

        const esEdicion = idUsuario !== UUID_VACIO
        const accion = esEdicion ? 'actualizar' : 'guardar'

        try {
            await ajaxPromise({
                url: baseUrl + accion,
                data: datos,
                spinnerBtn: opciones.spinnerBtn,
                cancelBtn: opciones.cerrarAlExito ? $('#btnCancelar') : null,
                successMsg: `Los datos del usuario se ${accion}ron correctamente.`,
                reloadTable: typeof dt_usuario !== 'undefined' ? dt_usuario : null,
                onSuccess: function () {
                    if (typeof actualizarContadoresUsuario === 'function') actualizarContadoresUsuario()
                    if (opciones.continuar) {
                        reiniciarCampos()
                        $('#usuarioModalTitulo').text('Nuevo usuario')
                    }
                }
            })
            return true
        } catch (err) {
            console.error('Error al procesar:', err)
            return false
        }
    }

    $('#btnNuevoUsuario').on('click', function () {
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
        cerrarMenusEstadoUsuario()
        wrap.toggleClass('open', !abierto)
    })

    dtEvents.on('click', '.estado-menu', function (e) { e.stopPropagation() })

    dtEvents.on('click', '.estado-option', async function (e) {
        e.preventDefault()
        e.stopPropagation()

        const option = $(this)
        const wrap = option.closest('.estado-wrap')
        const rowApi = dt_usuario.row(option.closest('tr'))
        const dt_row = rowApi.data()
        const codigoNuevo = option.data('estado')

        if (!dt_row || codigoNuevo === dt_row.CodigoEstado) {
            wrap.removeClass('open')
            return
        }

        const datos = new FormData()
        datos.append('idUsuario', dt_row.IdUsuario)
        datos.append('codigoEstado', codigoNuevo)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'cambiar-estado',
                data: datos,
                successMsg: 'Estado actualizado correctamente.',
            })
            dt_row.CodigoEstado = data.data
            rowApi.data(dt_row).draw(false)
            actualizarContadoresUsuario()
        } catch (err) {
            console.error('Error al procesar:', err)
        } finally {
            wrap.removeClass('open')
        }
    })

    dtEvents.on('click', '.btn-action-new.delete', function () {
        const objectBtn = $(this)
        const dt_row = dt_usuario.row(objectBtn.closest('tr')).data()
        const datos = new FormData()
        datos.append('idUsuario', dt_row.IdUsuario)

        Swal.fire({
            icon: "warning",
            title: "Confirmación eliminación",
            text: "¿Está seguro de eliminar el usuario seleccionado?",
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
                        successMsg: 'El usuario se eliminó correctamente.',
                    })
                    dt_usuario.ajax.reload(function () { actualizarContadoresUsuario() }, false)
                } catch (err) {
                    console.error('Error al procesar:', err)
                }
            }
        })
    })

    dtEvents.on('click', '.btn-action-new.edit', async function () {
        const objectBtn = $(this)
        const dt_row = dt_usuario.row(objectBtn.closest('tr')).data()
        idUsuario = dt_row.IdUsuario

        const datos = new FormData()
        datos.append('idUsuario', idUsuario)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'buscar',
                data: datos,
                spinnerBtn: objectBtn,
            })
            const reg = data.data
            $('#idPersona').val(reg.IdPersona)
            $('#codigoUsuario').val(reg.CodigoUsuario)
            $('#nick').val(reg.Nick)
            $('#tokenPortal').val(reg.TokenPortal)
            abrirModal(true)
        } catch (err) {
            console.error('Error al procesar:', err)
        }
    })

    $('#formUsuario').validate({
        rules: {
            idPersona: {required: true, maxlength: 50},
            codigoUsuario: {
                required: true,
                maxlength: 50,
                remote: {
                    url: baseUrl + 'verificar-codigo',
                    type: 'post',
                    dataType: 'json',
                    data: {
                        codigoUsuario: function () { return $('#codigoUsuario').val() },
                        idUsuario: function () { return idUsuario }
                    }
                }
            },
            nick: {required: true, maxlength: 500},
            tokenPortal: {required: true, maxlength: 500}
        },
        messages: {
            idPersona: {required: 'Debe ingresar el identificador de persona', maxlength: 'Máximo 50 caracteres'},
            codigoUsuario: {
                required: 'Debe ingresar el código de usuario',
                maxlength: 'Máximo 50 caracteres',
                remote: 'El código de usuario ya se encuentra en uso'
            },
            nick: {required: 'Debe ingresar el nick del usuario', maxlength: 'Máximo 500 caracteres'},
            tokenPortal: {required: 'Debe ingresar el token del portal', maxlength: 'Máximo 500 caracteres'}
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
