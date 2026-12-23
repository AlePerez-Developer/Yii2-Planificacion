let operacionS2Llave = $('#idLlavePresupuestaria')
let operacionS2Indicador = $('#idIndicador')
let operacionS2Objetivo = $('#idObjEspecifico')

$(document).ready(function () {
    const parent = $('#modalOperacion')

    operacionS2Llave.select2({
        theme: 'bootstrap4',
        placeholder: 'Elija una llave presupuestaria',
        allowClear: true,
        width: '100%',
        dropdownParent: parent,
        templateResult: formatoLlave,
        templateSelection: formatoLlave
    })

    operacionS2Indicador.select2({
        theme: 'bootstrap4',
        placeholder: 'Elija un indicador programado',
        allowClear: true,
        width: '100%',
        dropdownParent: parent,
        templateResult: formatoIndicador,
        templateSelection: formatoIndicador
    })

    operacionS2Objetivo.select2({
        theme: 'bootstrap4',
        placeholder: 'Elija un objetivo específico',
        allowClear: true,
        width: '100%',
        dropdownParent: parent,
        templateResult: formatoObjetivo,
        templateSelection: formatoObjetivo
    })

    function formatoLlave(repo) {
        if (!repo.id) {
            return repo.text
        }
        const option = repo.element ? $(repo.element) : $()
        const unidad = option.data('unidad') || ''
        const detalle = option.data('detalle') || ''
        return $(`<div class="mi-render-select2">
            <div class="titulo-producto">${repo.text}</div>
            <div class="subtitulo-producto">${unidad}</div>
            <div class="subtitulo-producto">${detalle}</div>
        </div>`)
    }

    function formatoIndicador(repo) {
        if (!repo.id) {
            return repo.text
        }
        const option = repo.element ? $(repo.element) : $()
        const tipo = option.data('tipo') || ''
        if (!tipo) {
            return repo.text
        }
        const clase = tipo === 'Presupuestario' ? 'ind-presupuestario' : 'ind-estrategico'
        return $(`<div class="mi-render-select2 ind-opcion">
            <span class="ind-tipo ${clase}">${operacionTexto(tipo)}</span>
            <span class="titulo-producto">${operacionTexto(option.data('codigo'))}</span>
            <span class="subtitulo-producto">${operacionTexto(option.data('descripcion'))}</span>
        </div>`)
    }

    function operacionTexto(valor) {
        return $('<div>').text(valor == null ? '' : String(valor)).html()
    }

    function formatoObjetivo(repo) {
        if (!repo.id) {
            return repo.text
        }
        const option = repo.element ? $(repo.element) : $()
        const compuesto = option.data('compuesto') || ''
        return $(`<div class="mi-render-select2">
            <div class="titulo-producto">${compuesto}</div>
            <div class="subtitulo-producto">${repo.text}</div>
        </div>`)
    }
})
