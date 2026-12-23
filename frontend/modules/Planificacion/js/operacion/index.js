const baseUrl = 'index.php?r=Planificacion/operacion/'
const ID_OPERACION_NUEVA = '00000000-0000-0000-0000-000000000000'
let idOperacion = ID_OPERACION_NUEVA
let operacionCargandoEdicion = false

function llenarSelect(selector, filas, seleccionado) {
    const $select = $(selector)
    $select.empty().append(new Option('', '', false, false))
    filas.forEach(function (fila) {
        const etiqueta = fila.tipo
            ? fila.tipo + ' · ' + (fila.codigo || '') + ' · ' + (fila.text || '')
            : (fila.text || '')
        const option = new Option(etiqueta, fila.id, false, String(fila.id) === String(seleccionado || ''))
        if (fila.unidad) {
            option.dataset.unidad = fila.unidad
        }
        if (fila.programa || fila.proyecto || fila.actividad) {
            option.dataset.detalle = [fila.programa, fila.proyecto, fila.actividad].filter(Boolean).join(' · ')
        }
        if (fila.compuesto) {
            option.dataset.compuesto = fila.compuesto
        }
        if (fila.tipo) {
            option.dataset.tipo = fila.tipo
            option.dataset.codigo = fila.codigo || ''
            option.dataset.descripcion = fila.text || ''
        }
        $select.append(option)
    })
    $select.val(seleccionado || null).trigger('change.select2')
}

function cargarCatalogo(url, data) {
    return ajaxPromise({
        url: baseUrl + url,
        data: data || new FormData()
    })
}

async function cargarLlavesYObjetivos(idLlave, idObjetivo) {
    const llaves = await cargarCatalogo('listar-llaves-s2')
    const objetivos = await cargarCatalogo('listar-objetivos-s2')
    llenarSelect('#idLlavePresupuestaria', (llaves && llaves.data) || [], idLlave)
    llenarSelect('#idObjEspecifico', (objetivos && objetivos.data) || [], idObjetivo)
}

async function cargarIndicadores(idLlave, idIndicador) {
    const datos = new FormData()
    datos.append('idLlavePresupuestaria', idLlave || '')
    const respuesta = await cargarCatalogo('listar-indicadores-s2', datos)
    llenarSelect('#idIndicador', (respuesta && respuesta.data) || [], idIndicador)
}

function initOperacionListadoFiltros() {
    if ($.fn.dataTable.ext.search.some(function (fn) { return fn.operacionFiltro })) {
        return
    }
    const filtroFn = function (settings, data, dataIndex) {
        if (!settings.nTable || settings.nTable.id !== 'tablaListaOperaciones') {
            return true
        }
        const row = dt_operacion.row(dataIndex).data() || {}
        const estado = $('#filtroEstadoOperacion').val()
        const tipo = $('#filtroTipoOperacion').val()
        const texto = ($('#buscarOperacion').val() || '').toLowerCase()
        if (estado && row.CodigoEstado !== estado) {
            return false
        }
        if (tipo !== '' && String(row.TipoOperacion) !== String(tipo)) {
            return false
        }
        if (texto) {
            const bolsa = [row.Codigo, row.Descripcion, row.Llave, row.IndicadorDescripcion, row.Unidad].join(' ').toLowerCase()
            if (bolsa.indexOf(texto) === -1) {
                return false
            }
        }
        return true
    }
    filtroFn.operacionFiltro = true
    $.fn.dataTable.ext.search.push(filtroFn)
    $('#buscarOperacion, #filtroEstadoOperacion, #filtroTipoOperacion').on('input change', function () {
        dt_operacion.draw()
    })
}

$(document).ready(function () {
    const $modal = $('#modalOperacion')

    function reiniciarCampos() {
        idOperacion = ID_OPERACION_NUEVA
        $('#formOperacion')[0].reset()
        $('#idOperacion').val(ID_OPERACION_NUEVA)
        $('#tipoFuncionamiento').prop('checked', true)
        if ($('#formOperacion').data('validator')) {
            $('#formOperacion').validate().resetForm()
        }
        $('#formOperacion .is-invalid, #formOperacion .is-valid').removeClass('is-invalid is-valid')
    }

    function abrirModal(esEdicion) {
        $('#operacionModalTitulo').text(esEdicion ? 'Actualizar operación' : 'Nueva operación')
        $modal.modal('show')
    }

    async function prepararNuevo() {
        reiniciarCampos()
        operacionCargandoEdicion = true
        await cargarLlavesYObjetivos(null, null)
        await cargarIndicadores('', null)
        operacionCargandoEdicion = false
        abrirModal(false)
    }

    async function guardarFormulario(opciones) {
        if (!$('#formOperacion').valid()) {
            return false
        }
        const datos = new FormData($('#formOperacion')[0])
        datos.set('idOperacion', idOperacion)
        const esEdicion = idOperacion !== ID_OPERACION_NUEVA
        try {
            await ajaxPromise({
                url: baseUrl + (esEdicion ? 'actualizar' : 'guardar'),
                data: datos,
                spinnerBtn: opciones.spinnerBtn,
                cancelBtn: opciones.cerrarAlExito ? $('#btnCancelar') : null,
                successMsg: esEdicion ? 'Operación actualizada.' : 'Operación registrada.',
                reloadTable: typeof dt_operacion !== 'undefined' ? dt_operacion : null,
                onSuccess: function () {
                    if (opciones.continuar) {
                        reiniciarCampos()
                        prepararNuevo()
                    }
                }
            })
            return true
        } catch (err) {
            console.error(err)
            return false
        }
    }

    $('#btnNuevoOperacion').on('click', function () {
        prepararNuevo()
    })

    $('#btnReportePdf').on('click', function () {
        window.open(baseUrl + 'reporte', '_blank')
    })

    $('#btnCancelar').on('click', function () {
        $modal.modal('hide')
    })

    $modal.on('hidden.bs.modal', function () {
        reiniciarCampos()
    })

    $('#btnGuardar').on('click', function () {
        guardarFormulario({ spinnerBtn: $(this), cerrarAlExito: true, continuar: false })
    })

    $('#btnGuardarContinuar').on('click', function () {
        guardarFormulario({ spinnerBtn: $(this), cerrarAlExito: false, continuar: true })
    })

    operacionS2Llave.on('change', function () {
        if (operacionCargandoEdicion) {
            return
        }
        cargarIndicadores($(this).val(), null)
    })

    const dtEvents = $('#tablaListaOperaciones')

    dtEvents.on('click', '.estado-trigger', function (e) {
        e.preventDefault()
        e.stopPropagation()
        const wrap = $(this).closest('.estado-wrap')
        const abierto = wrap.hasClass('open')
        cerrarMenusEstadoOperacion()
        wrap.toggleClass('open', !abierto)
    })

    dtEvents.on('click', '.estado-menu', function (e) {
        e.stopPropagation()
    })

    dtEvents.on('click', '.estado-option', async function (e) {
        e.preventDefault()
        e.stopPropagation()
        const fila = dt_operacion.row($(this).closest('tr')).data()
        const codigo = $(this).data('estado')
        cerrarMenusEstadoOperacion()
        if (!fila || fila.CodigoEstado === codigo) {
            return
        }
        const datos = new FormData()
        datos.append('idOperacion', fila.IdOperacion)
        datos.append('codigoEstado', codigo)
        await ajaxPromise({
            url: baseUrl + 'cambiar-estado',
            data: datos,
            successMsg: 'Estado actualizado.',
            reloadTable: dt_operacion
        })
    })

    dtEvents.on('click', '.btn-action-new.delete', function () {
        const fila = dt_operacion.row($(this).closest('tr')).data()
        if (!fila) {
            return
        }
        Swal.fire({
            title: 'Eliminar operación',
            text: 'La operación ' + fila.Codigo + ' pasará a estado eliminado.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Eliminar',
            cancelButtonText: 'Cancelar'
        }).then(async function (resultado) {
            if (!resultado.isConfirmed) {
                return
            }
            const datos = new FormData()
            datos.append('idOperacion', fila.IdOperacion)
            await ajaxPromise({
                url: baseUrl + 'eliminar',
                data: datos,
                successMsg: 'Operación eliminada.',
                reloadTable: dt_operacion
            })
        })
    })

    dtEvents.on('click', '.btn-action-new.edit', async function () {
        const fila = dt_operacion.row($(this).closest('tr')).data()
        if (!fila) {
            return
        }
        const datos = new FormData()
        datos.append('idOperacion', fila.IdOperacion)
        const respuesta = await ajaxPromise({ url: baseUrl + 'buscar', data: datos })
        const registro = respuesta.data || {}
        operacionCargandoEdicion = true
        idOperacion = registro.IdOperacion
        $('#idOperacion').val(registro.IdOperacion)
        $('#codigo').val(registro.Codigo)
        $('#descripcion').val(registro.Descripcion)
        const tipo = String(registro.TipoOperacion) === '1' ? '1' : '0'
        $('input[name="tipoOperacion"][value="' + tipo + '"]').prop('checked', true)
        await cargarLlavesYObjetivos(registro.IdLlavePresupuestaria, registro.IdObjEspecifico)
        await cargarIndicadores(registro.IdLlavePresupuestaria, registro.IdIndicador)
        operacionCargandoEdicion = false
        abrirModal(true)
    })

    $('#formOperacion').validate({
        ignore: '.no-validate',
        rules: {
            codigo: {
                required: true,
                minlength: 2,
                maxlength: 2,
                digits: true,
                remote: {
                    url: baseUrl + 'verificar-codigo',
                    type: 'post',
                    dataType: 'json',
                    data: {
                        codigo: function () { return $('#codigo').val() },
                        idOperacion: function () { return idOperacion },
                        idObjEspecifico: function () { return $('#idObjEspecifico').val() },
                        idLlavePresupuestaria: function () { return $('#idLlavePresupuestaria').val() }
                    }
                }
            },
            descripcion: { required: true, maxlength: 500 },
            idLlavePresupuestaria: { required: true },
            idIndicador: { required: true },
            idObjEspecifico: { required: true },
            tipoOperacion: { required: true }
        },
        messages: {
            codigo: {
                required: 'Ingrese el código de dos dígitos.',
                minlength: 'El código debe tener dos dígitos.',
                maxlength: 'El código debe tener dos dígitos.',
                digits: 'El código solo admite dígitos.',
                remote: 'El código ya está en uso para el objetivo y la llave.'
            },
            descripcion: {
                required: 'Ingrese la descripción.',
                maxlength: 'La descripción admite hasta 500 caracteres.'
            },
            idLlavePresupuestaria: { required: 'Seleccione la llave presupuestaria.' },
            idIndicador: { required: 'Seleccione un indicador programado.' },
            idObjEspecifico: { required: 'Seleccione el objetivo específico.' }
        },
        errorElement: 'div',
        errorPlacement: function (error, element) {
            error.addClass('invalid-feedback')
            if (element.hasClass('select2-hidden-accessible')) {
                error.insertAfter(element.next('.select2'))
            } else if (element.attr('type') === 'radio') {
                error.insertAfter(element.closest('.da-radio-group'))
            } else {
                error.insertAfter(element)
            }
        },
        highlight: function (element) {
            $(element).addClass('is-invalid').removeClass('is-valid')
        },
        unhighlight: function (element) {
            $(element).addClass('is-valid').removeClass('is-invalid')
        }
    })

    dtEvents.on('focusin', '.trim-input', function () {
        $(this).data('prev', $(this).val())
    })

    dtEvents.on('keydown', '.trim-input', async function (e) {
        if (e.key !== 'Enter') {
            return
        }
        e.preventDefault()
        const input = $(this)
        if (input.prop('disabled')) {
            return
        }
        const valor = parseInt(input.val(), 10)
        const previo = input.data('prev')
        if (!Number.isInteger(valor) || valor < 0 || valor > 100) {
            input.val(previo)
            MostrarMensaje('error', GenerarMensajeError('El trimestre debe ser un entero entre 0 y 100.'))
            return
        }
        if (String(valor) === String(previo)) {
            return
        }
        const fila = dt_operacion.row(input.closest('tr')).data()
        if (!fila) {
            return
        }
        const datos = new FormData()
        datos.append('idOperacion', fila.IdOperacion)
        datos.append('trimestre', input.data('trimestre'))
        datos.append('valor', String(valor))
        input.prop('disabled', true)
        try {
            const respuesta = await ajaxPromise({
                url: baseUrl + 'actualizar-trimestre',
                data: datos,
                successMsg: 'Trimestre actualizado.'
            })
            const guardado = respuesta.data || {}
            fila.PrimerTrimestre = guardado.PrimerTrimestre
            fila.SegundoTrimestre = guardado.SegundoTrimestre
            fila.TercerTrimestre = guardado.TercerTrimestre
            fila.CuartoTrimestre = guardado.CuartoTrimestre
            fila.TotalTrimestral = guardado.TotalTrimestral
            input.data('prev', valor)
            input.val(valor)
            pintarBarraOperacion(input.closest('.trim-editor'), operacionPartes(fila))
            actualizarContadoresOperacion()
        } catch (err) {
            input.val(previo)
            console.error(err)
        } finally {
            input.prop('disabled', false)
            input.trigger('focus')
        }
    })
})
