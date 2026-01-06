// Variables globales
let contratosData = [];
let ejercidoData = []; // Almacenar datos de ejercido para filtros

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

function limpiarFormularioEjercido() {
    const form = document.getElementById('formEjercido');
    if (form) {
        form.reset();
        document.getElementById('ejercidoRemisionOriginal').value = '';
        
        // Remover campo ID oculto si existe
        const idField = document.getElementById('ejercidoId');
        if (idField) {
            idField.remove();
        }
        
        // Limpiar campos de información
        const infoFields = ['infoGerencia', 'infoDepartamento', 'infoCategoria', 'infoConcepto',
                           'infoPrecioUnitario', 'infoCantidadContratada', 'infoTotal',
                           'infoTotalContratado', 'infoEjercidoAnterior', 'infoSaldoEjercer'];
        infoFields.forEach(field => {
            const element = document.getElementById(field);
            if (element) element.value = '';
        });
        
        // Limpiar campos ocultos
        document.getElementById('precioUnitario').value = '';
        document.getElementById('cantidadContratada').value = '';
        document.getElementById('ejercidoAnterior').value = '';
    }
}

// ========== FUNCIONES PRINCIPALES ==========

async function cargarEjercido() {
    try {
        const response = await fetch('php/ejercido/ejercido.php');
        
        if (!response.ok) {
            const errorText = await response.text();
            console.error('Error response:', errorText);
            throw new Error(`HTTP ${response.status}: ${errorText.substring(0, 100)}`);
        }
        
        const data = await response.json();
        
        // Verificar si es un objeto de error
        if (data && typeof data === 'object' && data.error) {
            throw new Error(data.error);
        }
        
        // Verificar que sea un array
        if (!Array.isArray(data)) {
            console.warn('La respuesta no es un array:', data);
            data = [];
        }
        
        ejercidoData = data; // Guardar datos para filtros
        actualizarTablaEjercido(data);
        
    } catch (error) {
        console.error('Error cargando ejercido:', error);
        showAlert('Error al cargar ejercido: ' + error.message, 'danger');
        
        const tbody = document.getElementById('ejercido-table-body');
        if (tbody) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="12" class="text-center text-danger">
                        Error: ${error.message}<br>
                        <small>Verifica la consola para más detalles</small>
                    </td>
                </tr>`;
        }
    }
}

function actualizarTablaEjercido(data) {
    const tbody = document.getElementById('ejercido-table-body');
    if (!tbody) return;
    
    if (!Array.isArray(data) || data.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="12" class="text-center text-muted">No hay registros de ejercido</td>
            </tr>`;
        return;
    }
    
    let html = '';
    data.forEach(ejercido => {
        const fecha = ejercido.fecha_remision || ejercido.fecha_factura;
        const total = parseFloat(ejercido.total) || 0;
        const remision = ejercido.remision || 'N/A';
        const factura = ejercido.factura || '-';
        
        html += `
            <tr>
                <td>${ejercido.id || ''}</td>
                <td><strong>${ejercido.contrato || 'N/A'}</strong></td>
                <td>${ejercido.gerencia_nombre || 'N/A'}</td>
                <td>${ejercido.departamento_nombre || 'N/A'}</td>
                <td>${ejercido.concepto_nombre || 'N/A'}</td>
                <td>${ejercido.cantidad_ejercida || 0}</td>
                <td class="total-cell">${formatCurrency(total)}</td>
                <td>${remision}</td>
                <td>${factura}</td>
                <td>${formatDate(fecha)}</td>
                <td>
                    <div class="btn-group" role="group">
                        <button class="btn btn-sm btn-warning me-1" 
                            onclick="editarEjercido(${ejercido.id})" 
                            title="Editar">
                            ✏️ Editar
                        </button>
                        <button class="btn btn-sm btn-danger" 
                            onclick="eliminarEjercidoConfirm(${ejercido.id}, '${ejercido.contrato || ''}', '${ejercido.remision || ''}', '${ejercido.concepto_nombre || ''}')" 
                            title="Eliminar">
                            🗑️ Eliminar
                        </button>
                    </div>
                </td>
            </tr>`;
    });
    
    tbody.innerHTML = html;
}

async function cargarFiltros() {
    try {
        // Cargar gerencias para filtro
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
        
        // Cargar departamentos para filtro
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
        
        // Cargar contratos para filtro
        await cargarContratosParaFiltro();
        
    } catch (error) {
        console.error('Error cargando filtros:', error);
    }
}

async function cargarContratosParaFiltro() {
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
            console.warn('La respuesta de contratos no es un array:', data);
            data = [];
        }
        
        const select = document.getElementById('filtroContrato');
        if (select) {
            select.innerHTML = '<option value="">Todos los contratos</option>';
            data.forEach(contrato => {
                if (contrato.estatus == 1 && contrato.contrato) {
                    select.innerHTML += `<option value="${contrato.contrato}">${contrato.contrato}</option>`;
                }
            });
        }
        
    } catch (error) {
        console.error('Error cargando contratos para filtro:', error);
    }
}

// ========== FUNCIONES PARA CARGAR CONTRATOS EN LA MODAL ==========

async function cargarContratosParaSelect() {
    try {
        console.log("Cargando contratos para select...");
        
        const response = await fetch('php/contratos/contratos.php');
        
        if (!response.ok) {
            const errorText = await response.text();
            console.error('Error response contratos:', errorText);
            throw new Error(`Error HTTP ${response.status}`);
        }
        
        const responseText = await response.text();
        
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            console.error("Error parseando JSON de contratos:", parseError);
            console.error("Respuesta completa:", responseText);
            throw new Error("Respuesta no válida del servidor");
        }
        
        // Verificar si es un objeto de error
        if (data && typeof data === 'object' && data.error) {
            throw new Error(data.error);
        }
        
        // Verificar que sea un array
        if (!Array.isArray(data)) {
            console.warn('La respuesta de contratos no es un array:', data);
            data = [];
        }
        
        console.log("Datos de contratos recibidos:", data);
        
        // Filtrar solo contratos activos
        const contratosActivos = data.filter(c => c.estatus == 1);
        contratosData = contratosActivos;
        
        console.log("Contratos activos encontrados:", contratosActivos.length);
        
        const select = document.getElementById('ejercidoContrato');
        if (select) {
            select.innerHTML = '<option value="">Seleccionar...</option>';
            
            if (contratosActivos.length === 0) {
                select.innerHTML += '<option value="" disabled>No hay contratos activos</option>';
                console.warn("No hay contratos activos para mostrar");
            } else {
                contratosActivos.forEach(contrato => {
                    // Mostrar el número de contrato y el concepto
                    const concepto = contrato.concepto_nombre || 'Sin concepto';
                    const displayText = `${contrato.contrato} - ${concepto}`;
                    
                    select.innerHTML += `<option value="${contrato.contrato}">${displayText}</option>`;
                });
                
                console.log("Contratos cargados en select:", contratosActivos.length);
            }
        } else {
            console.error("No se encontró el elemento select con id 'ejercidoContrato'");
        }
        
    } catch (error) {
        console.error('Error cargando contratos para select:', error);
        showAlert('Error al cargar los contratos: ' + error.message, 'danger');
        
        const select = document.getElementById('ejercidoContrato');
        if (select) {
            select.innerHTML = '<option value="">Error cargando contratos</option>';
        }
    }
}

// ========== FUNCIÓN PARA CARGAR INFORMACIÓN DEL CONTRATO ==========

async function cargarInfoContrato() {
    const contratoNumero = document.getElementById('ejercidoContrato').value;
    if (!contratoNumero) {
        limpiarInfoContrato();
        return;
    }
    
    console.log("Cargando información para contrato:", contratoNumero);
    
    // Buscar en los datos ya cargados
    const contrato = contratosData.find(c => c.contrato == contratoNumero);
    if (!contrato) {
        console.log("Contrato no encontrado en cache, buscando individualmente...");
        
        // Intentar cargarlo directamente
        try {
            const response = await fetch(`php/contratos/contratos.php?contrato=${encodeURIComponent(contratoNumero)}`);
            if (response.ok) {
                const data = await response.json();
                if (data && data.contrato) {
                    actualizarInfoContrato(data);
                    return;
                } else if (Array.isArray(data) && data.length > 0) {
                    actualizarInfoContrato(data[0]);
                    return;
                }
            }
        } catch (error) {
            console.error("Error cargando contrato individual:", error);
        }
        
        showAlert('Contrato no encontrado', 'warning');
        limpiarInfoContrato();
        return;
    }
    
    actualizarInfoContrato(contrato);
}

function actualizarInfoContrato(contrato) {
    console.log("Actualizando información del contrato:", contrato);
    
    // Llenar campos de información
    document.getElementById('infoGerencia').value = contrato.gerencia_nombre || 'N/A';
    document.getElementById('infoDepartamento').value = contrato.departamento_nombre || 'N/A';
    document.getElementById('infoCategoria').value = contrato.categoria_nombre || 'N/A';
    document.getElementById('infoConcepto').value = contrato.concepto_nombre || 'N/A';
    document.getElementById('infoPrecioUnitario').value = formatCurrency(contrato.precio_unitario || 0);
    document.getElementById('infoCantidadContratada').value = contrato.cantidad_contratada || 0;
    
    // Calcular total contratado
    const totalContratado = (parseFloat(contrato.precio_unitario) || 0) * (parseFloat(contrato.cantidad_contratada) || 0);
    document.getElementById('infoTotalContratado').value = formatCurrency(totalContratado);
    
    // Guardar valores en campos ocultos para cálculos
    document.getElementById('precioUnitario').value = contrato.precio_unitario || 0;
    document.getElementById('cantidadContratada').value = contrato.cantidad_contratada || 0;
    
    // Calcular ejercido anterior
    calcularEjercidoAnterior(contrato.contrato);
    
    // Calcular total inicial basado en la cantidad ejercida actual
    calcularTotal();
}

function limpiarInfoContrato() {
    const infoFields = ['infoGerencia', 'infoDepartamento', 'infoCategoria', 'infoConcepto',
                       'infoPrecioUnitario', 'infoCantidadContratada', 'infoTotal',
                       'infoTotalContratado', 'infoEjercidoAnterior', 'infoSaldoEjercer'];
    infoFields.forEach(field => {
        const element = document.getElementById(field);
        if (element) element.value = '';
    });
    
    document.getElementById('precioUnitario').value = '';
    document.getElementById('cantidadContratada').value = '';
    document.getElementById('ejercidoAnterior').value = '';
}

async function calcularEjercidoAnterior(contratoNumero) {
    try {
        const response = await fetch(`php/ejercido/ejercido.php?contrato=${encodeURIComponent(contratoNumero)}`);
        
        if (!response.ok) {
            throw new Error(`Error HTTP ${response.status}`);
        }
        
        const data = await response.json();
        
        let totalEjercido = 0;
        let ejercicios = [];
        
        if (Array.isArray(data)) {
            ejercicios = data;
            data.forEach(ejercido => {
                // Si ya viene calculado el total
                if (ejercido.total) {
                    totalEjercido += parseFloat(ejercido.total) || 0;
                } else {
                    // Calcular manualmente
                    const precio = parseFloat(ejercido.precio_unitario) || 0;
                    const cantidad = parseFloat(ejercido.cantidad_ejercida) || 0;
                    totalEjercido += precio * cantidad;
                }
            });
        }
        
        console.log("Ejercido anterior para contrato", contratoNumero, ":", totalEjercido);
        
        document.getElementById('infoEjercidoAnterior').value = formatCurrency(totalEjercido);
        document.getElementById('ejercidoAnterior').value = totalEjercido;
        
        // Calcular saldo por ejercer
        const precioUnitario = parseFloat(document.getElementById('precioUnitario').value) || 0;
        const cantidadContratada = parseFloat(document.getElementById('cantidadContratada').value) || 0;
        const totalContratado = precioUnitario * cantidadContratada;
        const saldoEjercer = totalContratado - totalEjercido;
        
        document.getElementById('infoSaldoEjercer').value = formatCurrency(saldoEjercer);
        
        return ejercicios;
        
    } catch (error) {
        console.error('Error calculando ejercido anterior:', error);
        document.getElementById('infoEjercidoAnterior').value = formatCurrency(0);
        document.getElementById('ejercidoAnterior').value = 0;
        
        const precioUnitario = parseFloat(document.getElementById('precioUnitario').value) || 0;
        const cantidadContratada = parseFloat(document.getElementById('cantidadContratada').value) || 0;
        const totalContratado = precioUnitario * cantidadContratada;
        document.getElementById('infoSaldoEjercer').value = formatCurrency(totalContratado);
        
        return [];
    }
}

// ========== FUNCIÓN PARA CALCULAR TOTAL ==========

function calcularTotal() {
    const precioUnitario = parseFloat(document.getElementById('precioUnitario').value) || 0;
    const cantidadEjercida = parseFloat(document.getElementById('ejercidoCantidad').value) || 0;
    const total = precioUnitario * cantidadEjercida;
    
    document.getElementById('infoTotal').value = formatCurrency(total);
    
    // Validar que no exceda el saldo por ejercer
    const ejercidoAnterior = parseFloat(document.getElementById('ejercidoAnterior').value) || 0;
    const precioUnitarioVal = parseFloat(document.getElementById('precioUnitario').value) || 0;
    const cantidadContratada = parseFloat(document.getElementById('cantidadContratada').value) || 0;
    const totalContratado = precioUnitarioVal * cantidadContratada;
    const saldoEjercer = totalContratado - ejercidoAnterior;
    
    if (total > saldoEjercer) {
        showAlert('La cantidad ejercida excede el saldo disponible por ejercer', 'warning');
        return false;
    }
    
    return true;
}

// ========== FUNCIÓN PARA NUEVO EJERCIDO ==========

function nuevoEjercido() {
    limpiarFormularioEjercido();
    document.getElementById('modalEjercidoTitle').textContent = 'Nuevo Ejercicio';
    
    // Remover campo ID oculto si existe (para nuevo registro)
    const idField = document.getElementById('ejercidoId');
    if (idField) {
        idField.remove();
    }
    
    cargarContratosParaSelect().then(() => {
        showModal('modalEjercido');
    }).catch(error => {
        console.error("Error cargando contratos:", error);
        showAlert('Error al cargar los contratos', 'danger');
    });
}

// ========== FUNCIONES DE FILTROS MEJORADAS ==========

async function aplicarFiltros() {
    const filtroGerencia = document.getElementById('filtroGerencia').value;
    const filtroDepartamento = document.getElementById('filtroDepartamento').value;
    const filtroContrato = document.getElementById('filtroContrato').value;
    const filtroRemision = document.getElementById('filtroRemision').value.trim();
    const filtroFactura = document.getElementById('filtroFactura').value.trim();
    const filtroFecha = document.getElementById('filtroFecha').value;
    
    // Si no hay filtros específicos, usar filtrado en cliente para mejor rendimiento
    if (!filtroGerencia && !filtroDepartamento && !filtroContrato && !filtroFecha) {
        aplicarFiltrosEnCliente(filtroRemision, filtroFactura);
        return;
    }
    
    // Si hay filtros complejos, hacer request al servidor
    let url = 'php/ejercido/ejercido.php?';
    const params = [];
    
    if (filtroGerencia) params.push(`gerencia=${filtroGerencia}`);
    if (filtroDepartamento) params.push(`departamento=${filtroDepartamento}`);
    if (filtroContrato) params.push(`contrato=${filtroContrato}`);
    if (filtroFecha) params.push(`fecha=${filtroFecha}`);
    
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
        
        // Aplicar filtros de remisión y factura en cliente
        let datosFiltrados = data;
        if (filtroRemision) {
            datosFiltrados = datosFiltrados.filter(e => 
                e.remision && e.remision.toLowerCase().includes(filtroRemision.toLowerCase())
            );
        }
        
        if (filtroFactura) {
            datosFiltrados = datosFiltrados.filter(e => 
                e.factura && e.factura.toLowerCase().includes(filtroFactura.toLowerCase())
            );
        }
        
        actualizarTablaEjercido(datosFiltrados);
        
        if (datosFiltrados.length === 0) {
            showAlert('No se encontraron registros con los filtros aplicados', 'info');
        } else {
            showAlert(`Se encontraron ${datosFiltrados.length} registros`, 'info');
        }
        
    } catch (error) {
        console.error('Error aplicando filtros:', error);
        showAlert('Error al aplicar filtros: ' + error.message, 'danger');
    }
}

function aplicarFiltrosEnCliente(filtroRemision, filtroFactura) {
    if (!ejercidoData || ejercidoData.length === 0) {
        showAlert('No hay datos para filtrar', 'info');
        return;
    }
    
    let datosFiltrados = ejercidoData;
    
    // Aplicar filtro de remisión
    if (filtroRemision) {
        datosFiltrados = datosFiltrados.filter(e => 
            e.remision && e.remision.toLowerCase().includes(filtroRemision.toLowerCase())
        );
    }
    
    // Aplicar filtro de factura
    if (filtroFactura) {
        datosFiltrados = datosFiltrados.filter(e => 
            e.factura && e.factura.toLowerCase().includes(filtroFactura.toLowerCase())
        );
    }
    
    actualizarTablaEjercido(datosFiltrados);
    
    if (datosFiltrados.length === 0) {
        showAlert('No se encontraron registros con los filtros aplicados', 'info');
    } else {
        showAlert(`Se encontraron ${datosFiltrados.length} registros (filtrado local)`, 'info');
    }
}

function limpiarFiltros() {
    document.getElementById('filtroGerencia').value = '';
    document.getElementById('filtroDepartamento').value = '';
    document.getElementById('filtroContrato').value = '';
    document.getElementById('filtroRemision').value = '';
    document.getElementById('filtroFactura').value = '';
    document.getElementById('filtroFecha').value = '';
    
    cargarEjercido();
    showAlert('Filtros limpiados', 'info');
}

async function cargarResumen() {
    try {
        const response = await fetch('php/ejercido/resumen.php');
        
        // Leer la respuesta como texto primero
        const responseText = await response.text();
        
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            console.error("Error parseando JSON del resumen:", parseError);
            throw new Error("Respuesta no válida del servidor");
        }
        
        if (!response.ok) {
            throw new Error(data.error || `Error HTTP ${response.status}`);
        }
        
        if (data.success) {
            document.getElementById('totalContratado').textContent = formatCurrency(data.totalContratado);
            document.getElementById('totalEjercido').textContent = formatCurrency(data.totalEjercido);
            document.getElementById('porEjercer').textContent = formatCurrency(data.porEjercer);
            document.getElementById('porcentajeEjercido').textContent = `${data.porcentajeEjercido}%`;
        } else {
            console.error('Error en resumen:', data.error);
            // Establecer valores por defecto
            document.getElementById('totalContratado').textContent = formatCurrency(0);
            document.getElementById('totalEjercido').textContent = formatCurrency(0);
            document.getElementById('porEjercer').textContent = formatCurrency(0);
            document.getElementById('porcentajeEjercido').textContent = '0%';
        }
        
    } catch (error) {
        console.error('Error cargando resumen:', error);
        // Establecer valores por defecto en caso de error
        document.getElementById('totalContratado').textContent = formatCurrency(0);
        document.getElementById('totalEjercido').textContent = formatCurrency(0);
        document.getElementById('porEjercer').textContent = formatCurrency(0);
        document.getElementById('porcentajeEjercido').textContent = '0%';
    }
}

// ========== CRUD EJERCIDO - FUNCIONES MEJORADAS ==========

function editarEjercido(id) {
    console.log(`Editando ejercicio con ID: ${id}`);
    
    if (!id) {
        showAlert('ID inválido para editar', 'danger');
        return;
    }
    
    document.getElementById('modalEjercidoTitle').textContent = 'Editar Ejercicio';
    showModal('modalEjercido');
    
    // Cargar los datos del ejercido usando el ID
    fetch(`php/ejercido/ejercido.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            // Si es un array, tomar el primer elemento
            const ejercicio = Array.isArray(data) ? data[0] : data;
            
            if (ejercicio && ejercicio.id) {
                console.log("Datos del ejercicio encontrados:", ejercicio);
                
                // Primero cargar los contratos en el select
                cargarContratosParaSelect().then(() => {
                    // Establecer el valor del contrato en el select
                    const selectContrato = document.getElementById('ejercidoContrato');
                    if (selectContrato) {
                        selectContrato.value = ejercicio.contrato;
                        
                        // Agregar campo oculto para el ID
                        let idField = document.getElementById('ejercidoId');
                        if (!idField) {
                            idField = document.createElement('input');
                            idField.type = 'hidden';
                            idField.id = 'ejercidoId';
                            idField.name = 'id';
                            document.getElementById('formEjercido').appendChild(idField);
                        }
                        idField.value = ejercicio.id;
                        
                        // Llenar los demás campos
                        document.getElementById('ejercidoRemision').value = ejercicio.remision || '';
                        document.getElementById('ejercidoRemisionOriginal').value = ejercicio.remision || '';
                        document.getElementById('ejercidoFechaRemision').value = ejercicio.fecha_remision || '';
                        document.getElementById('ejercidoCantidad').value = ejercicio.cantidad_ejercida || '';
                        document.getElementById('ejercidoFactura').value = ejercicio.factura || '';
                        document.getElementById('ejercidoFechaFactura').value = ejercicio.fecha_factura || '';
                        
                        // Esperar un momento para asegurar que el select se haya actualizado
                        setTimeout(() => {
                            cargarInfoContrato().then(() => {
                                calcularTotal();
                            });
                        }, 300);
                    }
                });
            } else {
                console.error("Ejercicio no encontrado");
                showAlert('Error al cargar el ejercicio para editar', 'danger');
                closeModal('modalEjercido');
            }
        })
        .catch(error => {
            console.error('Error cargando ejercicio para editar:', error);
            showAlert('Error de conexión al cargar datos', 'danger');
            closeModal('modalEjercido');
        });
}

function eliminarEjercidoConfirm(id, contrato, remision, concepto) {
    const mensaje = `¿Está seguro de eliminar este registro?\n\n` +
                   `ID: ${id}\n` +
                   `Contrato: ${contrato}\n` +
                   `Remisión: ${remision}\n` +
                   `Concepto: ${concepto}`;
    
    if (confirm(mensaje)) {
        eliminarEjercido(id);
    }
}

function eliminarEjercido(id) {
    const formData = new FormData();
    formData.append('_method', 'DELETE');
    formData.append('id', id);
    
    fetch('php/ejercido/ejercido.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert(data.message || 'Registro eliminado exitosamente', 'success');
            cargarEjercido();
            cargarResumen();
        } else {
            showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
        }
    })
    .catch(error => {
        console.error('Error eliminando ejercicio:', error);
        showAlert('Error de conexión', 'danger');
    });
}

async function guardarEjercido() {
    const id = document.getElementById('ejercidoId')?.value || '';
    const contrato = document.getElementById('ejercidoContrato').value;
    const remision = document.getElementById('ejercidoRemision').value.trim();
    const remisionOriginal = document.getElementById('ejercidoRemisionOriginal').value;
    const fechaRemision = document.getElementById('ejercidoFechaRemision').value;
    const cantidadEjercida = document.getElementById('ejercidoCantidad').value;
    const factura = document.getElementById('ejercidoFactura').value.trim();
    const fechaFactura = document.getElementById('ejercidoFechaFactura').value;
    
    console.log("Guardando ejercicio - ID:", id, "Contrato:", contrato);
    
    // Validaciones
    if (!contrato) {
        showAlert('Debe seleccionar un contrato', 'danger');
        return;
    }
    
    if (!remision) {
        showAlert('La remisión es obligatoria', 'danger');
        return;
    }
    
    if (!cantidadEjercida || parseFloat(cantidadEjercida) <= 0) {
        showAlert('La cantidad ejercida debe ser mayor a 0', 'danger');
        return;
    }
    
    // Validar saldo disponible
    if (!calcularTotal()) {
        return;
    }
    
    // Preparar datos - permitir campos vacíos
    const formData = new FormData();
    formData.append('contrato', contrato);
    formData.append('remision', remision);
    
    // Si hay un ID, es una edición
    if (id) {
        formData.append('id', id);
        formData.append('remision_original', remisionOriginal);
    }
    
    formData.append('fecha_remision', fechaRemision || '');
    formData.append('cantidad_ejercida', cantidadEjercida);
    formData.append('factura', factura || '');
    formData.append('fecha_factura', fechaFactura || '');
    
    try {
        const response = await fetch('php/ejercido/ejercido.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        console.log("Respuesta del servidor:", data);
        
        if (data.success) {
            closeModal('modalEjercido');
            showAlert(data.message || 'Registro guardado exitosamente', 'success');
            cargarEjercido();
            cargarResumen();
        } else {
            showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
        }
        
    } catch (error) {
        console.error('Error guardando ejercicio:', error);
        showAlert('Error de conexión: ' + error.message, 'danger');
    }
}

// ========== INICIALIZACIÓN MEJORADA ==========

document.addEventListener('DOMContentLoaded', function() {
    cargarEjercido();
    cargarFiltros();
    cargarResumen();
    
    // Configurar evento para cargar contratos cuando se abra la modal
    const modalEjercido = document.getElementById('modalEjercido');
    if (modalEjercido) {
        modalEjercido.addEventListener('show.bs.modal', function() {
            console.log("Modal de ejercido abierta");
            // Solo cargar contratos si es para nuevo registro
            if (document.getElementById('modalEjercidoTitle').textContent === 'Nuevo Ejercicio') {
                cargarContratosParaSelect();
            }
        });
    }
    
    // Limpiar formulario cuando se cierra la modal
    if (modalEjercido) {
        modalEjercido.addEventListener('hidden.bs.modal', function() {
            limpiarFormularioEjercido();
        });
    }
    
    // Agregar funcionalidad de búsqueda rápida con Enter en los filtros de texto
    const filtroRemision = document.getElementById('filtroRemision');
    const filtroFactura = document.getElementById('filtroFactura');
    
    if (filtroRemision) {
        filtroRemision.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                aplicarFiltros();
            }
        });
    }
    
    if (filtroFactura) {
        filtroFactura.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                aplicarFiltros();
            }
        });
    }
});

// Exportar funciones globalmente
window.nuevoEjercido = nuevoEjercido;
window.editarEjercido = editarEjercido;
window.guardarEjercido = guardarEjercido;
window.cargarInfoContrato = cargarInfoContrato;
window.calcularTotal = calcularTotal;
window.aplicarFiltros = aplicarFiltros;
window.limpiarFiltros = limpiarFiltros;