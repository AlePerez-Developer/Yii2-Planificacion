let dt_indicadorPresupuestario = null;

$(document).ready(function () {
    dt_indicadorPresupuestario = $('#tablaListaIndicadoresPresupuestarios').DataTable({
        initComplete: function () {
            $('div.dt-search').append(`
                <button id="refreshTable" class="btn-refresh">
                    <i class="fas fa-sync-alt fa-spin"></i>
                </button>
            `);
            $('#dticTableLoading').hide();
            $('#dticTableContainer').fadeIn(250);
        },
        ajax: {
            method: 'POST',
            dataType: 'json',
            cache: false,
            contentType: false,
            processData: false,
            url: 'index.php?r=Planificacion/indicador-presupuestario/listar-todo',
            dataSrc: 'data',
            error: function (xhr) {
                const data = xhr.responseJSON || {};
                MostrarMensaje(
                    'error',
                    GenerarMensajeError(data.message || 'No se pudieron cargar los indicadores presupuestarios.'),
                    data.errors
                );
            }
        },
        columns: [
            {
                data: 'Codigo',
                className: 'text-center',
                width: '60px',
                orderable: false,
                searchable: false,
                render: data => `<div class="badge-codigo">${data != null && data !== '' ? data : ''}</div>`
            },
            {data: 'Codigo', visible: false},
            {
                data: null,
                render: function (data, type, row) {
                    const indicador = row.indicador || {};
                    const descripcion = indicador.Descripcion || row.Descripcion || '';
                    if (type !== 'display') return descripcion;

                    const unidad = indicador.unidadIndicador || indicador.catUnidadesIndicadores || {};
                    const resultado = indicador.tipoResultado || indicador.catTiposResultados || {};
                    const categoria = indicador.categoriaIndicador || indicador.catCategoriasIndicadores || {};
                    const lineaBase = indicador.LineaBase != null ? indicador.LineaBase : row.LineaBase;
                    const meta = indicador.Meta != null ? indicador.Meta : row.Meta;
                    const obj = row.objetivoInstitucional || {};

                    return `
                        <div class="dtic-code-container">
                            <span class="dtic-code-text">Indicador presupuestario N°</span>
                            <div class="dtic-code-badge">${row.Codigo != null ? row.Codigo : ''}</div>
                        </div>
                        <div class="dtic-item-main">${descripcion}</div>
                        <div class="dtic-item-sub">
                            <b>Objetivo institucional:</b> ${obj.Objetivo || ''}
                        </div>
                        <div class="dtic-item-sub">
                            <b>Línea base:</b> ${lineaBase != null ? lineaBase : ''}
                            &nbsp;&nbsp;
                            <b>Meta:</b> ${meta != null ? meta : ''}
                        </div>
                        <div class="acc-footer mt-2" style="display:flex; gap:10px; flex-wrap:wrap">
                            <span class="badge-result">${unidad.Descripcion || ''}</span>
                            <span class="badge-result">${resultado.Descripcion || ''}</span>
                            <span class="badge-result">${categoria.Descripcion || ''}</span>
                        </div>
                    `;
                }
            },
            {
                data: 'CodigoEstado',
                className: 'text-center',
                width: '90px',
                orderable: false,
                searchable: false,
                render: function (data, type) {
                    if (type !== 'display') return data;
                    if (window.poaPuedeEditar === false) {
                        return data === ESTADO_VIGENTE ? 'Vigente' : 'Caducado';
                    }

                    return data === ESTADO_VIGENTE
                        ? `<button type="button" class="estado-on btn-toggle-estado">
                               <span class="btn_ico"><i class="fas fa-check-circle"></i></span>
                               <span class="btn_text">Vigente</span>
                           </button>`
                        : `<button type="button" class="estado-off btn-toggle-estado">
                               <span class="btn_ico"><i class="fas fa-times-circle"></i></span>
                               <span class="btn_text">Caducado</span>
                           </button>`;
                }
            },
            {
                data: 'IdIndicador',
                className: 'text-center',
                width: '140px',
                orderable: false,
                searchable: false,
                render: () => htmlAccionesPoa()
            }
        ]
    });

    $(document).on('click', '#refreshTable', () => dt_indicadorPresupuestario.ajax.reload());
});
