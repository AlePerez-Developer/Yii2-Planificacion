$(document).ready(function () {
    const $s2Usuario = $('#idUsuarioModulo')

    $s2Usuario.select2({
        theme: 'bootstrap4',
        placeholder: 'Seleccione un usuario...',
        allowClear: true,
        width: '100%'
    })

    populateS2Usuarios($s2Usuario)
})
