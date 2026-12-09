$(document).ready(function () {
    const baseUrl = "index.php?r=GestionUsuarios/usuario-modulo/"
    let modulosActuales = []
    let idUsuarioActual = ''

    function actualizarContadores() {
        const total = modulosActuales.length
        const asignados = $('#umModulosContainer input.um-check:checked').length
        $('#umCountDisponibles').text(total)
        $('#umCountAsignados').text(asignados)

        if (total > 0 && asignados === total) {
            $('#btnToggleTodosModulos').text('Quitar todos')
        } else {
            $('#btnToggleTodosModulos').text('Marcar todos')
        }
    }

    function renderModulos(filtroTexto = '') {
        const $cont = $('#umModulosContainer')
        if (!idUsuarioActual) {
            $cont.html(`
                <div class="um-empty">
                    <i class="fas fa-user-check fa-2x mb-2 text-primary"></i>
                    <p class="mb-0">Seleccione un usuario para visualizar y asignar sus módulos.</p>
                </div>
            `)
            $('#btnGuardarModulos').prop('disabled', true)
            $('#btnToggleTodosModulos').prop('disabled', true)
            actualizarContadores()
            return
        }

        if (!modulosActuales.length) {
            $cont.html('<div class="um-empty">No existen módulos vigentes registrados.</div>')
            $('#btnGuardarModulos').prop('disabled', true)
            $('#btnToggleTodosModulos').prop('disabled', true)
            actualizarContadores()
            return
        }

        const termino = (filtroTexto || '').toLowerCase()
        const $grid = $('<div class="um-modulos-grid"></div>')

        modulosActuales.forEach(function (m) {
            const haystack = `${m.Codigo || ''} ${m.Nombre || ''} ${m.RoutePrefix || ''}`.toLowerCase()
            const visible = !termino || haystack.indexOf(termino) !== -1
            const checked = !!m.Asignado
            const color = m.Color || '#2563eb'
            const icono = m.Icono || 'fas fa-cube'

            const $card = $(`
                <label class="um-modulo-card ${checked ? 'selected' : ''}" style="${visible ? '' : 'display:none'}">
                    <div class="um-modulo-left">
                        <div class="um-modulo-icon" style="background:${color}">
                            <i class="${icono}"></i>
                        </div>
                        <div>
                            <p class="um-modulo-name">${m.Nombre} <span class="code-badge">${m.Codigo}</span></p>
                            <p class="um-modulo-meta">${m.RoutePrefix || m.DashboardRoute || 'Sin ruta configurada'}</p>
                        </div>
                    </div>
                    <input type="checkbox" class="um-check" value="${m.IdModulo}" ${checked ? 'checked' : ''} style="width:20px;height:20px;cursor:pointer;">
                </label>
            `)

            $card.find('input.um-check').on('change', function () {
                const isChecked = $(this).is(':checked')
                m.Asignado = isChecked
                $card.toggleClass('selected', isChecked)
                actualizarContadores()
            })

            $grid.append($card)
        })

        $cont.empty().append($grid)
        $('#btnGuardarModulos').prop('disabled', false)
        $('#btnToggleTodosModulos').prop('disabled', false)
        actualizarContadores()
    }

    async function cargarModulosUsuario(idUsuario) {
        idUsuarioActual = idUsuario || ''
        if (!idUsuarioActual) {
            modulosActuales = []
            $('#umSubtitle').text('Seleccione un usuario para administrar sus módulos habilitados')
            renderModulos()
            return
        }

        const datos = new FormData()
        datos.append('idUsuario', idUsuarioActual)

        try {
            const res = await ajaxPromise({
                url: baseUrl + 'obtener-modulos',
                data: datos,
            })
            const payload = res.data || {}
            modulosActuales = payload.modulos || []
            const u = payload.usuario || {}
            $('#umSubtitle').text(`Módulos asignados a ${u.Nick || u.CodigoUsuario || ''}`)
            renderModulos($('#buscarModuloAsignar').val())
        } catch (err) {
            console.error('Error al cargar módulos del usuario:', err)
        }
    }

    $('#idUsuarioModulo').on('change', function () {
        cargarModulosUsuario($(this).val())
    })

    $('#buscarModuloAsignar').on('input', function () {
        renderModulos($(this).val().trim())
    })

    $('#btnToggleTodosModulos').on('click', function () {
        const todosMarcados = modulosActuales.length > 0 && modulosActuales.every(function (m) { return !!m.Asignado })
        const nuevoEstado = !todosMarcados
        modulosActuales.forEach(function (m) { m.Asignado = nuevoEstado })
        renderModulos($('#buscarModuloAsignar').val().trim())
    })

    $('#btnGuardarModulos').on('click', async function () {
        if (!$('#formUsuarioModulo').valid() || !idUsuarioActual) return

        const datos = new FormData()
        datos.append('idUsuario', idUsuarioActual)
        modulosActuales.forEach(function (m) {
            if (m.Asignado) {
                datos.append('modulos[]', m.IdModulo)
            }
        })

        try {
            await ajaxPromise({
                url: baseUrl + 'guardar',
                data: datos,
                spinnerBtn: $(this),
                successMsg: 'Los módulos del usuario se guardaron correctamente.',
            })
        } catch (err) {
            console.error('Error al guardar módulos:', err)
        }
    })

    $('#formUsuarioModulo').validate({
        rules: {
            idUsuario: {required: true}
        },
        messages: {
            idUsuario: {required: 'Debe seleccionar un usuario'}
        },
        errorElement: 'div',
        errorPlacement: function (error, element) {
            error.addClass('invalid-feedback')
            error.insertAfter(element)
        }
    })
})
