$(document).ready(function () {
    const $modalParent = $('#modalEntorno')
    const $s2Usuario = $('#idUsuario')
    const $s2Modulo = $('#idModulo')
    const $s2Gestion = $('#idGestion')
    const $s2EstadoPoa = $('#idEstadoPoa')
    const $s2Ue = $('#idUe')

    const s2Base = {
        theme: 'bootstrap4',
        dropdownParent: $modalParent,
        allowClear: true,
        width: '100%'
    }

    $s2Usuario.select2($.extend({}, s2Base, {placeholder: 'Seleccione un usuario...'}))
    $s2Modulo.select2($.extend({}, s2Base, {placeholder: 'Seleccione un módulo...'}))
    $s2Gestion.select2($.extend({}, s2Base, {placeholder: 'Seleccione una gestión...'}))
    $s2EstadoPoa.select2($.extend({}, s2Base, {placeholder: 'Seleccione un estado POA...'}))
    $s2Ue.select2($.extend({}, s2Base, {placeholder: 'Seleccione una unidad ejecutora...'}))

    populateS2Usuarios($s2Usuario)
    populateS2Modulos($s2Modulo)
    populateS2GestionesSeguridad($s2Gestion)
    populateS2EstadosPoaSeguridad($s2EstadoPoa)
    populateS2UnidadesEjecutoras($s2Ue)
})
