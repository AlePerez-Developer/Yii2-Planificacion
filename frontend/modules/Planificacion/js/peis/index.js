let peiFiltroTexto = ''
let peiFiltroCodigoEstado = ''

function codigoEstadoDesdeEtiquetaPei(etiqueta) {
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

function aplicarFiltrosTablaPei() {
    if (typeof dt_pei === 'undefined' || !dt_pei) {
        return
    }
    dt_pei.draw()
}

function sincronizarFiltroEstadoPei(codigoEstado) {
    peiFiltroCodigoEstado = codigoEstado || ''
    $('#filtroEstadoPei').val(peiFiltroCodigoEstado)
    $('.stats .stat').removeClass('active')
    if (peiFiltroCodigoEstado) {
        $('.stats .stat').each(function () {
            const statEtiqueta = $(this).find('.stat-label').text().trim()
            if (codigoEstadoDesdeEtiquetaPei(statEtiqueta) === peiFiltroCodigoEstado) {
                $(this).addClass('active')
            }
        })
    }
    aplicarFiltrosTablaPei()
}

function initPeiListadoFiltros() {
    if ($.fn.dataTable.ext.search.some(function (fn) {
        return fn && fn.__peiListadoFiltro === true
    })) {
        aplicarFiltrosTablaPei()
        return
    }

    const filtroFn = function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'tablaListaPeis') {
            return true
        }

        const row = dt_pei.row(dataIndex).data()
        if (!row) {
            return true
        }

        if (peiFiltroCodigoEstado && row.CodigoEstado !== peiFiltroCodigoEstado) {
            return false
        }

        if (!peiFiltroTexto) {
            return true
        }

        const termino = peiFiltroTexto.toLowerCase()
        const descripcion = (row.Descripcion || '').toLowerCase()
        const inicio = String(row.GestionInicio || '')
        const fin = String(row.GestionFin || '')
        const rango = (inicio + '-' + fin).toLowerCase()

        return descripcion.indexOf(termino) !== -1
            || inicio.indexOf(termino) !== -1
            || fin.indexOf(termino) !== -1
            || rango.indexOf(termino) !== -1
    }
    filtroFn.__peiListadoFiltro = true
    $.fn.dataTable.ext.search.push(filtroFn)

    $('.stats').on('click', '.stat', function () {
        const etiqueta = $(this).find('.stat-label').text().trim()
        const codigo = codigoEstadoDesdeEtiquetaPei(etiqueta)

        if ($(this).hasClass('active')) {
            sincronizarFiltroEstadoPei('')
            return
        }

        sincronizarFiltroEstadoPei(codigo)
    })

    $('#buscarPei').on('input', function () {
        peiFiltroTexto = $(this).val().trim()
        aplicarFiltrosTablaPei()
    })

    $('#filtroEstadoPei').on('change', function () {
        sincronizarFiltroEstadoPei($(this).val())
    })
}

$(document).ready(function () {
    const PEI_EMPTY_GUID = '00000000-0000-0000-0000-000000000000'
    let idPei = PEI_EMPTY_GUID
    const baseUrl = 'index.php?r=Planificacion/peis/'
    const dtEvents = $('#tablaListaPeis')
    const $modalPei = $('#modalPei')

    function reiniciarCampos() {
        const validator = $('#formPei').data('validator')
        if (validator) {
            validator.resetForm()
        }
        $('#formPei *').filter(':input').each(function () {
            $(this).removeClass('is-invalid is-valid')
        })
        $('#formPei').trigger('reset')
        idPei = PEI_EMPTY_GUID
    }

    function mensajeAccion(accion) {
        return `Los datos del PEI se ${accion}ron correctamente.`
    }

    function tituloModalPei(esEdicion) {
        return esEdicion ? 'Edición de datos' : 'Ingreso de datos'
    }

    function abrirModalPei(esEdicion) {
        $('#peiModalTitulo').text(tituloModalPei(esEdicion))
        $modalPei.modal('show')
    }

    function cerrarModalPei() {
        reiniciarCampos()
        $modalPei.modal('hide')
    }

    function normalizarFechaInput(valor) {
        if (!valor) {
            return ''
        }
        // Soporta Y-m-d y d/m/Y
        if (/^\d{4}-\d{2}-\d{2}/.test(valor)) {
            return valor.substring(0, 10)
        }
        const m = String(valor).match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})/)
        if (m) {
            const dd = m[1].padStart(2, '0')
            const mm = m[2].padStart(2, '0')
            return m[3] + '-' + mm + '-' + dd
        }
        return valor
    }

    async function guardarFormularioPei(opciones) {
        const btn = opciones.spinnerBtn
        const cerrarAlExito = !!opciones.cerrarAlExito
        const continuar = !!opciones.continuar

        if (!$('#formPei').valid()) {
            return false
        }

        const datos = new FormData()
        datos.append('idPei', idPei)
        datos.append('descripcion', $('#descripcion').val())
        datos.append('fechaAprobacion', $('#fechaAprobacion').val())
        datos.append('gestionInicio', $('#gestionInicio').val())
        datos.append('gestionFin', $('#gestionFin').val())

        const esEdicion = idPei !== PEI_EMPTY_GUID
        const accion = esEdicion ? 'actualizar' : 'guardar'

        try {
            await ajaxPromise({
                url: baseUrl + accion,
                data: datos,
                spinnerBtn: btn,
                cancelBtn: cerrarAlExito ? $('#btnCancelar') : null,
                successMsg: mensajeAccion(accion),
                reloadTable: typeof dt_pei !== 'undefined' ? dt_pei : null,
                onSuccess: function () {
                    if (typeof actualizarContadoresPei === 'function') {
                        actualizarContadoresPei()
                    }
                    if (continuar) {
                        reiniciarCampos()
                        $('#peiModalTitulo').text(tituloModalPei(false))
                    } else if (cerrarAlExito) {
                        cerrarModalPei()
                    }
                }
            })
            return true
        } catch (err) {
            console.error('Error al procesar:', err)
            return false
        }
    }

    $('#btnNuevoPei').on('click', function () {
        reiniciarCampos()
        abrirModalPei(false)
    })

    $('#btnReportePdf').on('click', function () {
        window.open(baseUrl + 'reporte', '_blank')
    })

    $('#btnCancelar').on('click', function () {
        cerrarModalPei()
    })

    $modalPei.on('hidden.bs.modal', function () {
        reiniciarCampos()
    })

    $('#btnGuardar').on('click', function () {
        guardarFormularioPei({
            spinnerBtn: $(this),
            cerrarAlExito: true,
            continuar: false
        })
    })

    $('#btnGuardarContinuar').on('click', function () {
        guardarFormularioPei({
            spinnerBtn: $(this),
            cerrarAlExito: false,
            continuar: true
        })
    })

    $('#gestionInicio, #gestionFin').on('change keyup', function () {
        const target = this.id === 'gestionInicio' ? '#gestionFin' : '#gestionInicio'
        $(target).valid()
    })

    dtEvents.on('click', '.estado-trigger', function (e) {
        e.preventDefault()
        e.stopPropagation()
        const wrap = $(this).closest('.estado-wrap')
        const abierto = wrap.hasClass('open')
        cerrarMenusEstadoPei()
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
        const rowApi = dt_pei.row(tr)
        const dt_row = rowApi.data()
        const codigoNuevo = option.data('estado')

        if (!dt_row || codigoNuevo === dt_row.CodigoEstado) {
            wrap.removeClass('open')
            return
        }

        const datos = new FormData()
        datos.append('idPei', dt_row.IdPei)

        try {
            await ajaxPromise({
                url: baseUrl + 'cambiar-estado',
                data: datos,
                successMsg: 'Estado actualizado correctamente.',
                reloadTable: dt_pei,
                onSuccess: function () {
                    if (typeof actualizarContadoresPei === 'function') {
                        actualizarContadoresPei()
                    }
                }
            })
        } catch (err) {
            console.error('Error al procesar:', err)
        } finally {
            wrap.removeClass('open')
        }
    })

    dtEvents.on('click', '.btn-action-new.delete', function () {
        const objectBtn = $(this)
        const dt_row = dt_pei.row(objectBtn.closest('tr')).data()
        const rowId = dt_row['IdPei']

        const datos = new FormData()
        datos.append('idPei', rowId)

        Swal.fire({
            icon: 'warning',
            title: 'Confirmación eliminación',
            text: '¿Está seguro de eliminar el PEI seleccionado? También se darán de baja sus gestiones asociadas.',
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
                        reloadTable: dt_pei,
                        onSuccess: function () {
                            if (typeof actualizarContadoresPei === 'function') {
                                actualizarContadoresPei()
                            }
                        }
                    })
                } catch (err) {
                    console.error('Error al procesar:', err)
                }
            }
        })
    })

    dtEvents.on('click', '.btn-action-new.edit', async function () {
        const objectBtn = $(this)
        const dt_row = dt_pei.row(objectBtn.closest('tr')).data()
        idPei = dt_row['IdPei']

        const datos = new FormData()
        datos.append('idPei', idPei)

        try {
            const data = await ajaxPromise({
                url: baseUrl + 'buscar',
                data: datos,
                spinnerBtn: objectBtn
            })
            const pei = data.data
            $('#descripcion').val(pei['Descripcion'])
            $('#fechaAprobacion').val(normalizarFechaInput(pei['FechaAprobacion']))
            $('#gestionInicio').val(pei['GestionInicio'])
            $('#gestionFin').val(pei['GestionFin'])
            abrirModalPei(true)
        } catch (err) {
            console.error('Error al procesar:', err)
        }
    })

    $('#formPei').validate({
        rules: {
            descripcion: {
                required: true,
                minlength: 2,
                maxlength: 500
            },
            fechaAprobacion: {
                required: true,
                date: true
            },
            gestionInicio: {
                required: true,
                digits: true,
                min: 2001,
                MenorQue: '#gestionFin'
            },
            gestionFin: {
                required: true,
                digits: true,
                min: 2002,
                MayorQue: '#gestionInicio'
            }
        },
        messages: {
            descripcion: {
                required: 'Debe ingresar una descripción para el PEI',
                minlength: 'La descripción debe tener al menos 2 letras',
                maxlength: 'La descripción debe tener máximo 500 letras'
            },
            fechaAprobacion: {
                required: 'Debe ingresar la fecha de aprobación del PEI',
                date: 'Debe ingresar una fecha válida'
            },
            gestionInicio: {
                required: 'Debe ingresar la gestión de inicio del PEI',
                digits: 'Solo debe ingresar el número de año',
                min: 'Debe ingresar un año válido mayor al 2000',
                MenorQue: 'La gestión de inicio debe ser menor que la gestión de fin'
            },
            gestionFin: {
                required: 'Debe ingresar la gestión final del PEI',
                digits: 'Solo debe ingresar el número de año',
                min: 'Debe ingresar un año válido mayor al 2000',
                MayorQue: 'La gestión final debe ser mayor que la gestión de inicio'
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

    $.validator.addMethod('MayorQue', function (value, element, param) {
        const valActual = parseInt(value, 10) || 0
        const valComparar = parseInt($(param).val(), 10) || 0
        return valActual > valComparar
    })

    $.validator.addMethod('MenorQue', function (value, element, param) {
        const valActual = parseInt(value, 10) || 0
        const valComparar = parseInt($(param).val(), 10) || 0
        return valActual < valComparar
    })
})
