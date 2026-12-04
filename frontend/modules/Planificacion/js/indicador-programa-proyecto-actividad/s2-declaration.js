let aippa_s2Indicador = $('#idIndicador')
let aippa_s2Programa = $('#idPrograma')
let aippa_s2Proyecto = $('#idProyecto')
let aippa_s2Actividad = $('#idActividad')

const aippaCfg = window.aippaConfig || {tipo: 'estrategico', idGestion: ''}

function populateS2IndicadoresEstrategicos(select2) {
    return $.ajax({
        method: 'POST',
        dataType: 'json',
        url: 'index.php?r=Planificacion/indicador-programa-proyecto-actividad/listar-indicadores-s2',
        data: {
            tipo: aippaCfg.tipo || 'estrategico',
            idGestion: aippaCfg.idGestion || ''
        },
        success: function (data) {
            select2.html('')
            $.each(data.data || [], function (index, item) {
                select2.append(
                    $('<option>', {
                        value: item.IdIndicador,
                        text: '(' + item.Codigo + ') - ' + item.Descripcion
                    })
                )
            })
            select2.val(null).trigger('change')
        },
        error: function (xhr) {
            try {
                const data = JSON.parse(xhr.responseText)
                MostrarMensaje('error', GenerarMensajeError(data.message), data.errors)
            } catch (e) {
                MostrarMensaje('error', GenerarMensajeError('Error al cargar indicadores'))
            }
        }
    })
}

$(document).ready(function () {
    populateS2IndicadoresEstrategicos(aippa_s2Indicador)
    populateS2Programas(aippa_s2Programa)

    aippa_s2Indicador.select2({
        theme: 'bootstrap4',
        placeholder: 'Elija un indicador estratégico',
        allowClear: true,
        width: '100%',
        dropdownParent: $('#modalAsignacion')
    })

    aippa_s2Programa.select2({
        theme: 'bootstrap4',
        placeholder: 'Elija un programa',
        allowClear: true,
        width: '100%',
        dropdownParent: $('#modalAsignacion')
    })

    aippa_s2Proyecto.select2({
        theme: 'bootstrap4',
        placeholder: 'Elija un proyecto',
        allowClear: true,
        width: '100%',
        dropdownParent: $('#modalAsignacion')
    }).prop('disabled', true)

    aippa_s2Actividad.select2({
        theme: 'bootstrap4',
        placeholder: 'Elija una actividad',
        allowClear: true,
        width: '100%',
        dropdownParent: $('#modalAsignacion')
    }).prop('disabled', true)
})
