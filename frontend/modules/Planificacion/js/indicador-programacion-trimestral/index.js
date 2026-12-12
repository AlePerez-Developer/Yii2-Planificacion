var openedRowIpt = null
var iptConfig = window.iptConfig || {idObjEspecifico: ''}
const baseUrlIpt = 'index.php?r=Planificacion/indicador-programacion-trimestral/'
var iptGuardando = false

function closeChildIpt(row) {
    if (!row || !row.child || !row.child.isShown()) {
        return
    }
    $('div.slider', row.child()).slideUp(150, function () {
        row.child.hide()
        $(row.node()).removeClass('shown')
    })
}

function htmlLlavesIpt(idIndicador) {
    return `
        <div class="slider">
            <div class="ipt-llaves" id="iptLlaves_${idIndicador}">
                <div class="table-loading"></div>
            </div>
        </div>
    `
}

function iptNumero(valor) {
    const n = parseInt(valor, 10)
    return isNaN(n) ? 0 : n
}

function indicadorDeFilaLlave($el) {
    if (openedRowIpt) {
        return openedRowIpt
    }
    const $child = $el.closest('tr.child')
    if (!$child.length) {
        return null
    }
    return dt_ipt.row($child.prev('tr'))
}

function htmlAccionLlave(indicador, asignado) {
    if (indicador.Tipo !== 'presupuestario' || window.poaPuedeEditar === false) {
        return ''
    }
    if (asignado) {
        return '<button type="button" class="btn-cancel btn-sm btnQuitarLlave">Quitar</button>'
    }
    return '<button type="button" class="btn-guardar btn-sm btnAsignarLlave">Programar</button>'
}

function renderLlaveIpt(row, indicador) {
    const asignado = Number(row.Asignado) === 1
    const estado = row.EstadoProgramacion || 'pendiente'
    const disabledEdicion = window.poaPuedeEditar === false
    const inputsBloqueados = disabledEdicion || (indicador.Tipo === 'presupuestario' && !asignado)
    const idLlave = row.IdLlavePresupuestaria
    const metaAnual = row.MetaAnual || 0
    const metaLabel = indicador.Tipo === 'estrategico'
        ? `Meta anual: ${iptTexto(metaAnual)}`
        : `Meta: <span class="ipt-meta-llave">${iptTexto(row.TotalTrimestres || 0)}</span>`
    const readonlyAttr = inputsBloqueados ? 'readonly' : ''
    return `
        <div class="ipt-llave-row ${asignado ? 'asignada ' + estado : 'sin-asignar'}"
             data-idllave="${idLlave}"
             data-idmetalave="${row.IdProgramacionMetaLLlave || ''}"
             data-metaanual="${metaAnual}">
            <div>
                <strong>${iptTexto(row.Llave)}</strong>
                <div class="ipt-llave-meta">${iptTexto(row.Descripcion)}</div>
                <div class="ipt-llave-meta">${metaLabel}</div>
            </div>
            <input type="number" min="0" class="form-control form-control-sm ipt-t" data-t="1" value="${row.MetaPrimerTrimestre || 0}" ${readonlyAttr}>
            <input type="number" min="0" class="form-control form-control-sm ipt-t" data-t="2" value="${row.MetaSegundoTrimestre || 0}" ${readonlyAttr}>
            <input type="number" min="0" class="form-control form-control-sm ipt-t" data-t="3" value="${row.MetaTercerTrimestre || 0}" ${readonlyAttr}>
            <input type="number" min="0" class="form-control form-control-sm ipt-t" data-t="4" value="${row.MetaCuartoTrimestre || 0}" ${readonlyAttr}>
            <div class="ipt-estado-llave">${asignado ? iptEstadoBadge(estado) : '<span class="ipt-llave-meta">Sin programar</span>'}</div>
            <div class="ipt-llave-acciones">${htmlAccionLlave(indicador, asignado)}</div>
        </div>
    `
}

function estadoDesdeTotales(metaAnual, metaTrim) {
    if (metaAnual <= 0 && metaTrim <= 0) {
        return 'pendiente'
    }
    if (metaAnual > 0 && metaTrim >= metaAnual) {
        return 'completo'
    }
    if (metaTrim > 0) {
        return 'parcial'
    }
    return 'pendiente'
}

function sumaTrimestresFila($row) {
    let total = 0
    $row.find('.ipt-t').each(function () {
        total += iptNumero($(this).val())
    })
    return total
}

function sumasPorTrimestreIndicador(idIndicador) {
    const sums = {T1: 0, T2: 0, T3: 0, T4: 0}
    $('#iptLlaves_' + idIndicador).find('.ipt-llave-row').not('.ipt-llave-header').each(function () {
        const $row = $(this)
        if ($row.hasClass('sin-asignar')) {
            return
        }
        sums.T1 += iptNumero($row.find('.ipt-t[data-t="1"]').val())
        sums.T2 += iptNumero($row.find('.ipt-t[data-t="2"]').val())
        sums.T3 += iptNumero($row.find('.ipt-t[data-t="3"]').val())
        sums.T4 += iptNumero($row.find('.ipt-t[data-t="4"]').val())
    })
    sums.total = sums.T1 + sums.T2 + sums.T3 + sums.T4
    return sums
}

function sumaTrimestresIndicador(idIndicador) {
    return sumasPorTrimestreIndicador(idIndicador).total
}

function pintarFilaLlave($row, tipo) {
    const suma = sumaTrimestresFila($row)
    const metaAnual = tipo === 'estrategico' ? iptNumero($row.data('metaanual')) : suma
    const asignado = String($row.data('idmetalave') || '') !== '' || suma > 0
    const estado = asignado ? estadoDesdeTotales(metaAnual, suma) : 'sin-asignar'
    $row.removeClass('asignada sin-asignar completo parcial pendiente')
    if (asignado) {
        $row.addClass('asignada ' + estado)
        $row.find('.ipt-estado-llave').html(iptEstadoBadge(estado))
    } else {
        $row.addClass('sin-asignar')
        $row.find('.ipt-estado-llave').html('<span class="ipt-llave-meta">Sin programar</span>')
    }
    $row.find('.ipt-meta-llave').text(suma)
    if (tipo === 'presupuestario') {
        $row.data('metaanual', suma)
        $row.attr('data-metaanual', suma)
    }
}

function actualizarCabeceraIndicador(dtRow, metaTrim, metaAnual, estado, trimestres) {
    if (!dtRow) {
        return
    }
    const data = dtRow.data() || {}
    data.MetaTrimestral = metaTrim
    data.MetaAnual = metaAnual
    data.EstadoProgramacion = estado
    if (trimestres) {
        data.T1 = iptNumero(trimestres.T1)
        data.T2 = iptNumero(trimestres.T2)
        data.T3 = iptNumero(trimestres.T3)
        data.T4 = iptNumero(trimestres.T4)
    }
    dtRow.data(data)
    const $nodo = $(dtRow.node())
    $nodo.find('.ipt-badge').first().replaceWith(iptEstadoBadge(estado))
    $nodo.find('.ipt-indicador-totales').text(metaTrim + ' / ' + metaAnual)
    $nodo.find('.ipt-sum-t1').text(iptPadTrimestre(data.T1))
    $nodo.find('.ipt-sum-t2').text(iptPadTrimestre(data.T2))
    $nodo.find('.ipt-sum-t3').text(iptPadTrimestre(data.T3))
    $nodo.find('.ipt-sum-t4').text(iptPadTrimestre(data.T4))
    actualizarContadoresIpt()
}

function refrescarCabeceraDesdeLlaves(dtRow, saved) {
    if (!dtRow) {
        return
    }
    const indicador = dtRow.data() || {}
    const sums = sumasPorTrimestreIndicador(indicador.IdIndicador)
    const metaTrim = saved && saved.MetaTrimestral != null ? iptNumero(saved.MetaTrimestral) : sums.total
    const metaAnual = saved && saved.MetaAnual != null
        ? iptNumero(saved.MetaAnual)
        : (indicador.Tipo === 'presupuestario' ? sums.total : iptNumero(indicador.MetaAnual))
    const estado = (saved && saved.EstadoProgramacion) || estadoDesdeTotales(metaAnual, metaTrim)
    actualizarCabeceraIndicador(dtRow, metaTrim, metaAnual, estado, sums)
}

function cargarLlavesIpt(rowData, $container) {
    $.ajax({
        url: baseUrlIpt + 'listar-llaves',
        method: 'POST',
        dataType: 'json',
        data: {
            idIndicador: rowData.IdIndicador,
            tipo: rowData.Tipo,
            idObjEspecifico: iptConfig.idObjEspecifico || ''
        },
        success: function (resp) {
            const llaves = resp.data || []
            if (!llaves.length) {
                $container.html('<div class="alert alert-info mb-0">No hay llaves para programar.</div>')
                return
            }
            const header = `
                <div class="ipt-llave-row ipt-llave-header" style="background:#f8fafc;font-size:11px;font-weight:700;color:#64748b">
                    <div>Llave</div><div>T1</div><div>T2</div><div>T3</div><div>T4</div><div>Estado</div><div></div>
                </div>`
            $container.html(header + llaves.map(function (llave) {
                return renderLlaveIpt(llave, rowData)
            }).join(''))
        },
        error: function (xhr) {
            const data = xhr.responseJSON || {}
            $container.html('<div class="alert alert-danger mb-0">No se pudieron cargar las llaves.</div>')
            MostrarMensaje('error', GenerarMensajeError(data.message || data.mensaje || 'Error'), data.errors || [])
        }
    })
}

async function guardarTrimestreFila($row, $input) {
    const dtRow = indicadorDeFilaLlave($row)
    const indicador = dtRow ? dtRow.data() : null
    if (!indicador || iptGuardando) {
        return
    }
    if (indicador.Tipo === 'presupuestario' && String($row.data('idmetalave') || '') === '') {
        MostrarMensaje('error', GenerarMensajeError('Primero debe programar la llave con el botón Programar.'))
        return
    }

    iptGuardando = true
    const datos = new FormData()
    datos.append('idIndicador', indicador.IdIndicador)
    datos.append('tipo', indicador.Tipo)
    datos.append('idObjEspecifico', iptConfig.idObjEspecifico || '')
    datos.append('idProgramacionMetaLLlave', $row.data('idmetalave') || '')
    datos.append('idLlavePresupuestaria', $row.data('idllave') || '')
    datos.append('metaPrimerTrimestre', $row.find('.ipt-t[data-t="1"]').val() || 0)
    datos.append('metaSegundoTrimestre', $row.find('.ipt-t[data-t="2"]').val() || 0)
    datos.append('metaTercerTrimestre', $row.find('.ipt-t[data-t="3"]').val() || 0)
    datos.append('metaCuartoTrimestre', $row.find('.ipt-t[data-t="4"]').val() || 0)

    try {
        const resp = await ajaxPromise({
            url: baseUrlIpt + 'guardar-trimestre',
            data: datos,
            successMsg: 'Programación guardada.'
        })
        const saved = (resp && resp.data) || {}
        if (saved.IdProgramacionMetaLLlave) {
            $row.data('idmetalave', saved.IdProgramacionMetaLLlave)
            $row.attr('data-idmetalave', saved.IdProgramacionMetaLLlave)
        }
        if (indicador.Tipo === 'estrategico' && saved.MetaAnualLlave != null) {
            $row.data('metaanual', saved.MetaAnualLlave)
            $row.attr('data-metaanual', saved.MetaAnualLlave)
        }
        pintarFilaLlave($row, indicador.Tipo)
        if (indicador.Tipo === 'presupuestario') {
            $row.find('.ipt-t').prop('readonly', false)
            $row.find('.ipt-llave-acciones').html(htmlAccionLlave(indicador, true))
        }
        refrescarCabeceraDesdeLlaves(dtRow, saved)
        if ($input && $input.length) {
            $input.trigger('focus').select()
        }
    } catch (err) {
        console.error(err)
    } finally {
        iptGuardando = false
    }
}

$(document).ready(function () {
    const dtEvents = $('#tablaListaProgramacionTrimestral')

    dtEvents.on('click', 'td.expandible', function () {
        const tr = $(this).closest('tr')
        const row = dt_ipt.row(tr)
        const rowData = row.data()
        if (!rowData) {
            return
        }

        if (row.child.isShown()) {
            closeChildIpt(row)
            if (openedRowIpt === row) {
                openedRowIpt = null
            }
            return
        }

        if (openedRowIpt && openedRowIpt !== row) {
            closeChildIpt(openedRowIpt)
        }

        row.child(htmlLlavesIpt(rowData.IdIndicador)).show()
        tr.addClass('shown')
        $('div.slider', row.child()).slideDown(150)
        openedRowIpt = row
        cargarLlavesIpt(rowData, $('#iptLlaves_' + rowData.IdIndicador))
    })

    dtEvents.on('click', '.ipt-llaves, .ipt-llave-row, .ipt-t, .btnAsignarLlave, .btnQuitarLlave', function (e) {
        e.stopPropagation()
    })

    dtEvents.on('keydown', '.ipt-t', function (e) {
        if (e.key !== 'Enter') {
            return
        }
        e.preventDefault()
        e.stopPropagation()
        guardarTrimestreFila($(this).closest('.ipt-llave-row'), $(this))
    })

    dtEvents.on('click', '.btnAsignarLlave, .btnQuitarLlave', async function (e) {
        e.stopPropagation()
        const $btn = $(this)
        const $row = $btn.closest('.ipt-llave-row')
        const dtRow = indicadorDeFilaLlave($row)
        const indicador = dtRow ? dtRow.data() : null
        if (!indicador) {
            return
        }
        const esQuitar = $btn.hasClass('btnQuitarLlave')
        const datos = new FormData()
        datos.append('idIndicador', indicador.IdIndicador)
        datos.append('tipo', indicador.Tipo)
        datos.append('idObjEspecifico', iptConfig.idObjEspecifico || '')
        datos.append('idLlavePresupuestaria', $row.data('idllave'))

        try {
            const resp = await ajaxPromise({
                url: baseUrlIpt + 'cambiar-estado-llave',
                data: datos,
                spinnerBtn: $btn,
                successMsg: esQuitar ? 'Llave retirada de la programación.' : 'Llave programada.'
            })
            const saved = (resp && resp.data) || {}
            if (esQuitar) {
                $row.find('.ipt-t').val(0).prop('readonly', true)
                $row.data('idmetalave', '')
                $row.attr('data-idmetalave', '')
                pintarFilaLlave($row, indicador.Tipo)
                $row.find('.ipt-llave-acciones').html(htmlAccionLlave(indicador, false))
            } else {
                if (saved.IdProgramacionMetaLLlave) {
                    $row.data('idmetalave', saved.IdProgramacionMetaLLlave)
                    $row.attr('data-idmetalave', saved.IdProgramacionMetaLLlave)
                }
                $row.find('.ipt-t').prop('readonly', false)
                pintarFilaLlave($row, indicador.Tipo)
                $row.find('.ipt-llave-acciones').html(htmlAccionLlave(indicador, true))
            }
        } catch (err) {
            console.error(err)
        }
    })

    $(document).on('click', '#refreshTable', function (e) {
        e.preventDefault()
        e.stopPropagation()
        dt_ipt.rows().every(function () {
            if (this.child && this.child.isShown()) {
                this.child.hide()
                $(this.node()).removeClass('shown')
            }
        })
        openedRowIpt = null
        dt_ipt.ajax.reload(null, false)
    })

    $(document).on('keyup', '#buscarIpt', function () {
        dt_ipt.search($(this).val()).draw()
    })
})
