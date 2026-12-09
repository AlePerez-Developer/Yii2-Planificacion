$(document).ready(function () {
    const $s2Rol = $('#idRolPermiso')
    const $s2ModuloFiltro = $('#filtroModuloMatriz')

    $s2Rol.select2({
        theme: 'bootstrap4',
        placeholder: 'Seleccione un rol...',
        allowClear: true,
        width: '100%'
    })

    $s2ModuloFiltro.select2({
        theme: 'bootstrap4',
        placeholder: 'Todos los módulos',
        allowClear: true,
        width: '100%'
    })

    populateS2Roles($s2Rol)
    populateS2Modulos($s2ModuloFiltro)
})
