var dt_ipt
var iptConfig = window.iptConfig || {idObjEspecifico: ''}

function iptTexto(valor) {
    return $('<div>').text(valor == null ? '' : String(valor)).html()
}

function iptEstadoBadge(estado) {
    const mapa = {
        completo: {clase: 'completo', texto: 'Completo'},
        parcial: {clase: 'parcial', texto: 'Parcial'},
        pendiente: {clase: 'pendiente', texto: 'Pendiente'}
    }
    const meta = mapa[estado] || mapa.pendiente
    return `<span class="ipt-badge ${meta.clase}">${meta.texto}</span>`
}

function iptTipoBadge(tipo) {
    const label = tipo === 'presupuestario' ? 'Presupuestario' : 'Estratégico'
    return `<span class="ipt-tipo ${tipo}">${label}</span>`
}

function iptPadTrimestre(valor) {
    const n = parseInt(valor, 10)
    return String(isNaN(n) ? 0 : n).padStart(2, '0')
}

function actualizarContadoresIpt(api) {
    const tabla = api || dt_ipt
    if (!tabla) {
        return
    }
    let completo = 0
    let pendiente = 0
    tabla.rows({search: 'applied'}).every(function () {
        if ((this.data() || {}).EstadoProgramacion === 'completo') {
            completo++
        } else {
            pendiente++
        }
    })
    $('#iptCountCompleto').text(completo)
    $('#iptCountPendiente').text(pendiente)
}

function htmlTrimestresIndicador(row) {
    return `
        <div class="ipt-trimestres">
            <span>T1: <strong class="ipt-sum-t1">${iptPadTrimestre(row.T1)}</strong></span>
            <span>T2: <strong class="ipt-sum-t2">${iptPadTrimestre(row.T2)}</strong></span>
            <span>T3: <strong class="ipt-sum-t3">${iptPadTrimestre(row.T3)}</strong></span>
            <span>T4: <strong class="ipt-sum-t4">${iptPadTrimestre(row.T4)}</strong></span>
        </div>
    `
}

$(document).ready(function () {
    dt_ipt = $('#tablaListaProgramacionTrimestral').DataTable({
        layout: {topStart: null, topEnd: null, bottomStart: null, bottomEnd: null, bottom: null},
        paging: false,
        info: false,
        order: [[1, 'asc']],
        language: {
            emptyTable: 'No hay indicadores relacionados con el objetivo específico',
            zeroRecords: 'No se encontraron coincidencias'
        },
        ajax: {
            method: 'POST',
            dataType: 'json',
            url: 'index.php?r=Planificacion/indicador-programacion-trimestral/listar-indicadores',
            data: {idObjEspecifico: iptConfig.idObjEspecifico || ''},
            dataSrc: 'data',
            error: function (xhr) {
                const data = xhr.responseJSON || {}
                MostrarMensaje('error', GenerarMensajeError(data.message || data.mensaje || 'Error'), data.errors || [])
            }
        },
        initComplete: function () {
            $('#dticTableLoading').hide()
            $('#dticTableContainer').fadeIn(250)
        },
        drawCallback: function () {
            actualizarContadoresIpt(this.api())
        },
        columns: [
            {
                data: null,
                orderable: false,
                className: 'expandible',
                render: function (data, type, row) {
                    const descripcion = (row.indicador && row.indicador.Descripcion) || row.Descripcion || ''
                    if (type !== 'display') {
                        return descripcion
                    }
                    return `
                        <div class="ipt-card-row card-row">
                            <span class="row-num">${iptTexto(row.Codigo)}</span>
                            <div class="patient">
                                <div class="avatar" style="background:${row.Tipo === 'presupuestario' ? '#d97706' : '#0284c7'}">${iptTexto(String(row.Codigo || 'IN').slice(0, 2))}</div>
                                <div>
                                    <p class="patient-name">
                                        ${iptTexto(descripcion)}
                                        <span class="code-badge">${iptTexto(row.Codigo)}</span>
                                    </p>
                                    <p class="patient-meta">Clic para programar trimestres por llave</p>
                                </div>
                            </div>
                            ${htmlTrimestresIndicador(row)}
                            <div class="ipt-card-badges">
                                <div class="ipt-card-badges-top">
                                    ${iptTipoBadge(row.Tipo)}
                                    ${iptEstadoBadge(row.EstadoProgramacion)}
                                </div>
                                <div class="ipt-llave-meta ipt-indicador-totales">${iptTexto(row.MetaTrimestral)} / ${iptTexto(row.MetaAnual)}</div>
                            </div>
                        </div>
                    `
                }
            },
            {data: 'Codigo', type: 'num', visible: false},
            {data: 'IdIndicador', visible: false, searchable: false}
        ]
    })
})
