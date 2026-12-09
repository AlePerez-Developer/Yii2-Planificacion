let menuFiltroTexto = ''
let menuFiltroCodigoEstado = ''

function menuEstadoDesdeEtiqueta(etiqueta) {
    const texto = (etiqueta || '').trim().toLowerCase()
    if (!texto || texto.indexOf('todos') === 0) return ''
    if (texto.indexOf('vigent') !== -1) return ESTADO_VIGENTE
    if (texto.indexOf('cancel') !== -1 || texto.indexOf('caduc') !== -1) return ESTADO_CADUCO
    return ''
}

function aplicarFiltrosTablaMenu() {
    if (typeof dt_menu === 'undefined' || !dt_menu) return
    dt_menu.draw()
}

function sincronizarFiltroEstadoMenu(codigoEstado) {
    menuFiltroCodigoEstado = codigoEstado || ''
    $('#filtroEstadoMenu').val(menuFiltroCodigoEstado)
    $('.stats .stat').removeClass('active')
    if (menuFiltroCodigoEstado) {
        $('.stats .stat').each(function () {
            const statEtiqueta = $(this).find('.stat-label').text().trim()
            if (menuEstadoDesdeEtiqueta(statEtiqueta) === menuFiltroCodigoEstado) {
                $(this).addClass('active')
            }
        })
    }
    aplicarFiltrosTablaMenu()
}

function initMenuListadoFiltros() {
    if ($.fn.dataTable.ext.search.some(function (fn) { return fn && fn.__menuListadoFiltro === true })) {
        aplicarFiltrosTablaMenu()
        return
    }

    const filtroFn = function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'tablaListaMenus') return true
        const row = dt_menu.row(dataIndex).data()
        if (!row) return true
        if (menuFiltroCodigoEstado && row.CodigoEstado !== menuFiltroCodigoEstado) return false
        if (!menuFiltroTexto) return true

        const termino = menuFiltroTexto.toLowerCase()
        const haystack = [row.Nombre || '', row.ModuloNombre || '', row.Ruta || '', row.CodigoPermiso || ''].join(' ').toLowerCase()
        return haystack.indexOf(termino) !== -1
    }
    filtroFn.__menuListadoFiltro = true
    $.fn.dataTable.ext.search.push(filtroFn)

    $('.stats').on('click', '.stat', function () {
        const codigo = menuEstadoDesdeEtiqueta($(this).find('.stat-label').text().trim())
        if ($(this).hasClass('active')) {
            sincronizarFiltroEstadoMenu('')
            return
        }
        sincronizarFiltroEstadoMenu(codigo)
    })

    $('#buscarMenu').on('input', function () {
        menuFiltroTexto = $(this).val().trim()
        aplicarFiltrosTablaMenu()
    })

    $('#filtroEstadoMenu').on('change', function () {
        sincronizarFiltroEstadoMenu($(this).val())
    })
}

$(document).ready(function () {
    const UUID_VACIO = '00000000-0000-0000-0000-000000000000'
    let idMenu = UUID_VACIO
    const baseUrl = "index.php?r=GestionUsuarios/menu/"
    const dtEvents = $('#tablaListaMenus')
    const $modal = $('#modalMenu')

    function reiniciarCampos() {
        const validator = $('#formMenu').data('validator')
        if (validator) validator.resetForm()
        $('#formMenu *').filter(':input').removeClass('is-invalid is-valid')
        $('#formMenu').trigger('reset')
        $('#idModulo').val(null).trigger('change')
        $('#icono').val('fas fa-bars')
        idMenu = UUID_VACIO
    }

    function abrirModal(esEdicion) {
        $('#menuModalTitulo').text(esEdicion ? 'Edición de menú' : 'Nuevo menú')
        $modal.modal('show')
    }

    function cerrarModal() {
        reiniciarCampos()
        $modal.modal('hide')
    }

    async function guardarFormulario(opciones) {
        if (!$('#formMenu').valid()) return false

        const datos = new FormData()
        datos.append('idMenu', idMenu)
        datos.append('idModulo', $('#idModulo').val() || '')
        datos.append('nombre', $('#nombre').val())
        datos.append('ruta', $('#ruta').val())
        datos.append('icono', $('#icono').val())
        datos.append('codigoPermiso', $('#codigoPermiso').val())

        const esEdicion = idMenu !== UUID_VACIO
        const accion = esEdicion ? 'actualizar' : 'guardar'

        try {
            await ajaxPromise({
                url: baseUrl + accion,
                data: datos,
                spinnerBtn: opciones.spinnerBtn,
                cancelBtn: opciones.cerrarAlExito ? $('#btnCancelar') : null,
                successMsg: `Los datos del menú se ${accion}ron correctamente.`,
                reloadTable: typeof dt_menu !== 'undefined' ? dt_menu : null,
                onSuccess: function () {
                    if (typeof actualizarContadoresMenu === 'function') actualizarContadoresMenu()
                    if (opciones.continuar) {
                        reiniciarCampos()
                        $('#menuModalTitulo').text('Nuevo menú')
                    }
                }
            })
            return true
        } catch (err) {
            console.error('Error al procesar:', err)
            return false
        }
    }

    $('#btnNuevoMenu').on('click', function () {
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
        cerrarMenusEstadoMenu()
        wrap.toggleClass('open', !abierto)
    })

    dtEvents.on('click', '.estado-menu', function (e) { e.stopPropagation() })

    dtEvents.on('click', '.estado-option', async function (e) {
        e.preventDefault()
        e.stopPropagation()

        const option = $(this)
        const wrap = option.closest('.estado-wrap')
        const rowApi = dt_menu.row(option.closest('tr'))
        const dt_row = rowApi.data()
        const codigoNuevo = option.data('estado')

        if (!dt_row || codigoNuevo === dt_row.CodigoEstado) {
            wrap.removeClass('open')
            return
        }

        const datos = new FormData()
        datos.append('idMenu', dt_row.IdMenu)
        datos.append('codigoEstado', codigoNuevo)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'cambiar-estado',
                data: datos,
                successMsg: 'Estado actualizado correctamente.',
            })
            dt_row.CodigoEstado = data.data
            rowApi.data(dt_row).draw(false)
            actualizarContadoresMenu()
        } catch (err) {
            console.error('Error al procesar:', err)
        } finally {
            wrap.removeClass('open')
        }
    })

    dtEvents.on('click', '.btn-action-new.delete', function () {
        const objectBtn = $(this)
        const dt_row = dt_menu.row(objectBtn.closest('tr')).data()
        const datos = new FormData()
        datos.append('idMenu', dt_row.IdMenu)

        Swal.fire({
            icon: "warning",
            title: "Confirmación eliminación",
            text: "¿Está seguro de eliminar el menú seleccionado?",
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
                        successMsg: 'El menú se eliminó correctamente.',
                    })
                    dt_menu.ajax.reload(function () { actualizarContadoresMenu() }, false)
                } catch (err) {
                    console.error('Error al procesar:', err)
                }
            }
        })
    })

    dtEvents.on('click', '.btn-action-new.edit', async function () {
        const objectBtn = $(this)
        const dt_row = dt_menu.row(objectBtn.closest('tr')).data()
        idMenu = dt_row.IdMenu

        const datos = new FormData()
        datos.append('idMenu', idMenu)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'buscar',
                data: datos,
                spinnerBtn: objectBtn,
            })
            const reg = data.data
            $('#idModulo').val(reg.IdModulo).trigger('change')
            $('#nombre').val(reg.Nombre)
            $('#ruta').val(reg.Ruta)
            $('#icono').val(reg.Icono || 'fas fa-bars')
            $('#codigoPermiso').val(reg.CodigoPermiso)
            abrirModal(true)
        } catch (err) {
            console.error('Error al procesar:', err)
        }
    })

    $('#formMenu').validate({
        rules: {
            idModulo: {required: true},
            nombre: {required: true, maxlength: 500},
            icono: {required: true, maxlength: 50},
            ruta: {maxlength: 500},
            codigoPermiso: {maxlength: 50}
        },
        messages: {
            idModulo: {required: 'Debe seleccionar un módulo'},
            nombre: {required: 'Debe ingresar el nombre del menú', maxlength: 'Máximo 500 caracteres'},
            icono: {required: 'Debe ingresar el ícono', maxlength: 'Máximo 50 caracteres'}
        },
        errorElement: "div",
        errorPlacement: function (error, element) {
            error.addClass("invalid-feedback")
            if (element.hasClass('select2-hidden-accessible')) {
                error.insertAfter(element.next('.select2-container'))
            } else {
                error.insertAfter(element)
            }
        },
        highlight: function (element) {
            $(element).addClass("is-invalid").removeClass("is-valid")
        },
        unhighlight: function (element) {
            $(element).addClass("is-valid").removeClass("is-invalid")
        }
    })
})
