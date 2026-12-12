$(document).ready(function () {
    const EMPTY = '00000000-0000-0000-0000-000000000000';
    const baseUrl = 'index.php?r=Planificacion/indicador-presupuestario/';
    let idIndicadorPresupuestario = EMPTY;

    $('#btnMostrarCrear').on('click', () => mostrarFormulario());
    $('#btnCancelar').on('click', ocultarFormulario);

    $('#btnGuardar').on('click', async function () {
        if (!$('#formIndicadorPresupuestario').valid()) return;

        const datos = new FormData();
        datos.append('idIndicadorPresupuestario', idIndicadorPresupuestario);
        datos.append('codigo', $('#codigo').val());
        datos.append('meta', $('#meta').val());
        datos.append('lineaBase', $('#lineaBase').val());
        datos.append('descripcion', $('#descripcion').val());
        datos.append('idObjInstitucional', indicadorPresupuestario_s2ObjInstitucional.val());
        datos.append('idTipoResultado', indicadorPresupuestario_s2TipoResultado.val());
        datos.append('idCategoriaIndicador', indicadorPresupuestario_s2CategoriaIndicador.val());
        datos.append('idUnidadIndicador', indicadorPresupuestario_s2UnidadIndicador.val());

        try {
            await ajaxPromise({
                url: baseUrl + (idIndicadorPresupuestario === EMPTY ? 'guardar' : 'actualizar'),
                data: datos,
                spinnerBtn: $(this),
                cancelBtn: $('#btnCancelar'),
                successMsg: 'Indicador presupuestario guardado correctamente.',
                reloadTable: dt_indicadorPresupuestario
            });
        } catch (error) {
            console.error('No se pudo guardar el Indicador presupuestario.', error);
        }
    });

    $('#tablaListaIndicadoresPresupuestarios').on('click', '.btn-edit', async function () {
        const row = dt_indicadorPresupuestario.row($(this).closest('tr')).data();
        idIndicadorPresupuestario = row.IdIndicador;

        try {
            const response = await ajaxPromise({
                url: baseUrl + 'buscar',
                data: crearFormData('idIndicadorPresupuestario', idIndicadorPresupuestario),
                spinnerBtn: $(this)
            });
            const data = response.data;

            $('#codigo').val(data.Codigo);
            $('#meta').val(data.Meta);
            $('#lineaBase').val(data.LineaBase);
            $('#descripcion').val(data.Descripcion);
            indicadorPresupuestario_s2ObjInstitucional.val(data.IdObjInstitucional).trigger('change');
            indicadorPresupuestario_s2TipoResultado.val(data.IdTipoResultado).trigger('change');
            indicadorPresupuestario_s2CategoriaIndicador.val(data.IdCategoriaIndicador).trigger('change');
            indicadorPresupuestario_s2UnidadIndicador.val(data.IdUnidadIndicador).trigger('change');
            mostrarFormulario(false);
        } catch (error) {
            console.error('No se pudo obtener el Indicador presupuestario.', error);
        }
    });

    $('#tablaListaIndicadoresPresupuestarios').on('click', '.btn-toggle-estado', async function () {
        const btn = $(this);
        const row = dt_indicadorPresupuestario.row(btn.closest('tr')).data();

        try {
            const response = await ajaxPromise({
                url: baseUrl + 'cambiar-estado',
                data: crearFormData('idIndicadorPresupuestario', row.IdIndicador),
                spinnerBtn: btn,
                successMsg: 'Estado actualizado correctamente.'
            });
            cambiarEstadoBtnDtic(btn, response.data);
        } catch (error) {
            console.error('No se pudo cambiar el estado.', error);
        }
    });

    $('#tablaListaIndicadoresPresupuestarios').on('click', '.btn-delete', function () {
        const row = dt_indicadorPresupuestario.row($(this).closest('tr')).data();

        Swal.fire({
            icon: 'warning',
            title: 'Confirmación',
            text: '¿Eliminar el Indicador presupuestario seleccionado?',
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then(async result => {
            if (!result.isConfirmed) return;

            try {
                await ajaxPromise({
                    url: baseUrl + 'eliminar',
                    data: crearFormData('idIndicadorPresupuestario', row.IdIndicador),
                    successMsg: 'Indicador presupuestario eliminado correctamente.',
                    reloadTable: dt_indicadorPresupuestario
                });
            } catch (error) {
                console.error('No se pudo eliminar el Indicador presupuestario.', error);
            }
        });
    });

    $('#formIndicadorPresupuestario').validate({
        rules: {
            codigo: {
                required: true,
                digits: true,
                min: 1,
                remote: {
                    url: baseUrl + 'verificar-codigo',
                    type: 'post',
                    dataType: 'json',
                    data: {
                        codigo: () => $('#codigo').val(),
                        idIndicadorPresupuestario: () => idIndicadorPresupuestario
                    }
                }
            },
            meta: {required: true, digits: true, min: 0},
            lineaBase: {required: true, digits: true, min: 0},
            descripcion: {required: true, minlength: 2, maxlength: 500},
            idObjInstitucional: {required: true},
            idTipoResultado: {required: true},
            idCategoriaIndicador: {required: true},
            idUnidadIndicador: {required: true}
        },
        messages: {
            codigo: {
                required: 'Debe ingresar el código.',
                digits: 'Solo se permiten números enteros.',
                min: 'El código debe ser mayor que cero.',
                remote: 'El código ya está en uso en la gestión activa.'
            },
            meta: {
                required: 'Debe ingresar la meta.',
                digits: 'Solo se permiten números enteros.',
                min: 'La meta debe ser mayor o igual a cero.'
            },
            lineaBase: {
                required: 'Debe ingresar la línea base.',
                digits: 'Solo se permiten números enteros.',
                min: 'La línea base debe ser mayor o igual a cero.'
            },
            descripcion: {
                required: 'Debe ingresar la descripción.',
                minlength: 'La descripción debe tener al menos 2 caracteres.',
                maxlength: 'La descripción admite hasta 500 caracteres.'
            },
            idObjInstitucional: {required: 'Seleccione el objetivo institucional.'},
            idTipoResultado: {required: 'Seleccione el tipo de resultado.'},
            idCategoriaIndicador: {required: 'Seleccione la categoría.'},
            idUnidadIndicador: {required: 'Seleccione la unidad.'}
        },
        errorElement: 'div',
        errorPlacement: function (error, element) {
            error.addClass('invalid-feedback');
            error.insertAfter(element.next('.select2').length ? element.next('.select2') : element);
        },
        highlight: element => $(element).addClass('is-invalid').removeClass('is-valid'),
        unhighlight: element => $(element).addClass('is-valid').removeClass('is-invalid')
    });

    function mostrarFormulario(limpiar = true) {
        if (limpiar) limpiarFormulario();
        $('#btnMostrarCrear').removeClass('closed').addClass('opened');
        $('#divTabla').hide(300);
        $('#divDatos').show(300);
    }

    function ocultarFormulario() {
        limpiarFormulario();
        $('#btnMostrarCrear').removeClass('opened').addClass('closed');
        $('#divDatos').hide(300);
        $('#divTabla').show(300);
    }

    function limpiarFormulario() {
        idIndicadorPresupuestario = EMPTY;
        $('#formIndicadorPresupuestario').trigger('reset');
        $('#formIndicadorPresupuestario :input').removeClass('is-invalid is-valid');
        indicadorPresupuestario_s2ObjInstitucional.val(null).trigger('change');
        indicadorPresupuestario_s2TipoResultado.val(null).trigger('change');
        indicadorPresupuestario_s2CategoriaIndicador.val(null).trigger('change');
        indicadorPresupuestario_s2UnidadIndicador.val(null).trigger('change');
    }

    function crearFormData(nombre, valor) {
        const datos = new FormData();
        datos.append(nombre, valor);
        return datos;
    }
});
