let aippaFiltroTexto = ''
let aippaFiltroCodigoEstado = ''

function codigoEstadoDesdeEtiquetaAippa(etiqueta) {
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

function aplicarFiltrosTablaAippa() {
    if (typeof dt_asignacion === 'undefined' || !dt_asignacion) {
        return
    }
    dt_asignacion.draw()
}

function sincronizarFiltroEstadoAippa(codigoEstado) {
    aippaFiltroCodigoEstado = codigoEstado || ''
    $('#filtroEstadoAsignacion').val(aippaFiltroCodigoEstado)
    $('.stats .stat').removeClass('active')
    if (aippaFiltroCodigoEstado) {
        $('.stats .stat').each(function () {
            const statEtiqueta = $(this).find('.stat-label').text().trim()
            if (codigoEstadoDesdeEtiquetaAippa(statEtiqueta) === aippaFiltroCodigoEstado) {
                $(this).addClass('active')
            }
        })
    }
    aplicarFiltrosTablaAippa()
}

function textoBusquedaAippa(row) {
    return [
        row.IndicadorCodigo,
        row.IndicadorDescripcion,
        row.ProgramaCodigo,
        row.ProgramaDescripcion,
        row.ProyectoCodigo,
        row.ProyectoDescripcion,
        row.ActividadCodigo,
        row.ActividadDescripcion
    ].join(' ').toLowerCase()
}

function initAippaListadoFiltros() {
    if ($.fn.dataTable.ext.search.some(function (fn) {
        return fn && fn.__aippaListadoFiltro === true
    })) {
        aplicarFiltrosTablaAippa()
        return
    }

    const filtroFn = function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'tablaListaAsignaciones') {
            return true
        }

        const row = dt_asignacion.row(dataIndex).data()
        if (!row) {
            return true
        }

        if (aippaFiltroCodigoEstado && row.CodigoEstado !== aippaFiltroCodigoEstado) {
            return false
        }

        if (!aippaFiltroTexto) {
            return true
        }

        return textoBusquedaAippa(row).indexOf(aippaFiltroTexto.toLowerCase()) !== -1
    }
    filtroFn.__aippaListadoFiltro = true
    $.fn.dataTable.ext.search.push(filtroFn)

    $('.stats').on('click', '.stat', function () {
        const etiqueta = $(this).find('.stat-label').text().trim()
        const codigo = codigoEstadoDesdeEtiquetaAippa(etiqueta)

        if ($(this).hasClass('active')) {
            sincronizarFiltroEstadoAippa('')
            return
        }

        sincronizarFiltroEstadoAippa(codigo)
    })

    $('#buscarAsignacion').on('input', function () {
        aippaFiltroTexto = $(this).val().trim()
        aplicarFiltrosTablaAippa()
    })

    $('#filtroEstadoAsignacion').on('change', function () {
        sincronizarFiltroEstadoAippa($(this).val())
    })
}

$(document).ready(function () {
    const ID_EMPTY_GUID = '00000000-0000-0000-0000-000000000000'
    let idAsignacion = ID_EMPTY_GUID
    const aippaCfg = window.aippaConfig || {tipo: 'estrategico', idGestion: ''}
    const baseUrl = 'index.php?r=Planificacion/indicador-programa-proyecto-actividad/'

    function appendAippaContext(datos) {
        datos.append('tipo', aippaCfg.tipo || 'estrategico')
        datos.append('idGestion', aippaCfg.idGestion || '')
    }
    const dtEvents = $('#tablaListaAsignaciones')
    const $modalAsignacion = $('#modalAsignacion')

    function reiniciarCampos() {
        const validator = $('#formAsignacion').data('validator')
        if (validator) {
            validator.resetForm()
        }
        $('#formAsignacion *').filter(':input').each(function () {
            $(this).removeClass('is-invalid is-valid')
        })
        $('#formAsignacion .select2-selection').removeClass('is-invalid')
        $('#formAsignacion').trigger('reset')

        if (typeof aippa_s2Indicador !== 'undefined') {
            aippa_s2Indicador.val(null).trigger('change')
        }
        if (typeof aippa_s2Programa !== 'undefined') {
            aippa_s2Programa.val(null).trigger('change')
        }
        if (typeof aippa_s2Proyecto !== 'undefined') {
            aippa_s2Proyecto.val(null).trigger('change').prop('disabled', true)
        }
        if (typeof aippa_s2Actividad !== 'undefined') {
            aippa_s2Actividad.val(null).trigger('change').prop('disabled', true)
        }

        idAsignacion = ID_EMPTY_GUID
    }

    function mensajeAccion(accion) {
        const mensajes = {
            guardar: 'La asignación se guardó correctamente.',
            actualizar: 'La asignación se actualizó correctamente.',
            eliminar: 'La asignación se eliminó correctamente.'
        }
        return mensajes[accion] || 'Proceso realizado correctamente.'
    }

    function tituloModalAippa(esEdicion) {
        return esEdicion ? 'Edición de datos' : 'Ingreso de datos'
    }

    function abrirModalAippa(esEdicion) {
        $('#aippaModalTitulo').text(tituloModalAippa(esEdicion))
        $modalAsignacion.modal('show')
    }

    function cerrarModalAippa() {
        reiniciarCampos()
        $modalAsignacion.modal('hide')
    }

    async function guardarFormularioAippa(opciones) {
        const btn = opciones.spinnerBtn
        const cerrarAlExito = !!opciones.cerrarAlExito
        const continuar = !!opciones.continuar

        if (!$('#formAsignacion').valid()) {
            return false
        }

        const datos = new FormData()
        datos.append('idAsignacion', idAsignacion)
        datos.append('idIndicador', aippa_s2Indicador.val() || '')
        datos.append('idPrograma', aippa_s2Programa.val() || '')
        datos.append('idProyecto', aippa_s2Proyecto.val() || '')
        datos.append('idActividad', aippa_s2Actividad.val() || '')
        appendAippaContext(datos)

        const esEdicion = idAsignacion !== ID_EMPTY_GUID
        const accion = esEdicion ? 'actualizar' : 'guardar'

        try {
            await ajaxPromise({
                url: baseUrl + accion,
                data: datos,
                spinnerBtn: btn,
                cancelBtn: cerrarAlExito ? $('#btnCancelar') : null,
                successMsg: mensajeAccion(accion),
                reloadTable: typeof dt_asignacion !== 'undefined' ? dt_asignacion : null,
                onSuccess: function () {
                    if (typeof actualizarContadoresAippa === 'function') {
                        actualizarContadoresAippa()
                    }
                    if (continuar) {
                        reiniciarCampos()
                        $('#aippaModalTitulo').text(tituloModalAippa(false))
                    }
                }
            })
            return true
        } catch (err) {
            console.error('Error al procesar:', err)
            return false
        }
    }

    $('#btnNuevoAsignacion').on('click', function () {
        reiniciarCampos()
        abrirModalAippa(false)
    })

    $('#btnReportePdf').on('click', function () {
        const tipo = encodeURIComponent(aippaCfg.tipo || 'estrategico')
        window.open(baseUrl + 'reporte&tipo=' + tipo, '_blank')
    })

    $('#btnCancelar').on('click', function () {
        cerrarModalAippa()
    })

    $modalAsignacion.on('hidden.bs.modal', function () {
        reiniciarCampos()
    })

    $('#btnGuardar').on('click', function () {
        guardarFormularioAippa({
            spinnerBtn: $(this),
            cerrarAlExito: true,
            continuar: false
        })
    })

    $('#btnGuardarContinuar').on('click', function () {
        guardarFormularioAippa({
            spinnerBtn: $(this),
            cerrarAlExito: false,
            continuar: true
        })
    })

    aippa_s2Programa.on('change', async function () {
        const idPrograma = $(this).val()

        aippa_s2Proyecto.val(null).trigger('change')
        aippa_s2Actividad.val(null).trigger('change')

        if (idPrograma) {
            aippa_s2Proyecto.prop('disabled', false)
            aippa_s2Actividad.prop('disabled', false)
            await populateS2Proyectos(idPrograma, aippa_s2Proyecto)
            await populateS2Actividades(idPrograma, aippa_s2Actividad)
        } else {
            aippa_s2Proyecto.prop('disabled', true)
            aippa_s2Actividad.prop('disabled', true)
        }
    })

    dtEvents.on('click', '.estado-trigger', function (e) {
        e.preventDefault()
        e.stopPropagation()
        const wrap = $(this).closest('.estado-wrap')
        const abierto = wrap.hasClass('open')
        cerrarMenusEstadoAippa()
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
        const rowApi = dt_asignacion.row(tr)
        const dt_row = rowApi.data()
        const codigoNuevo = option.data('estado')

        if (!dt_row || codigoNuevo === dt_row.CodigoEstado) {
            wrap.removeClass('open')
            return
        }

        const datos = new FormData()
        datos.append('idAsignacion', dt_row.IdAsignacion)
        datos.append('codigoEstado', codigoNuevo)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'cambiar-estado',
                data: datos,
                successMsg: 'Estado actualizado correctamente.',
            })
            dt_row.CodigoEstado = data.data
            rowApi.data(dt_row).draw(false)
            actualizarContadoresAippa()
        } catch (err) {
            console.error('Error al procesar:', err)
        } finally {
            wrap.removeClass('open')
        }
    })

    dtEvents.on('click', '.btn-action-new.delete', function () {
        const objectBtn = $(this)
        const dt_row = dt_asignacion.row(objectBtn.closest('tr')).data()
        const datos = new FormData()
        datos.append('idAsignacion', dt_row.IdAsignacion)

        Swal.fire({
            icon: 'warning',
            title: 'Confirmación eliminación',
            text: '¿Está seguro de eliminar la asignación seleccionada?',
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
                        successMsg: mensajeAccion('eliminar'),
                    })
                    dt_asignacion.ajax.reload(function () {
                        actualizarContadoresAippa()
                    }, false)
                } catch (err) {
                    console.error('Error al procesar:', err)
                }
            }
        })
    })

    dtEvents.on('click', '.btn-action-new.edit', async function () {
        const objectBtn = $(this)
        const dt_row = dt_asignacion.row(objectBtn.closest('tr')).data()
        idAsignacion = dt_row.IdAsignacion

        const datos = new FormData()
        datos.append('idAsignacion', idAsignacion)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'buscar',
                data: datos,
                spinnerBtn: objectBtn,
            })
            const registro = data.data
            aippa_s2Indicador.val(registro.IdIndicador).trigger('change.select2')
            aippa_s2Programa.val(registro.IdPrograma).trigger('change.select2')

            aippa_s2Proyecto.prop('disabled', false)
            aippa_s2Actividad.prop('disabled', false)
            await populateS2Proyectos(registro.IdPrograma, aippa_s2Proyecto, registro.IdProyecto)
            await populateS2Actividades(registro.IdPrograma, aippa_s2Actividad, registro.IdActividad)

            abrirModalAippa(true)
        } catch (err) {
            console.error('Error al procesar:', err)
        }
    })

    $('#formAsignacion').validate({
        ignore: [],
        rules: {
            idIndicador: {required: true},
            idPrograma: {required: true},
            idProyecto: {required: true},
            idActividad: {required: true}
        },
        messages: {
            idIndicador: {required: 'Debe seleccionar un indicador estratégico'},
            idPrograma: {required: 'Debe seleccionar un programa'},
            idProyecto: {required: 'Debe seleccionar un proyecto'},
            idActividad: {required: 'Debe seleccionar una actividad'}
        },
        errorElement: 'div',
        errorPlacement: function (error, element) {
            error.addClass('invalid-feedback')
            if (element.hasClass('select2-hidden-accessible')) {
                error.insertAfter(element.next('.select2'))
            } else {
                error.insertAfter(element)
            }
        },
        highlight: function (element) {
            const $el = $(element)
            $el.addClass('is-invalid').removeClass('is-valid')
            if ($el.hasClass('select2-hidden-accessible')) {
                $el.next('.select2').find('.select2-selection').addClass('is-invalid')
            }
        },
        unhighlight: function (element) {
            const $el = $(element)
            $el.addClass('is-valid').removeClass('is-invalid')
            if ($el.hasClass('select2-hidden-accessible')) {
                $el.next('.select2').find('.select2-selection').removeClass('is-invalid')
            }
        }
    })
})
