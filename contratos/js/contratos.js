// Variables globales
let catalogosData = {
    gerencias: [],
    departamentos: [],
    categorias: [],
    conceptos: [],
    unidades: []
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

function closeModal(modalId) {
    const modalElement = document.getElementById(modalId);
    if (modalElement) {
        const modal = bootstrap.Modal.getInstance(modalElement);
        if (modal) {
            modal.hide();
        } else {
            const newModal = new bootstrap.Modal(modalElement);
            newModal.hide();
        }
    }
}

function showModal(modalId) {
    const modalElement = document.getElementById(modalId);
    if (modalElement) {
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
    }
}

function limpiarFormularioContrato() {
    const form = document.getElementById('formContrato');
    if (form) {
        form.reset();
        document.getElementById('contratoId').value = '';
        document.getElementById('contratoOriginal').value = '';
        document.getElementById('totalContrato').value = '';
        document.getElementById('estatus').value = '1';
    }
}

function calcularTotalContrato() {
    const precioUnitario = parseFloat(document.getElementById('precioUnitario').value) || 0;
    const cantidadContratada = parseFloat(document.getElementById('cantidadContratada').value) || 0;
    const total = precioUnitario * cantidadContratada;
    
    document.getElementById('totalContrato').value = formatCurrency(total);
    return total;
}

// ========== FUNCIONES DE CARGA DE DATOS ==========

async function cargarContratos() {
    try {
        const response = await fetch('php/contratos/contratos.php');
        
        if (!response.ok) {
            throw new Error(`Error HTTP ${response.status}`);
        }
        
        const data = await response.json();
        
        // Verificar si es un objeto de error
        if (data && typeof data === 'object' && data.error) {
            throw new Error(data.error);
        }
        
        // Verificar que sea un array
        if (!Array.isArray(data)) {
            console.warn('La respuesta no es un array:', data);
            actualizarTablaContratos([]);
            return;
        }
        
        actualizarTablaContratos(data);
        
    } catch (error) {
        console.error('Error cargando contratos:', error);
        showAlert('Error al cargar los contratos: ' + error.message, 'danger');
        
        const tbody = document.getElementById('contratos-table-body');
        if (tbody) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="13" class="text-center text-danger">
                        Error al cargar datos: ${error.message}
                    </td>
                </tr>`;
        }
    }
}

function actualizarTablaContratos(contratos) {
    const tbody = document.getElementById('contratos-table-body');
    if (!tbody) return;
    
    if (!Array.isArray(contratos) || contratos.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="13" class="text-center text-muted">No hay contratos registrados</td>
            </tr>`;
        return;
    }
    
    let html = '';
    contratos.forEach(contrato => {
        const total = (parseFloat(contrato.precio_unitario) || 0) * (parseFloat(contrato.cantidad_contratada) || 0);
        const estatusBadge = contrato.estatus == 1 
            ? '<span class="badge bg-success">Activo</span>'
            : '<span class="badge bg-danger">Inactivo</span>';
        
        html += `
            <tr>
                <td>${contrato.id || 'N/A'}</td>
                <td><strong>${contrato.contrato || 'N/A'}</strong></td>
                <td>${contrato.gerencia_nombre || 'N/A'}</td>
                <td>${contrato.departamento_nombre || 'N/A'}</td>
                <td>${contrato.categoria_nombre || 'N/A'}</td>
                <td>${contrato.concepto_nombre || 'N/A'}</td>
                <td>${formatCurrency(contrato.precio_unitario)}</td>
                <td>${contrato.cantidad_contratada || 0}</td>
                <td class="fw-bold">${formatCurrency(total)}</td>
                <td>${formatDate(contrato.fecha_inicio)}</td>
                <td>${formatDate(contrato.fecha_termino)}</td>
                <td>${estatusBadge}</td>
                <td>
                    <div class="btn-group" role="group">
                        <button class="btn btn-sm btn-info me-1" onclick="verDetalles(${contrato.id})" title="Ver detalles">
                            <i class="bi bi-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-warning me-1" onclick="editarContrato(${contrato.id})" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="eliminarContrato(${contrato.id}, '${contrato.contrato}')" title="Eliminar">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>`;
    });
    
    tbody.innerHTML = html;
}

async function cargarCatalogosFiltros() {
    try {
        // Cargar gerencias
        const gerenciasResponse = await fetch('php/catalogos/gerencias.php');
        if (gerenciasResponse.ok) {
            const gerencias = await gerenciasResponse.json();
            const selectGerencia = document.getElementById('filtroGerencia');
            if (selectGerencia && Array.isArray(gerencias)) {
                selectGerencia.innerHTML = '<option value="">Todas las gerencias</option>';
                gerencias.forEach(gerencia => {
                    if (gerencia.estatus == 1) {
                        selectGerencia.innerHTML += `<option value="${gerencia.id_gerencia}">${gerencia.nombre}</option>`;
                    }
                });
            }
        }
        
        // Cargar departamentos
        const deptosResponse = await fetch('php/catalogos/departamentos.php');
        if (deptosResponse.ok) {
            const departamentos = await deptosResponse.json();
            const selectDepto = document.getElementById('filtroDepartamento');
            if (selectDepto && Array.isArray(departamentos)) {
                selectDepto.innerHTML = '<option value="">Todos los departamentos</option>';
                departamentos.forEach(depto => {
                    if (depto.estatus == 1) {
                        selectDepto.innerHTML += `<option value="${depto.id_departamento}">${depto.nombre}</option>`;
                    }
                });
            }
        }
        
        // Cargar categorías
        const categoriasResponse = await fetch('php/catalogos/categorias.php');
        if (categoriasResponse.ok) {
            const categorias = await categoriasResponse.json();
            const selectCategoria = document.getElementById('filtroCategoria');
            if (selectCategoria && Array.isArray(categorias)) {
                selectCategoria.innerHTML = '<option value="">Todas las categorías</option>';
                categorias.forEach(categoria => {
                    if (categoria.estatus == 1) {
                        selectCategoria.innerHTML += `<option value="${categoria.id_categoria}">${categoria.nombre}</option>`;
                    }
                });
            }
        }
        
    } catch (error) {
        console.error('Error cargando catálogos para filtros:', error);
    }
}

async function cargarCatalogosFormulario() {
    try {
        // Cargar gerencias
        const gerenciasResponse = await fetch('php/catalogos/gerencias.php');
        if (gerenciasResponse.ok) {
            catalogosData.gerencias = await gerenciasResponse.json();
            const selectGerencia = document.getElementById('gerencia');
            if (selectGerencia && Array.isArray(catalogosData.gerencias)) {
                selectGerencia.innerHTML = '<option value="">Seleccionar...</option>';
                catalogosData.gerencias.forEach(gerencia => {
                    if (gerencia.estatus == 1) {
                        selectGerencia.innerHTML += `<option value="${gerencia.id_gerencia}">${gerencia.nombre}</option>`;
                    }
                });
            }
        }
        
        // Cargar departamentos
        const deptosResponse = await fetch('php/catalogos/departamentos.php');
        if (deptosResponse.ok) {
            catalogosData.departamentos = await deptosResponse.json();
            const selectDepto = document.getElementById('departamento');
            if (selectDepto && Array.isArray(catalogosData.departamentos)) {
                selectDepto.innerHTML = '<option value="">Seleccionar...</option>';
            }
        }
        
        // Cargar categorías
        const categoriasResponse = await fetch('php/catalogos/categorias.php');
        if (categoriasResponse.ok) {
            catalogosData.categorias = await categoriasResponse.json();
            const selectCategoria = document.getElementById('categoria');
            if (selectCategoria && Array.isArray(catalogosData.categorias)) {
                selectCategoria.innerHTML = '<option value="">Seleccionar...</option>';
                catalogosData.categorias.forEach(categoria => {
                    if (categoria.estatus == 1) {
                        selectCategoria.innerHTML += `<option value="${categoria.id_categoria}">${categoria.nombre}</option>`;
                    }
                });
            }
        }
        
        // Cargar conceptos
        const conceptosResponse = await fetch('php/catalogos/conceptos.php');
        if (conceptosResponse.ok) {
            catalogosData.conceptos = await conceptosResponse.json();
            const selectConcepto = document.getElementById('concepto');
            if (selectConcepto && Array.isArray(catalogosData.conceptos)) {
                selectConcepto.innerHTML = '<option value="">Seleccionar...</option>';
                catalogosData.conceptos.forEach(concepto => {
                    if (concepto.estatus == 1) {
                        selectConcepto.innerHTML += `<option value="${concepto.id_concepto}">${concepto.nombre}</option>`;
                    }
                });
            }
        }
        
        // Cargar unidades (si existe)
        try {
            const unidadesResponse = await fetch('php/catalogos/unidades.php');
            if (unidadesResponse.ok) {
                catalogosData.unidades = await unidadesResponse.json();
                const selectUnidad = document.getElementById('unidad');
                if (selectUnidad && Array.isArray(catalogosData.unidades)) {
                    selectUnidad.innerHTML = '<option value="">Seleccionar...</option>';
                    catalogosData.unidades.forEach(unidad => {
                        if (unidad.estatus == 1) {
                            selectUnidad.innerHTML += `<option value="${unidad.id_unidad}">${unidad.nombre}</option>`;
                        }
                    });
                }
            }
        } catch (error) {
            console.log('No se encontró el catálogo de unidades:', error);
        }
        
    } catch (error) {
        console.error('Error cargando catálogos para formulario:', error);
        showAlert('Error al cargar los catálogos: ' + error.message, 'warning');
    }
}

function cargarDepartamentos() {
    const gerenciaId = document.getElementById('gerencia').value;
    const selectDepto = document.getElementById('departamento');
    
    if (!selectDepto) return;
    
    selectDepto.innerHTML = '<option value="">Seleccionar...</option>';
    
    if (gerenciaId && Array.isArray(catalogosData.departamentos)) {
        // Filtrar departamentos (en un sistema real, esto dependería de la gerencia)
        // Por ahora mostramos todos
        catalogosData.departamentos.forEach(depto => {
            if (depto.estatus == 1) {
                selectDepto.innerHTML += `<option value="${depto.id_departamento}">${depto.nombre}</option>`;
            }
        });
    }
}

async function cargarResumen() {
    try {
        const response = await fetch('php/contratos/resumen.php');
        
        if (!response.ok) {
            throw new Error(`Error HTTP ${response.status}`);
        }
        
        const data = await response.json();
        
        if (data.success) {
            document.getElementById('totalContratos').textContent = data.totalContratos || 0;
            document.getElementById('totalActivos').textContent = data.totalActivos || 0;
            document.getElementById('montoTotal').textContent = formatCurrency(data.montoTotal || 0);
            document.getElementById('promedioContrato').textContent = formatCurrency(data.promedioContrato || 0);
        } else {
            console.error('Error en resumen:', data.error);
            // Establecer valores por defecto
            document.getElementById('totalContratos').textContent = '0';
            document.getElementById('totalActivos').textContent = '0';
            document.getElementById('montoTotal').textContent = formatCurrency(0);
            document.getElementById('promedioContrato').textContent = formatCurrency(0);
        }
        
    } catch (error) {
        console.error('Error cargando resumen:', error);
        // Establecer valores por defecto en caso de error
        document.getElementById('totalContratos').textContent = '0';
        document.getElementById('totalActivos').textContent = '0';
        document.getElementById('montoTotal').textContent = formatCurrency(0);
        document.getElementById('promedioContrato').textContent = formatCurrency(0);
    }
}

// ========== FUNCIONES DE FILTROS ==========

async function aplicarFiltros() {
    const filtroGerencia = document.getElementById('filtroGerencia').value;
    const filtroDepartamento = document.getElementById('filtroDepartamento').value;
    const filtroCategoria = document.getElementById('filtroCategoria').value;
    const filtroEstatus = document.getElementById('filtroEstatus').value;
    
    let url = 'php/contratos/contratos.php?';
    const params = [];
    
    if (filtroGerencia) params.push(`gerencia=${filtroGerencia}`);
    if (filtroDepartamento) params.push(`departamento=${filtroDepartamento}`);
    if (filtroCategoria) params.push(`categoria=${filtroCategoria}`);
    if (filtroEstatus !== '') params.push(`estatus=${filtroEstatus}`);
    
    if (params.length > 0) {
        url += params.join('&');
    }
    
    try {
        const response = await fetch(url);
        
        if (!response.ok) {
            throw new Error(`Error HTTP ${response.status}`);
        }
        
        const data = await response.json();
        
        // Verificar si es un objeto de error
        if (data && typeof data === 'object' && data.error) {
            throw new Error(data.error);
        }
        
        actualizarTablaContratos(data);
        
        if (data.length === 0) {
            showAlert('No se encontraron contratos con los filtros aplicados', 'info');
        } else {
            showAlert(`Se encontraron ${data.length} contratos`, 'info');
        }
        
    } catch (error) {
        console.error('Error aplicando filtros:', error);
        showAlert('Error al aplicar filtros: ' + error.message, 'danger');
    }
}

function limpiarFiltros() {
    document.getElementById('filtroGerencia').value = '';
    document.getElementById('filtroDepartamento').value = '';
    document.getElementById('filtroCategoria').value = '';
    document.getElementById('filtroEstatus').value = '';
    
    cargarContratos();
    showAlert('Filtros limpiados', 'info');
}

// ========== FUNCIONES CRUD ==========

function nuevoContrato() {
    limpiarFormularioContrato();
    document.getElementById('modalContratoLabel').textContent = 'Nuevo Contrato';
    showModal('modalContrato');
}

async function verificarContratoExistente() {
    const numeroContrato = document.getElementById('numeroContrato').value;
    const contratoOriginal = document.getElementById('contratoOriginal').value;
    
    if (!numeroContrato || numeroContrato === contratoOriginal) {
        return;
    }
    
    try {
        const response = await fetch(`php/contratos/contratos.php?contrato=${encodeURIComponent(numeroContrato)}`);
        
        if (response.ok) {
            const data = await response.json();
            if (data && Array.isArray(data) && data.length > 0) {
                showAlert('Ya existe un contrato con este número', 'warning');
                document.getElementById('numeroContrato').value = '';
                document.getElementById('numeroContrato').focus();
            }
        }
    } catch (error) {
        console.error('Error verificando contrato:', error);
    }
}

async function editarContrato(id) {
    try {
        const response = await fetch(`php/contratos/contratos.php?id=${id}`);
        
        if (!response.ok) {
            throw new Error(`Error HTTP ${response.status}`);
        }
        
        const data = await response.json();
        
        // Verificar si es un objeto de error
        if (data && typeof data === 'object' && data.error) {
            throw new Error(data.error);
        }
        
        const contrato = Array.isArray(data) ? data[0] : data;
        if (contrato) {
            // Llenar formulario
            document.getElementById('contratoId').value = contrato.id;
            document.getElementById('numeroContrato').value = contrato.contrato || '';
            document.getElementById('contratoOriginal').value = contrato.contrato || '';
            document.getElementById('gerencia').value = contrato.id_gerencia || '';
            document.getElementById('departamento').value = contrato.id_departamento || '';
            document.getElementById('categoria').value = contrato.id_categoria || '';
            document.getElementById('concepto').value = contrato.id_concepto || '';
            document.getElementById('precioUnitario').value = contrato.precio_unitario || '';
            document.getElementById('cantidadContratada').value = contrato.cantidad_contratada || '';
            document.getElementById('unidad').value = contrato.id_unidad || '';
            document.getElementById('fechaInicio').value = contrato.fecha_inicio || '';
            document.getElementById('fechaTermino').value = contrato.fecha_termino || '';
            document.getElementById('estatus').value = contrato.estatus || '1';
            
            // Cargar departamentos de la gerencia seleccionada
            if (contrato.id_gerencia) {
                cargarDepartamentos();
                // Establecer el departamento después de cargar
                setTimeout(() => {
                    document.getElementById('departamento').value = contrato.id_departamento || '';
                }, 100);
            }
            
            // Calcular total
            calcularTotalContrato();
            
            document.getElementById('modalContratoLabel').textContent = 'Editar Contrato';
            showModal('modalContrato');
        } else {
            showAlert('Contrato no encontrado', 'warning');
        }
        
    } catch (error) {
        console.error('Error cargando contrato para editar:', error);
        showAlert('Error al cargar el contrato: ' + error.message, 'danger');
    }
}

async function guardarContrato() {
    // Validaciones
    const numeroContrato = document.getElementById('numeroContrato').value.trim();
    const gerencia = document.getElementById('gerencia').value;
    const departamento = document.getElementById('departamento').value;
    const categoria = document.getElementById('categoria').value;
    const concepto = document.getElementById('concepto').value;
    const precioUnitario = document.getElementById('precioUnitario').value;
    const cantidadContratada = document.getElementById('cantidadContratada').value;
    
    if (!numeroContrato) {
        showAlert('El número de contrato es obligatorio', 'danger');
        document.getElementById('numeroContrato').focus();
        return;
    }
    
    if (!gerencia) {
        showAlert('Debe seleccionar una gerencia', 'danger');
        return;
    }
    
    if (!departamento) {
        showAlert('Debe seleccionar un departamento', 'danger');
        return;
    }
    
    if (!categoria) {
        showAlert('Debe seleccionar una categoría', 'danger');
        return;
    }
    
    if (!concepto) {
        showAlert('Debe seleccionar un concepto', 'danger');
        return;
    }
    
    if (!precioUnitario || parseFloat(precioUnitario) <= 0) {
        showAlert('El precio unitario debe ser mayor a 0', 'danger');
        document.getElementById('precioUnitario').focus();
        return;
    }
    
    if (!cantidadContratada || parseFloat(cantidadContratada) <= 0) {
        showAlert('La cantidad contratada debe ser mayor a 0', 'danger');
        document.getElementById('cantidadContratada').focus();
        return;
    }
    
    // Preparar datos
    const formData = new FormData();
    formData.append('id', document.getElementById('contratoId').value);
    formData.append('contrato', numeroContrato);
    formData.append('id_gerencia', gerencia);
    formData.append('id_departamento', departamento);
    formData.append('id_categoria', categoria);
    formData.append('id_concepto', concepto);
    formData.append('precio_unitario', precioUnitario);
    formData.append('cantidad_contratada', cantidadContratada);
    formData.append('id_unidad', document.getElementById('unidad').value || '');
    formData.append('fecha_inicio', document.getElementById('fechaInicio').value || '');
    formData.append('fecha_termino', document.getElementById('fechaTermino').value || '');
    formData.append('estatus', document.getElementById('estatus').value);
    
    // Si hay ID, es una actualización
    const contratoId = document.getElementById('contratoId').value;
    if (contratoId) {
        formData.append('contrato_original', document.getElementById('contratoOriginal').value);
    }
    
    console.log("Datos a enviar:");
    for (let pair of formData.entries()) {
        console.log(pair[0] + ': ' + pair[1]);
    }
    
    try {
        const response = await fetch('php/contratos/contratos.php', {
            method: 'POST',
            body: formData
        });
        
        console.log("Respuesta status:", response.status);
        
        // Intentar leer la respuesta como texto primero
        const responseText = await response.text();
        console.log("Respuesta texto:", responseText);
        
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            console.error("Error parseando JSON:", parseError);
            console.error("Respuesta cruda:", responseText);
            throw new Error("Respuesta no válida del servidor: " + responseText.substring(0, 200));
        }
        
        if (!response.ok) {
            throw new Error(data.error || `Error HTTP ${response.status}`);
        }
        
        if (data.success) {
            closeModal('modalContrato');
            showAlert(data.message || 'Contrato guardado exitosamente', 'success');
            cargarContratos();
            cargarResumen();
        } else {
            showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
        }
        
    } catch (error) {
        console.error('Error guardando contrato:', error);
        showAlert('Error: ' + error.message, 'danger');
    }
}

async function eliminarContrato(id, numeroContrato) {
    if (!confirm(`¿Está seguro de eliminar el contrato ${numeroContrato}?`)) {
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('_method', 'DELETE');
        formData.append('id', id);
        
        const response = await fetch('php/contratos/contratos.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showAlert(data.message || 'Contrato eliminado exitosamente', 'success');
            cargarContratos();
            cargarResumen();
        } else {
            showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
        }
        
    } catch (error) {
        console.error('Error eliminando contrato:', error);
        showAlert('Error de conexión: ' + error.message, 'danger');
    }
}

async function verDetalles(id) {
    try {
        const response = await fetch(`php/contratos/contratos.php?id=${id}`);
        
        if (!response.ok) {
            throw new Error(`Error HTTP ${response.status}`);
        }
        
        const data = await response.json();
        
        // Verificar si es un objeto de error
        if (data && typeof data === 'object' && data.error) {
            throw new Error(data.error);
        }
        
        const contrato = Array.isArray(data) ? data[0] : data;
        if (contrato) {
            // Llenar detalles
            document.getElementById('detalleId').textContent = contrato.id || 'N/A';
            document.getElementById('detalleContrato').textContent = contrato.contrato || 'N/A';
            document.getElementById('detalleGerencia').textContent = contrato.gerencia_nombre || 'N/A';
            document.getElementById('detalleDepartamento').textContent = contrato.departamento_nombre || 'N/A';
            document.getElementById('detalleCategoria').textContent = contrato.categoria_nombre || 'N/A';
            document.getElementById('detalleConcepto').textContent = contrato.concepto_nombre || 'N/A';
            document.getElementById('detalleUnidad').textContent = contrato.unidad_nombre || 'N/A';
            document.getElementById('detallePrecio').textContent = formatCurrency(contrato.precio_unitario);
            document.getElementById('detalleCantidad').textContent = contrato.cantidad_contratada || '0';
            
            const total = (parseFloat(contrato.precio_unitario) || 0) * (parseFloat(contrato.cantidad_contratada) || 0);
            document.getElementById('detalleTotal').textContent = formatCurrency(total);
            
            document.getElementById('detalleFechaInicio').textContent = formatDate(contrato.fecha_inicio);
            document.getElementById('detalleFechaTermino').textContent = formatDate(contrato.fecha_termino);
            
            const estatusText = contrato.estatus == 1 ? 'Activo' : 'Inactivo';
            const estatusClass = contrato.estatus == 1 ? 'badge bg-success' : 'badge bg-danger';
            document.getElementById('detalleEstatus').innerHTML = `<span class="${estatusClass}">${estatusText}</span>`;
            
            showModal('modalDetalles');
        } else {
            showAlert('Contrato no encontrado', 'warning');
        }
        
    } catch (error) {
        console.error('Error cargando detalles:', error);
        showAlert('Error al cargar los detalles: ' + error.message, 'danger');
    }
}

// ========== INICIALIZACIÓN ==========

document.addEventListener('DOMContentLoaded', function() {
    cargarContratos();
    cargarCatalogosFiltros();
    cargarResumen();
    cargarCatalogosFormulario();
    
    // Configurar eventos de la modal
    const modalContrato = document.getElementById('modalContrato');
    if (modalContrato) {
        modalContrato.addEventListener('hidden.bs.modal', function() {
            limpiarFormularioContrato();
        });
    }
});

// Exportar funciones globalmente
window.nuevoContrato = nuevoContrato;
window.editarContrato = editarContrato;
window.guardarContrato = guardarContrato;
window.eliminarContrato = eliminarContrato;
window.verDetalles = verDetalles;
window.verificarContratoExistente = verificarContratoExistente;
window.calcularTotalContrato = calcularTotalContrato;
window.cargarDepartamentos = cargarDepartamentos;
window.aplicarFiltros = aplicarFiltros;
window.limpiarFiltros = limpiarFiltros;