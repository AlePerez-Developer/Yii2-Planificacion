let entornoFiltroTexto = ''
let entornoFiltroCodigoEstado = ''

function entornoEstadoDesdeEtiqueta(etiqueta) {
    const texto = (etiqueta || '').trim().toLowerCase()
    if (!texto || texto.indexOf('todos') === 0) return ''
    if (texto.indexOf('vigent') !== -1) return ESTADO_VIGENTE
    if (texto.indexOf('cancel') !== -1 || texto.indexOf('caduc') !== -1) return ESTADO_CADUCO
    return ''
}

function aplicarFiltrosTablaEntorno() {
    if (typeof dt_entorno === 'undefined' || !dt_entorno) return
    dt_entorno.draw()
}

function sincronizarFiltroEstadoEntorno(codigoEstado) {
    entornoFiltroCodigoEstado = codigoEstado || ''
    $('#filtroEstadoEntorno').val(entornoFiltroCodigoEstado)
    $('.stats .stat').removeClass('active')
    if (entornoFiltroCodigoEstado) {
        $('.stats .stat').each(function () {
            const statEtiqueta = $(this).find('.stat-label').text().trim()
            if (entornoEstadoDesdeEtiqueta(statEtiqueta) === entornoFiltroCodigoEstado) {
                $(this).addClass('active')
            }
        })
    }
    aplicarFiltrosTablaEntorno()
}

function initEntornoListadoFiltros() {
    if ($.fn.dataTable.ext.search.some(function (fn) { return fn && fn.__entornoListadoFiltro === true })) {
        aplicarFiltrosTablaEntorno()
        return
    }

    const filtroFn = function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'tablaListaEntorno') return true
        const row = dt_entorno.row(dataIndex).data()
        if (!row) return true
        if (entornoFiltroCodigoEstado && row.CodigoEstado !== entornoFiltroCodigoEstado) return false
        if (!entornoFiltroTexto) return true

        const termino = entornoFiltroTexto.toLowerCase()
        const haystack = [
            row.CodigoUsuario || '',
            row.Nick || '',
            row.IdPersona || '',
            row.NombrePersona || '',
            row.ModuloNombre || '',
            row.Gestion || '',
            row.EstadoPoaCodigo || '',
            row.EstadoPoaDescripcion || '',
            row.UnidadCompuesta || ''
        ].join(' ').toLowerCase()
        return haystack.indexOf(termino) !== -1
    }
    filtroFn.__entornoListadoFiltro = true
    $.fn.dataTable.ext.search.push(filtroFn)

    $('.stats').on('click', '.stat', function () {
        const codigo = entornoEstadoDesdeEtiqueta($(this).find('.stat-label').text().trim())
        if ($(this).hasClass('active')) {
            sincronizarFiltroEstadoEntorno('')
            return
        }
        sincronizarFiltroEstadoEntorno(codigo)
    })

    $('#buscarEntorno').on('input', function () {
        entornoFiltroTexto = $(this).val().trim()
        aplicarFiltrosTablaEntorno()
    })

    $('#filtroEstadoEntorno').on('change', function () {
        sincronizarFiltroEstadoEntorno($(this).val())
    })
}

$(document).ready(function () {
    const UUID_VACIO = '00000000-0000-0000-0000-000000000000'
    let idRelacion = UUID_VACIO
    const baseUrl = "index.php?r=GestionUsuarios/usuario-entorno/"
    const dtEvents = $('#tablaListaEntorno')
    const $modal = $('#modalEntorno')

    function reiniciarCampos() {
        const validator = $('#formEntorno').data('validator')
        if (validator) validator.resetForm()
        $('#formEntorno *').filter(':input').removeClass('is-invalid is-valid')
        $('#formEntorno').trigger('reset')
        $('#idUsuario, #idModulo, #idGestion, #idEstadoPoa, #idUe').val(null).trigger('change')
        idRelacion = UUID_VACIO
    }

    function abrirModal(esEdicion) {
        $('#entornoModalTitulo').text(esEdicion ? 'Editar permiso de entorno' : 'Nueva asignación de entorno')
        $modal.modal('show')
    }

    function cerrarModal() {
        reiniciarCampos()
        $modal.modal('hide')
    }

    async function guardarFormulario(opciones) {
        if (!$('#formEntorno').valid()) return false

        const datos = new FormData()
        datos.append('idRelacion', idRelacion)
        datos.append('idUsuario', $('#idUsuario').val() || '')
        datos.append('idModulo', $('#idModulo').val() || '')
        datos.append('idGestion', $('#idGestion').val() || '')
        datos.append('idEstadoPoa', $('#idEstadoPoa').val() || '')
        datos.append('idUe', $('#idUe').val() || '')

        const esEdicion = idRelacion !== UUID_VACIO
        const accion = esEdicion ? 'actualizar' : 'guardar'

        try {
            await ajaxPromise({
                url: baseUrl + accion,
                data: datos,
                spinnerBtn: opciones.spinnerBtn,
                cancelBtn: opciones.cerrarAlExito ? $('#btnCancelar') : null,
                successMsg: `La asignación de entorno se ${accion === 'guardar' ? 'guardó' : 'actualizó'} correctamente.`,
                reloadTable: typeof dt_entorno !== 'undefined' ? dt_entorno : null,
                onSuccess: function () {
                    if (typeof actualizarContadoresEntorno === 'function') actualizarContadoresEntorno()
                    if (opciones.continuar) {
                        reiniciarCampos()
                        $('#entornoModalTitulo').text('Nueva asignación de entorno')
                    }
                }
            })
            return true
        } catch (err) {
            console.error('Error al procesar:', err)
            return false
        }
    }

    $('#btnNuevoEntorno').on('click', function () {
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
        cerrarMenusEstadoEntorno()
        wrap.toggleClass('open', !abierto)
    })

    dtEvents.on('click', '.estado-menu', function (e) { e.stopPropagation() })

    dtEvents.on('click', '.estado-option', async function (e) {
        e.preventDefault()
        e.stopPropagation()

        const option = $(this)
        const wrap = option.closest('.estado-wrap')
        const rowApi = dt_entorno.row(option.closest('tr'))
        const dt_row = rowApi.data()
        const codigoNuevo = option.data('estado')

        if (!dt_row || codigoNuevo === dt_row.CodigoEstado) {
            wrap.removeClass('open')
            return
        }

        const datos = new FormData()
        datos.append('idRelacion', dt_row.IdRelacion)
        datos.append('codigoEstado', codigoNuevo)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'cambiar-estado',
                data: datos,
                successMsg: 'Estado actualizado correctamente.',
            })
            dt_row.CodigoEstado = data.data
            rowApi.data(dt_row).draw(false)
            actualizarContadoresEntorno()
        } catch (err) {
            console.error('Error al procesar:', err)
        } finally {
            wrap.removeClass('open')
        }
    })

    dtEvents.on('click', '.btn-action-new.delete', function () {
        const objectBtn = $(this)
        const dt_row = dt_entorno.row(objectBtn.closest('tr')).data()
        const datos = new FormData()
        datos.append('idRelacion', dt_row.IdRelacion)

        Swal.fire({
            icon: "warning",
            title: "Confirmación eliminación",
            text: "¿Está seguro de eliminar esta asignación de entorno?",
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
                        successMsg: 'La asignación se eliminó correctamente.',
                    })
                    dt_entorno.ajax.reload(function () { actualizarContadoresEntorno() }, false)
                } catch (err) {
                    console.error('Error al procesar:', err)
                }
            }
        })
    })

    dtEvents.on('click', '.btn-action-new.edit', async function () {
        const objectBtn = $(this)
        const dt_row = dt_entorno.row(objectBtn.closest('tr')).data()
        idRelacion = dt_row.IdRelacion

        const datos = new FormData()
        datos.append('idRelacion', idRelacion)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'buscar',
                data: datos,
                spinnerBtn: objectBtn,
            })
            const reg = data.data
            $('#idUsuario').val(reg.IdUsuario).trigger('change')
            $('#idModulo').val(reg.IdModulo).trigger('change')
            $('#idGestion').val(reg.IdGestion).trigger('change')
            $('#idEstadoPoa').val(reg.IdEstadoPoa).trigger('change')
            $('#idUe').val(reg.IdUe).trigger('change')
            abrirModal(true)
        } catch (err) {
            console.error('Error al procesar:', err)
        }
    })

    $('#formEntorno').validate({
        rules: {
            idUsuario: {required: true},
            idModulo: {required: true},
            idGestion: {required: true},
            idEstadoPoa: {required: true},
            idUe: {required: true}
        },
        messages: {
            idUsuario: {required: 'Debe seleccionar un usuario'},
            idModulo: {required: 'Debe seleccionar un módulo'},
            idGestion: {required: 'Debe seleccionar una gestión'},
            idEstadoPoa: {required: 'Debe seleccionar un estado POA'},
            idUe: {required: 'Debe seleccionar una unidad ejecutora'}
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
