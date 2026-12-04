let indicadorPresupuestario_s2TipoResultado = $('#idTipoResultado');
let indicadorPresupuestario_s2CategoriaIndicador = $('#idCategoriaIndicador');
let indicadorPresupuestario_s2UnidadIndicador = $('#idUnidadIndicador');

$(document).ready(function () {
    populateS2TiposResultados(indicadorPresupuestario_s2TipoResultado);
    populateS2CategoriasIndicadores(indicadorPresupuestario_s2CategoriaIndicador);
    populateS2UnidadesIndicadores(indicadorPresupuestario_s2UnidadIndicador);

    indicadorPresupuestario_s2TipoResultado.select2({
        theme: 'bootstrap4',
        placeholder: 'Elija un tipo de resultado',
        allowClear: true,
        width: '100%'
    });

    indicadorPresupuestario_s2CategoriaIndicador.select2({
        theme: 'bootstrap4',
        placeholder: 'Elija una categoría de indicador',
        allowClear: true,
        width: '100%'
    });

    indicadorPresupuestario_s2UnidadIndicador.select2({
        theme: 'bootstrap4',
        placeholder: 'Elija una unidad de indicador',
        allowClear: true,
        width: '100%'
    });
});
