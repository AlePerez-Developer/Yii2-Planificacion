$(document).ready(function () {
    const baseUrl = "index.php?r=GestionUsuarios/rol-menu-permiso/"
    let idRolActual = ''
    let menusData = []
    let permisosData = []
    // Set de claves "IDMENU|IDPERMISO" en mayúsculas
    let seleccionSet = new Set()

    function clavePar(idMenu, idPermiso) {
        return `${idMenu}|${idPermiso}`.toUpperCase()
    }

    function actualizarContadores() {
        const menusConPermiso = new Set()
        seleccionSet.forEach(function (clave) {
            menusConPermiso.add(clave.split('|')[0])
        })
        $('#rmpCountMenusActivos').text(menusConPermiso.size)
        $('#rmpCountPermisos').text(seleccionSet.size)
        $('#rmpCountTotalMenus').text(menusData.length)
    }

    function renderMatriz() {
        const $cont = $('#rmpMatrizContainer')
        if (!idRolActual) {
            $cont.html(`
                <div class="rmp-empty">
                    <i class="fas fa-user-shield fa-2x mb-2 text-primary"></i>
                    <p class="mb-0">Seleccione un rol para configurar los permisos de cada menú.</p>
                </div>
            `)
            $('#btnGuardarPermisosRol').prop('disabled', true)
            actualizarContadores()
            return
        }

        if (!menusData.length || !permisosData.length) {
            $cont.html('<div class="rmp-empty">Debe existir al menos un menú y un permiso vigentes para configurar la matriz.</div>')
            $('#btnGuardarPermisosRol').prop('disabled', true)
            actualizarContadores()
            return
        }

        const filtroModulo = ($('#filtroModuloMatriz').val() || '').toUpperCase()
        const filtroTexto = ($('#buscarMenuMatriz').val() || '').trim().toLowerCase()

        const grupos = {}
        const ordenGrupos = []

        menusData.forEach(function (m) {
            if (filtroModulo && (m.IdModulo || '').toUpperCase() !== filtroModulo) return
            const haystack = `${m.Nombre || ''} ${m.Ruta || ''} ${m.ModuloNombre || ''}`.toLowerCase()
            if (filtroTexto && haystack.indexOf(filtroTexto) === -1) return

            if (!grupos[m.IdModulo]) {
                grupos[m.IdModulo] = {
                    idModulo: m.IdModulo,
                    nombre: m.ModuloNombre || 'Sin módulo',
                    codigo: m.ModuloCodigo || '',
                    color: m.ModuloColor || '#2563eb',
                    icono: m.ModuloIcono || 'fas fa-cube',
                    menus: []
                }
                ordenGrupos.push(m.IdModulo)
            }
            grupos[m.IdModulo].menus.push(m)
        })

        if (!ordenGrupos.length) {
            $cont.html('<div class="rmp-empty">No se encontraron menús con los filtros aplicados.</div>')
            $('#btnGuardarPermisosRol').prop('disabled', false)
            actualizarContadores()
            return
        }

        $cont.empty()

        ordenGrupos.forEach(function (idMod) {
            const g = grupos[idMod]
            const $group = $(`
                <div class="rmp-module-group">
                    <div class="rmp-module-header">
                        <div class="rmp-module-title-wrap">
                            <div class="rmp-module-badge-icon" style="background:${g.color}">
                                <i class="${g.icono}"></i>
                            </div>
                            <div>
                                <p class="rmp-module-title">${g.nombre} <span class="code-badge">${g.codigo}</span></p>
                            </div>
                        </div>
                        <button type="button" class="rmp-row-all-btn btn-toggle-modulo">Marcar / quitar módulo</button>
                    </div>
                    <div class="rmp-module-body"></div>
                </div>
            `)

            const $body = $group.find('.rmp-module-body')

            g.menus.forEach(function (menu) {
                const tieneAlguno = permisosData.some(function (p) {
                    return seleccionSet.has(clavePar(menu.IdMenu, p.IdPermiso))
                })

                const $row = $(`
                    <div class="rmp-menu-row ${tieneAlguno ? 'has-perms' : ''}" data-menu="${menu.IdMenu}">
                        <div class="rmp-menu-info">
                            <i class="${menu.Icono || 'fas fa-bars'} text-primary"></i>
                            <div>
                                <p class="rmp-menu-name">${menu.Nombre}</p>
                                <p class="rmp-menu-route">${menu.Ruta || 'Sin ruta'}</p>
                            </div>
                        </div>
                        <div class="rmp-perms-list"></div>
                    </div>
                `)

                const $permsList = $row.find('.rmp-perms-list')

                permisosData.forEach(function (perm) {
                    const key = clavePar(menu.IdMenu, perm.IdPermiso)
                    const activo = seleccionSet.has(key)

                    const $pill = $(`
                        <label class="rmp-perm-pill ${activo ? 'active' : ''}" title="${perm.Descripcion}">
                            <input type="checkbox" class="rmp-perm-check" data-menu="${menu.IdMenu}" data-permiso="${perm.IdPermiso}" ${activo ? 'checked' : ''}>
                            <span>${perm.CodigoPermiso}</span>
                        </label>
                    `)

                    $pill.find('input').on('change', function () {
                        const checked = $(this).is(':checked')
                        if (checked) seleccionSet.add(key)
                        else seleccionSet.delete(key)
                        $pill.toggleClass('active', checked)

                        const anyChecked = $row.find('input.rmp-perm-check:checked').length > 0
                        $row.toggleClass('has-perms', anyChecked)
                        actualizarContadores()
                    })

                    $permsList.append($pill)
                })

                const $btnTodosFila = $('<button type="button" class="rmp-row-all-btn">Todos</button>')
                $btnTodosFila.on('click', function () {
                    const checks = $row.find('input.rmp-perm-check')
                    const todosMarcados = checks.length > 0 && checks.filter(':checked').length === checks.length
                    checks.each(function () {
                        $(this).prop('checked', !todosMarcados).trigger('change')
                    })
                })
                $permsList.append($btnTodosFila)

                $body.append($row)
            })

            $group.find('.btn-toggle-modulo').on('click', function () {
                const checks = $group.find('input.rmp-perm-check')
                const todosMarcados = checks.length > 0 && checks.filter(':checked').length === checks.length
                checks.each(function () {
                    $(this).prop('checked', !todosMarcados).trigger('change')
                })
            })

            $cont.append($group)
        })

        $('#btnGuardarPermisosRol').prop('disabled', false)
        actualizarContadores()
    }

    async function cargarMatrizRol(idRol) {
        idRolActual = idRol || ''
        if (!idRolActual) {
            menusData = []
            permisosData = []
            seleccionSet = new Set()
            $('#rmpSubtitle').text('Seleccione un rol para asignar sus menús y permisos')
            renderMatriz()
            return
        }

        const datos = new FormData()
        datos.append('idRol', idRolActual)

        try {
            const res = await ajaxPromise({
                url: baseUrl + 'obtener-matriz',
                data: datos,
            })
            const payload = res.data || {}
            menusData = payload.menus || []
            permisosData = payload.permisos || []
            seleccionSet = new Set()
            ;(payload.asignados || []).forEach(function (a) {
                seleccionSet.add(clavePar(a.IdMenu, a.IdPermiso))
            })
            const rolNombre = payload.rol ? payload.rol.Rol : ''
            $('#rmpSubtitle').text(`Matriz de menús y permisos para el rol: ${rolNombre}`)
            renderMatriz()
        } catch (err) {
            console.error('Error al cargar matriz de permisos:', err)
        }
    }

    $('#idRolPermiso').on('change', function () {
        cargarMatrizRol($(this).val())
    })

    $('#filtroModuloMatriz').on('change', renderMatriz)
    $('#buscarMenuMatriz').on('input', renderMatriz)

    $('#btnGuardarPermisosRol').on('click', async function () {
        if (!$('#formRolMenuPermiso').valid() || !idRolActual) return

        const asignaciones = []
        // Reconstruimos con los UUID exactos originales desde menusData / permisosData
        const menuMap = {}
        menusData.forEach(function (m) { menuMap[m.IdMenu.toUpperCase()] = m.IdMenu })
        const permMap = {}
        permisosData.forEach(function (p) { permMap[p.IdPermiso.toUpperCase()] = p.IdPermiso })

        seleccionSet.forEach(function (clave) {
            const partes = clave.split('|')
            const idMenu = menuMap[partes[0]]
            const idPermiso = permMap[partes[1]]
            if (idMenu && idPermiso) {
                asignaciones.push({idMenu: idMenu, idPermiso: idPermiso})
            }
        })

        const datos = new FormData()
        datos.append('idRol', idRolActual)
        datos.append('asignaciones', JSON.stringify(asignaciones))

        try {
            await ajaxPromise({
                url: baseUrl + 'guardar',
                data: datos,
                spinnerBtn: $(this),
                successMsg: 'Los permisos del rol se guardaron correctamente.',
            })
        } catch (err) {
            console.error('Error al guardar permisos del rol:', err)
        }
    })

    $('#formRolMenuPermiso').validate({
        rules: {
            idRol: {required: true}
        },
        messages: {
            idRol: {required: 'Debe seleccionar un rol'}
        },
        errorElement: 'div',
        errorPlacement: function (error, element) {
            error.addClass('invalid-feedback')
            error.insertAfter(element)
        }
    })
})
