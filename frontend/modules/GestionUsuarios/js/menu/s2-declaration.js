$(document).ready(function () {
    const $s2Modulo = $('#idModulo')

    $s2Modulo.select2({
        theme: 'bootstrap4',
        dropdownParent: $('#modalMenu'),
        placeholder: 'Seleccione un módulo...',
        allowClear: true,
        width: '100%'
    })

    populateS2Modulos($s2Modulo)
})
