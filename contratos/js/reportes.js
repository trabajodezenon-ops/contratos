// Variables globales
let reporteData = {
    resumen: {},
    detalle: [],
    graficos: {}
};

// ========== FUNCIONES GENERALES ==========

function showAlert(message, type = 'success') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    alertDiv.style.top = '20px';
    alertDiv.style.right = '20px';
    alertDiv.style.zIndex = '9999';
    alertDiv.style.minWidth = '300px';
    alertDiv.innerHTML = `
        <strong>${type === 'success' ? '✓' : type === 'danger' ? '✗' : '!'}</strong> ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alertDiv);
    
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.remove();
        }
    }, 5000);
}

function formatCurrency(amount) {
    if (!amount && amount !== 0) return '$0.00';
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(amount);
}

function formatDate(dateString) {
    if (!dateString || dateString === 'null' || dateString === '0000-00-00') return 'N/A';
    try {
        const date = new Date(dateString);
        return date.toLocaleDateString('es-MX');
    } catch (e) {
        return 'N/A';
    }
}

function showModal(modalId) {
    const modalElement = document.getElementById(modalId);
    if (modalElement) {
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
    }
}

// ========== FUNCIONES DE FILTROS ==========

async function cargarFiltrosReportes() {
    try {
        // Cargar años
        await cargarAnios();
        
        // Cargar gerencias
        const gerenciasResponse = await fetch('php/catalogos/gerencias.php');
        if (gerenciasResponse.ok) {
            const gerencias = await gerenciasResponse.json();
            const select = document.getElementById('filtroGerencia');
            if (select && Array.isArray(gerencias)) {
                select.innerHTML = '<option value="">Todas las gerencias</option>';
                gerencias.forEach(gerencia => {
                    if (gerencia.estatus == 1) {
                        select.innerHTML += `<option value="${gerencia.id_gerencia}">${gerencia.nombre}</option>`;
                    }
                });
            }
        }
        
        // Cargar departamentos
        const deptosResponse = await fetch('php/catalogos/departamentos.php');
        if (deptosResponse.ok) {
            const departamentos = await deptosResponse.json();
            const select = document.getElementById('filtroDepartamento');
            if (select && Array.isArray(departamentos)) {
                select.innerHTML = '<option value="">Todos los departamentos</option>';
                departamentos.forEach(depto => {
                    if (depto.estatus == 1) {
                        select.innerHTML += `<option value="${depto.id_departamento}">${depto.nombre}</option>`;
                    }
                });
            }
        }
        
        // Cargar categorías
        const categoriasResponse = await fetch('php/catalogos/categorias.php');
        if (categoriasResponse.ok) {
            const categorias = await categoriasResponse.json();
            const select = document.getElementById('filtroCategoria');
            if (select && Array.isArray(categorias)) {
                select.innerHTML = '<option value="">Todas las categorías</option>';
                categorias.forEach(categoria => {
                    if (categoria.estatus == 1) {
                        select.innerHTML += `<option value="${categoria.id_categoria}">${categoria.nombre}</option>`;
                    }
                });
            }
        }
        
    } catch (error) {
        console.error('Error cargando filtros de reportes:', error);
    }
}

async function cargarAnios() {
    try {
        const response = await fetch('php/reportes/anios.php');
        
        if (response.ok) {
            const data = await response.json();
            const select = document.getElementById('filtroAnio');
            if (select && Array.isArray(data)) {
                select.innerHTML = '<option value="">Todos los años</option>';
                data.forEach(anio => {
                    select.innerHTML += `<option value="${anio}">${anio}</option>`;
                });
            }
        }
    } catch (error) {
        console.error('Error cargando años:', error);
        // Si falla, usar años por defecto
        const select = document.getElementById('filtroAnio');
        if (select) {
            const currentYear = new Date().getFullYear();
            select.innerHTML = '<option value="">Todos los años</option>';
            for (let year = currentYear; year >= currentYear - 5; year--) {
                select.innerHTML += `<option value="${year}">${year}</option>`;
            }
        }
    }
}

async function aplicarFiltrosReportes() {
    const filtroAnio = document.getElementById('filtroAnio').value;
    const filtroGerencia = document.getElementById('filtroGerencia').value;
    const filtroDepartamento = document.getElementById('filtroDepartamento').value;
    const filtroCategoria = document.getElementById('filtroCategoria').value;
    
    try {
        showAlert('Generando reporte con filtros...', 'info');
        await cargarReportes(filtroAnio, filtroGerencia, filtroDepartamento, filtroCategoria);
        showAlert('Reporte generado exitosamente', 'success');
    } catch (error) {
        console.error('Error aplicando filtros:', error);
        showAlert('Error al generar reporte: ' + error.message, 'danger');
    }
}

function limpiarFiltrosReportes() {
    document.getElementById('filtroAnio').value = '';
    document.getElementById('filtroGerencia').value = '';
    document.getElementById('filtroDepartamento').value = '';
    document.getElementById('filtroCategoria').value = '';
    
    cargarReportes();
    showAlert('Filtros limpiados', 'info');
}

// ========== FUNCIONES DE CARGA DE REPORTES ==========

async function cargarReportes(anio = '', gerencia = '', departamento = '', categoria = '') {
    try {
        // Construir URL con filtros
        let url = 'php/reportes/datos.php?';
        const params = [];
        
        if (anio) params.push(`anio=${anio}`);
        if (gerencia) params.push(`gerencia=${gerencia}`);
        if (departamento) params.push(`departamento=${departamento}`);
        if (categoria) params.push(`categoria=${categoria}`);
        
        if (params.length > 0) {
            url += params.join('&');
        }
        
        console.log('Cargando reportes desde:', url);
        
        const response = await fetch(url);
        
        if (!response.ok) {
            const errorText = await response.text();
            throw new Error(`HTTP ${response.status}: ${errorText.substring(0, 100)}`);
        }
        
        const data = await response.json();
        
        // Verificar si es un objeto de error
        if (data && typeof data === 'object' && data.error) {
            throw new Error(data.error);
        }
        
        if (data.success) {
            reporteData = data;
            
            // Actualizar estadísticas
            actualizarEstadisticas(data.resumen);
            
            // Actualizar tabla detallada
            actualizarTablaDetallada(data.detalle);
            
            // Generar gráficos
            generarGraficos(data.graficos);
            
        } else {
            throw new Error(data.error || 'Error en los datos del reporte');
        }
        
    } catch (error) {
        console.error('Error cargando reportes:', error);
        showAlert('Error al cargar reportes: ' + error.message, 'danger');
        
        // Mostrar datos vacíos
        actualizarEstadisticas({});
        actualizarTablaDetallada([]);
    }
}

function actualizarEstadisticas(resumen) {
    document.getElementById('totalContratosReporte').textContent = resumen.total_contratos || 0;
    document.getElementById('montoTotalReporte').textContent = formatCurrency(resumen.monto_total || 0);
    document.getElementById('totalEjercidoReporte').textContent = formatCurrency(resumen.total_ejercido || 0);
    document.getElementById('porcentajeEjercidoReporte').textContent = `${resumen.porcentaje_ejercido || 0}%`;
}

function actualizarTablaDetallada(detalle) {
    const tbody = document.getElementById('reporte-detallado-body');
    if (!tbody) return;
    
    if (!Array.isArray(detalle) || detalle.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="9" class="text-center text-muted">No hay datos para mostrar</td>
            </tr>`;
        return;
    }
    
    let html = '';
    detalle.forEach(item => {
        const porcentaje = item.porcentaje_ejercido || 0;
        const saldo = (item.total_contratado || 0) - (item.total_ejercido || 0);
        
        // Determinar color del porcentaje
        let porcentajeClass = '';
        if (porcentaje >= 80) {
            porcentajeClass = 'text-success fw-bold';
        } else if (porcentaje >= 50) {
            porcentajeClass = 'text-warning';
        } else {
            porcentajeClass = 'text-danger';
        }
        
        html += `
            <tr>
                <td><strong>${item.contrato || 'N/A'}</strong></td>
                <td>${item.gerencia_nombre || 'N/A'}</td>
                <td>${item.departamento_nombre || 'N/A'}</td>
                <td>${item.categoria_nombre || 'N/A'}</td>
                <td>${item.concepto_nombre || 'N/A'}</td>
                <td class="fw-bold">${formatCurrency(item.total_contratado || 0)}</td>
                <td class="text-info">${formatCurrency(item.total_ejercido || 0)}</td>
                <td class="${porcentajeClass}">${porcentaje}%</td>
                <td class="text-primary">${formatCurrency(saldo)}</td>
            </tr>`;
    });
    
    tbody.innerHTML = html;
}

// ========== FUNCIONES DE GRÁFICOS ==========

function generarGraficos(datosGraficos) {
    // 1. Gráfico de distribución por gerencia
    generarGraficoGerencias(datosGraficos.gerencias || []);
    
    // 2. Gráfico de ejercido mensual
    generarGraficoEjercidoMensual(datosGraficos.ejercido_mensual || []);
    
    // 3. Gráfico de contratos por categoría
    generarGraficoCategorias(datosGraficos.categorias || []);
    
    // 4. Gráfico comparativo
    generarGraficoComparativa(datosGraficos.comparativa || []);
}

function generarGraficoGerencias(datos) {
    const seriesData = datos.map(item => ({
        name: item.nombre || 'Sin nombre',
        y: parseFloat(item.total || 0)
    }));
    
    Highcharts.chart('chartGerencias', {
        chart: {
            type: 'pie',
            backgroundColor: 'transparent'
        },
        title: {
            text: ''
        },
        subtitle: {
            text: 'Distribución del monto total por gerencia'
        },
        tooltip: {
            pointFormat: '{series.name}: <b>{point.percentage:.1f}%</b><br>Monto: <b>{point.y:,.2f}</b>'
        },
        accessibility: {
            point: {
                valueSuffix: '%'
            }
        },
        plotOptions: {
            pie: {
                allowPointSelect: true,
                cursor: 'pointer',
                dataLabels: {
                    enabled: true,
                    format: '<b>{point.name}</b>: {point.percentage:.1f} %'
                },
                showInLegend: true
            }
        },
        series: [{
            name: 'Monto',
            colorByPoint: true,
            data: seriesData
        }],
        credits: {
            enabled: false
        }
    });
}

function generarGraficoEjercidoMensual(datos) {
    const meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
    const datosMensuales = new Array(12).fill(0);
    
    datos.forEach(item => {
        if (item.mes >= 1 && item.mes <= 12) {
            datosMensuales[item.mes - 1] = parseFloat(item.total || 0);
        }
    });
    
    Highcharts.chart('chartEjercidoMensual', {
        chart: {
            type: 'column',
            backgroundColor: 'transparent'
        },
        title: {
            text: ''
        },
        subtitle: {
            text: 'Ejercido mensual acumulado'
        },
        xAxis: {
            categories: meses,
            crosshair: true
        },
        yAxis: {
            min: 0,
            title: {
                text: 'Monto ($)'
            },
            labels: {
                format: '${value:,.0f}'
            }
        },
        tooltip: {
            headerFormat: '<span style="font-size:10px">{point.key}</span><table>',
            pointFormat: '<tr><td style="color:{series.color};padding:0">{series.name}: </td>' +
                '<td style="padding:0"><b>${point.y:,.2f}</b></td></tr>',
            footerFormat: '</table>',
            shared: true,
            useHTML: true
        },
        plotOptions: {
            column: {
                pointPadding: 0.2,
                borderWidth: 0,
                color: '#0d6efd'
            }
        },
        series: [{
            name: 'Ejercido',
            data: datosMensuales
        }],
        credits: {
            enabled: false
        }
    });
}

function generarGraficoCategorias(datos) {
    const seriesData = datos.map(item => ({
        name: item.nombre || 'Sin nombre',
        y: parseInt(item.cantidad || 0)
    }));
    
    Highcharts.chart('chartCategorias', {
        chart: {
            type: 'pie',
            backgroundColor: 'transparent'
        },
        title: {
            text: ''
        },
        subtitle: {
            text: 'Cantidad de contratos por categoría'
        },
        tooltip: {
            pointFormat: '{series.name}: <b>{point.y}</b> contratos<br>Porcentaje: <b>{point.percentage:.1f}%</b>'
        },
        accessibility: {
            point: {
                valueSuffix: ' contratos'
            }
        },
        plotOptions: {
            pie: {
                allowPointSelect: true,
                cursor: 'pointer',
                dataLabels: {
                    enabled: true,
                    format: '<b>{point.name}</b>: {point.y}'
                },
                showInLegend: true
            }
        },
        series: [{
            name: 'Contratos',
            colorByPoint: true,
            data: seriesData
        }],
        credits: {
            enabled: false
        }
    });
}

function generarGraficoComparativa(datos) {
    const categorias = datos.map(item => item.nombre || 'Sin nombre');
    const datosContratado = datos.map(item => parseFloat(item.contratado || 0));
    const datosEjercido = datos.map(item => parseFloat(item.ejercido || 0));
    
    Highcharts.chart('chartComparativa', {
        chart: {
            type: 'bar',
            backgroundColor: 'transparent'
        },
        title: {
            text: ''
        },
        subtitle: {
            text: 'Comparativa entre monto contratado y ejercido'
        },
        xAxis: {
            categories: categorias,
            title: {
                text: null
            }
        },
        yAxis: {
            min: 0,
            title: {
                text: 'Monto ($)',
                align: 'high'
            },
            labels: {
                overflow: 'justify',
                format: '${value:,.0f}'
            }
        },
        tooltip: {
            valuePrefix: '$',
            valueDecimals: 2
        },
        plotOptions: {
            bar: {
                dataLabels: {
                    enabled: true,
                    format: '${point.y:,.0f}'
                }
            }
        },
        legend: {
            layout: 'vertical',
            align: 'right',
            verticalAlign: 'top',
            x: -40,
            y: 80,
            floating: true,
            borderWidth: 1,
            backgroundColor: Highcharts.defaultOptions.legend.backgroundColor || '#FFFFFF',
            shadow: true
        },
        series: [{
            name: 'Contratado',
            data: datosContratado,
            color: '#0d6efd'
        }, {
            name: 'Ejercido',
            data: datosEjercido,
            color: '#198754'
        }],
        credits: {
            enabled: false
        }
    });
}

// ========== FUNCIONES DE EXPORTACIÓN ==========

function exportarReportes() {
    showModal('modalExportar');
}

function confirmarExportacion() {
    const formato = document.getElementById('formatoExportacion').value;
    const incluirGraficos = document.getElementById('incluirGraficos').value;
    const rangoFechas = document.getElementById('rangoFechas').value;
    
    showAlert(`Exportando reporte en formato ${formato.toUpperCase()}...`, 'info');
    
    // Simular exportación
    setTimeout(() => {
        showAlert('Reporte exportado exitosamente', 'success');
        // Cerrar modal
        const modal = bootstrap.Modal.getInstance(document.getElementById('modalExportar'));
        if (modal) modal.hide();
    }, 1500);
}

// ========== INICIALIZACIÓN ==========

document.addEventListener('DOMContentLoaded', function() {
    cargarFiltrosReportes();
    cargarReportes();
});

// Exportar funciones globalmente
window.aplicarFiltrosReportes = aplicarFiltrosReportes;
window.limpiarFiltrosReportes = limpiarFiltrosReportes;
window.exportarReportes = exportarReportes;
window.confirmarExportacion = confirmarExportacion;