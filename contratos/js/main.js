// Variables globales
let editMode = false;
let currentId = 0;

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

function limpiarFormulario(modalId) {
    const modal = document.getElementById(modalId);
    if (!modal) return;
    
    const form = modal.querySelector('form');
    if (form) {
        form.reset();
        const hiddenInputs = form.querySelectorAll('input[type="hidden"]');
        hiddenInputs.forEach(input => {
            input.value = '';
        });
    }
    editMode = false;
    currentId = 0;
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

// ========== GERENCIAS ==========

function cargarGerencias() {
    fetch('php/catalogos/gerencias.php')
        .then(response => {
            if (!response.ok) {
                throw new Error('Error en la respuesta del servidor');
            }
            return response.json();
        })
        .then(data => {
            const container = document.getElementById('gerencias-table-container');
            if (!container) return;
            
            let html = `
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Estatus</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>`;
            
            if (data.length === 0) {
                html += `
                    <tr>
                        <td colspan="4" class="text-center text-muted">No hay gerencias registradas</td>
                    </tr>`;
            } else {
                data.forEach(gerencia => {
                    const estatusText = gerencia.estatus == 1 ? 'Activo' : 'Inactivo';
                    const estatusClass = gerencia.estatus == 1 ? 'badge bg-success' : 'badge bg-danger';
                    const btnAccionClass = gerencia.estatus == 1 ? 'btn-danger' : 'btn-success';
                    const btnAccionText = gerencia.estatus == 1 ? '❌' : '✅';
                    const btnAccionFunc = gerencia.estatus == 1 ? 'desactivarGerencia' : 'activarGerencia';
                    const accionText = gerencia.estatus == 1 ? 'Desactivar' : 'Activar';
                    
                    html += `
                        <tr>
                            <td>${gerencia.id_gerencia}</td>
                            <td>${gerencia.nombre}</td>
                            <td><span class="badge ${estatusClass}">${estatusText}</span></td>
                            <td>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-warning me-1" onclick="editarGerencia(${gerencia.id_gerencia})">
                                        ✏️ Editar
                                    </button>
                                    <button class="btn btn-sm ${btnAccionClass}" onclick="${btnAccionFunc}(${gerencia.id_gerencia})">
                                        ${btnAccionText} ${accionText}
                                    </button>
                                </div>
                            </td>
                        </tr>`;
                });
            }
            
            html += `</tbody></table>`;
            container.innerHTML = html;
        })
        .catch(error => {
            console.error('Error:', error);
            const container = document.getElementById('gerencias-table-container');
            if (container) {
                container.innerHTML = '<div class="alert alert-danger">Error al cargar las gerencias. Verifique la conexión.</div>';
            }
        });
}

function editarGerencia(id) {
    fetch(`php/catalogos/gerencias.php?id=${id}`)
        .then(response => {
            if (!response.ok) throw new Error('Error en la respuesta del servidor');
            return response.json();
        })
        .then(data => {
            if (data.success && data.gerencia) {
                // Llenar la modal de edición
                document.getElementById('editarGerenciaId').value = data.gerencia.id_gerencia;
                document.getElementById('editarGerenciaNombre').value = data.gerencia.nombre;
                document.getElementById('editarGerenciaEstatus').checked = data.gerencia.estatus == 1;
                
                // Mostrar la modal de edición
                showModal('modalEditarGerencia');
            } else {
                showAlert(data.error || 'Error al cargar la gerencia', 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Error de conexión al cargar la gerencia', 'danger');
        });
}

function guardarGerencia() {
    const id = document.getElementById('gerenciaId').value;
    const nombre = document.getElementById('gerenciaNombre').value.trim();
    const estatus = document.getElementById('gerenciaEstatus').checked ? 1 : 0;
    
    if (!nombre) {
        showAlert('El nombre de la gerencia es requerido', 'danger');
        return;
    }
    
    const formData = new FormData();
    formData.append('id', id);
    formData.append('nombre', nombre);
    formData.append('estatus', estatus);
    
    fetch('php/catalogos/gerencias.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeModal('modalGerencia');
            showAlert(id ? 'Gerencia actualizada exitosamente' : 'Gerencia creada exitosamente', 'success');
            cargarGerencias();
        } else {
            showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
        }
    })
    .catch(error => {
        showAlert('Error de conexión: ' + error.message, 'danger');
    });
}

function actualizarGerencia() {
    const id = document.getElementById('editarGerenciaId').value;
    const nombre = document.getElementById('editarGerenciaNombre').value.trim();
    const estatus = document.getElementById('editarGerenciaEstatus').checked ? 1 : 0;
    
    if (!nombre) {
        showAlert('El nombre de la gerencia es requerido', 'danger');
        return;
    }
    
    const formData = new FormData();
    formData.append('id', id);
    formData.append('nombre', nombre);
    formData.append('estatus', estatus);
    
    fetch('php/catalogos/gerencias.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeModal('modalEditarGerencia');
            showAlert('Gerencia actualizada exitosamente', 'success');
            cargarGerencias();
        } else {
            showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
        }
    })
    .catch(error => {
        showAlert('Error de conexión: ' + error.message, 'danger');
    });
}

function desactivarGerencia(id) {
    if (confirm('¿Está seguro de desactivar esta gerencia?')) {
        const data = {
            id: id,
            estatus: 0
        };
        
        fetch('php/catalogos/gerencias.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Gerencia desactivada exitosamente', 'success');
                cargarGerencias();
            } else {
                showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
            }
        })
        .catch(error => {
            showAlert('Error de conexión: ' + error.message, 'danger');
        });
    }
}

function activarGerencia(id) {
    if (confirm('¿Está seguro de activar esta gerencia?')) {
        const data = {
            id: id,
            estatus: 1
        };
        
        fetch('php/catalogos/gerencias.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Gerencia activada exitosamente', 'success');
                cargarGerencias();
            } else {
                showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
            }
        })
        .catch(error => {
            showAlert('Error de conexión: ' + error.message, 'danger');
        });
    }
}

// ========== DEPARTAMENTOS ==========

function cargarDepartamentos() {
    fetch('php/catalogos/departamentos.php')
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('departamentos-table-container');
            if (!container) return;
            
            let html = `
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Gerencia</th>
                            <th>Estatus</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>`;
            
            if (data.length === 0) {
                html += `
                    <tr>
                        <td colspan="5" class="text-center text-muted">No hay departamentos registrados</td>
                    </tr>`;
            } else {
                data.forEach(departamento => {
                    const estatusText = departamento.estatus == 1 ? 'Activo' : 'Inactivo';
                    const estatusClass = departamento.estatus == 1 ? 'badge bg-success' : 'badge bg-danger';
                    const btnAccionClass = departamento.estatus == 1 ? 'btn-danger' : 'btn-success';
                    const btnAccionText = departamento.estatus == 1 ? '❌' : '✅';
                    const btnAccionFunc = departamento.estatus == 1 ? 'desactivarDepartamento' : 'activarDepartamento';
                    const accionText = departamento.estatus == 1 ? 'Desactivar' : 'Activar';
                    
                    html += `
                        <tr>
                            <td>${departamento.id_departamento}</td>
                            <td>${departamento.nombre}</td>
                            <td>${departamento.gerencia_nombre || 'No asignada'}</td>
                            <td><span class="badge ${estatusClass}">${estatusText}</span></td>
                            <td>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-warning me-1" onclick="editarDepartamento(${departamento.id_departamento})">
                                        ✏️ Editar
                                    </button>
                                    <button class="btn btn-sm ${btnAccionClass}" onclick="${btnAccionFunc}(${departamento.id_departamento})">
                                        ${btnAccionText} ${accionText}
                                    </button>
                                </div>
                            </td>
                        </tr>`;
                });
            }
            
            html += `</tbody></table>`;
            container.innerHTML = html;
        })
        .catch(error => {
            console.error('Error:', error);
            const container = document.getElementById('departamentos-table-container');
            if (container) {
                container.innerHTML = '<div class="alert alert-danger">Error al cargar los departamentos</div>';
            }
        });
}

function editarDepartamento(id) {
    // Primero cargar gerencias activas
    fetch('php/catalogos/gerencias.php')
        .then(response => response.json())
        .then(gerencias => {
            const select = document.getElementById('editarDepartamentoGerencia');
            if (select) {
                select.innerHTML = '<option value="">Seleccionar...</option>';
                gerencias.forEach(gerencia => {
                    if (gerencia.estatus == 1) {
                        select.innerHTML += `<option value="${gerencia.id_gerencia}">${gerencia.nombre}</option>`;
                    }
                });
            }
            
            // Buscar el departamento específico
            return fetch(`php/catalogos/departamentos.php?id=${id}`)
                .then(response => response.json());
        })
        .then(data => {
            if (data.success && data.departamento) {
                // Llenar la modal de edición
                document.getElementById('editarDepartamentoId').value = data.departamento.id_departamento;
                document.getElementById('editarDepartamentoNombre').value = data.departamento.nombre;
                document.getElementById('editarDepartamentoGerencia').value = data.departamento.id_gerencia;
                document.getElementById('editarDepartamentoEstatus').checked = data.departamento.estatus == 1;
                
                // Mostrar la modal de edición
                showModal('modalEditarDepartamento');
            } else {
                showAlert('Departamento no encontrado', 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Error de conexión', 'danger');
        });
}

function guardarDepartamento() {
    const id = document.getElementById('departamentoId').value;
    const nombre = document.getElementById('departamentoNombre').value.trim();
    const id_gerencia = document.getElementById('departamentoGerencia').value;
    const estatus = document.getElementById('departamentoEstatus').checked ? 1 : 0;
    
    if (!nombre) {
        showAlert('El nombre del departamento es requerido', 'danger');
        return;
    }
    
    if (!id_gerencia) {
        showAlert('Debe seleccionar una gerencia', 'danger');
        return;
    }
    
    const formData = new FormData();
    formData.append('id', id);
    formData.append('nombre', nombre);
    formData.append('id_gerencia', id_gerencia);
    formData.append('estatus', estatus);
    
    fetch('php/catalogos/departamentos.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeModal('modalDepartamento');
            showAlert(id ? 'Departamento actualizado exitosamente' : 'Departamento creado exitosamente', 'success');
            cargarDepartamentos();
        } else {
            showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
        }
    })
    .catch(error => {
        showAlert('Error de conexión: ' + error.message, 'danger');
    });
}

function actualizarDepartamento() {
    const id = document.getElementById('editarDepartamentoId').value;
    const nombre = document.getElementById('editarDepartamentoNombre').value.trim();
    const id_gerencia = document.getElementById('editarDepartamentoGerencia').value;
    const estatus = document.getElementById('editarDepartamentoEstatus').checked ? 1 : 0;
    
    if (!nombre) {
        showAlert('El nombre del departamento es requerido', 'danger');
        return;
    }
    
    if (!id_gerencia) {
        showAlert('Debe seleccionar una gerencia', 'danger');
        return;
    }
    
    const formData = new FormData();
    formData.append('id', id);
    formData.append('nombre', nombre);
    formData.append('id_gerencia', id_gerencia);
    formData.append('estatus', estatus);
    
    fetch('php/catalogos/departamentos.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeModal('modalEditarDepartamento');
            showAlert('Departamento actualizado exitosamente', 'success');
            cargarDepartamentos();
        } else {
            showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
        }
    })
    .catch(error => {
        showAlert('Error de conexión: ' + error.message, 'danger');
    });
}

function desactivarDepartamento(id) {
    if (confirm('¿Está seguro de desactivar este departamento?')) {
        const data = {
            id: id,
            estatus: 0
        };
        
        fetch('php/catalogos/departamentos.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Departamento desactivado exitosamente', 'success');
                cargarDepartamentos();
            } else {
                showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
            }
        })
        .catch(error => {
            showAlert('Error de conexión: ' + error.message, 'danger');
        });
    }
}

function activarDepartamento(id) {
    if (confirm('¿Está seguro de activar este departamento?')) {
        const data = {
            id: id,
            estatus: 1
        };
        
        fetch('php/catalogos/departamentos.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Departamento activado exitosamente', 'success');
                cargarDepartamentos();
            } else {
                showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
            }
        })
        .catch(error => {
            showAlert('Error de conexión: ' + error.message, 'danger');
        });
    }
}

// ========== CATEGORÍAS ==========

function cargarCategorias() {
    fetch('php/catalogos/categorias.php')
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('categorias-table-container');
            if (!container) return;
            
            let html = `
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Estatus</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>`;
            
            if (data.length === 0) {
                html += `
                    <tr>
                        <td colspan="4" class="text-center text-muted">No hay categorías registradas</td>
                    </tr>`;
            } else {
                data.forEach(categoria => {
                    const estatusText = categoria.estatus == 1 ? 'Activo' : 'Inactivo';
                    const estatusClass = categoria.estatus == 1 ? 'badge bg-success' : 'badge bg-danger';
                    const btnAccionClass = categoria.estatus == 1 ? 'btn-danger' : 'btn-success';
                    const btnAccionText = categoria.estatus == 1 ? '❌' : '✅';
                    const btnAccionFunc = categoria.estatus == 1 ? 'desactivarCategoria' : 'activarCategoria';
                    const accionText = categoria.estatus == 1 ? 'Desactivar' : 'Activar';
                    
                    html += `
                        <tr>
                            <td>${categoria.id_categoria}</td>
                            <td>${categoria.nombre}</td>
                            <td><span class="badge ${estatusClass}">${estatusText}</span></td>
                            <td>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-warning me-1" onclick="editarCategoria(${categoria.id_categoria})">
                                        ✏️ Editar
                                    </button>
                                    <button class="btn btn-sm ${btnAccionClass}" onclick="${btnAccionFunc}(${categoria.id_categoria})">
                                        ${btnAccionText} ${accionText}
                                    </button>
                                </div>
                            </td>
                        </tr>`;
                });
            }
            
            html += `</tbody></table>`;
            container.innerHTML = html;
        })
        .catch(error => {
            console.error('Error:', error);
            const container = document.getElementById('categorias-table-container');
            if (container) {
                container.innerHTML = '<div class="alert alert-danger">Error al cargar las categorías</div>';
            }
        });
}

function editarCategoria(id) {
    fetch(`php/catalogos/categorias.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.categoria) {
                // Llenar la modal de edición
                document.getElementById('editarCategoriaId').value = data.categoria.id_categoria;
                document.getElementById('editarCategoriaNombre').value = data.categoria.nombre;
                document.getElementById('editarCategoriaEstatus').checked = data.categoria.estatus == 1;
                
                // Mostrar la modal de edición
                showModal('modalEditarCategoria');
            } else {
                showAlert('Error al cargar la categoría', 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Error de conexión', 'danger');
        });
}

function guardarCategoria() {
    // IMPORTANTE: En el HTML original, el input hidden usa id="categoriaid"
    const idInput = document.getElementById('categoriaid');
    if (!idInput) {
        console.error('No se encontró el elemento con id="categoriaid"');
        showAlert('Error en el formulario', 'danger');
        return;
    }
    
    const id = idInput.value;
    const nombreInput = document.getElementById('categoriaNombre');
    const estatusInput = document.getElementById('categoriaEstatus');
    
    if (!nombreInput || !estatusInput) {
        console.error('No se encontraron los elementos del formulario');
        showAlert('Error en el formulario', 'danger');
        return;
    }
    
    const nombre = nombreInput.value.trim();
    const estatus = estatusInput.checked ? 1 : 0;
    
    if (!nombre) {
        showAlert('El nombre de la categoría es requerido', 'danger');
        return;
    }
    
    const formData = new FormData();
    formData.append('id', id);
    formData.append('nombre', nombre);
    formData.append('estatus', estatus);
    
    fetch('php/catalogos/categorias.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeModal('modalCategoria');
            showAlert(id ? 'Categoría actualizada exitosamente' : 'Categoría creada exitosamente', 'success');
            cargarCategorias();
        } else {
            showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
        }
    })
    .catch(error => {
        showAlert('Error de conexión: ' + error.message, 'danger');
    });
}

function actualizarCategoria() {
    const id = document.getElementById('editarCategoriaId').value;
    const nombre = document.getElementById('editarCategoriaNombre').value.trim();
    const estatus = document.getElementById('editarCategoriaEstatus').checked ? 1 : 0;
    
    if (!nombre) {
        showAlert('El nombre de la categoría es requerido', 'danger');
        return;
    }
    
    const formData = new FormData();
    formData.append('id', id);
    formData.append('nombre', nombre);
    formData.append('estatus', estatus);
    
    fetch('php/catalogos/categorias.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeModal('modalEditarCategoria');
            showAlert('Categoría actualizada exitosamente', 'success');
            cargarCategorias();
        } else {
            showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
        }
    })
    .catch(error => {
        showAlert('Error de conexión: ' + error.message, 'danger');
    });
}

function desactivarCategoria(id) {
    if (confirm('¿Está seguro de desactivar esta categoría?')) {
        const data = {
            id: id,
            estatus: 0
        };
        
        fetch('php/catalogos/categorias.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Categoría desactivada exitosamente', 'success');
                cargarCategorias();
            } else {
                showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
            }
        })
        .catch(error => {
            showAlert('Error de conexión: ' + error.message, 'danger');
        });
    }
}

function activarCategoria(id) {
    if (confirm('¿Está seguro de activar esta categoría?')) {
        const data = {
            id: id,
            estatus: 1
        };
        
        fetch('php/catalogos/categorias.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Categoría activada exitosamente', 'success');
                cargarCategorias();
            } else {
                showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
            }
        })
        .catch(error => {
            showAlert('Error de conexión: ' + error.message, 'danger');
        });
    }
}

// ========== CONCEPTOS ==========

function cargarConceptos() {
    fetch('php/catalogos/conceptos.php')
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('conceptos-table-container');
            if (!container) return;
            
            let html = `
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Categoría</th>
                            <th>Estatus</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>`;
            
            if (data.length === 0) {
                html += `
                    <tr>
                        <td colspan="5" class="text-center text-muted">No hay conceptos registrados</td>
                    </tr>`;
            } else {
                data.forEach(concepto => {
                    const estatusText = concepto.estatus == 1 ? 'Activo' : 'Inactivo';
                    const estatusClass = concepto.estatus == 1 ? 'badge bg-success' : 'badge bg-danger';
                    const btnAccionClass = concepto.estatus == 1 ? 'btn-danger' : 'btn-success';
                    const btnAccionText = concepto.estatus == 1 ? '❌' : '✅';
                    const btnAccionFunc = concepto.estatus == 1 ? 'desactivarConcepto' : 'activarConcepto';
                    const accionText = concepto.estatus == 1 ? 'Desactivar' : 'Activar';
                    
                    html += `
                        <tr>
                            <td>${concepto.id_concepto}</td>
                            <td>${concepto.nombre}</td>
                            <td>${concepto.categoria_nombre || 'No asignada'}</td>
                            <td><span class="badge ${estatusClass}">${estatusText}</span></td>
                            <td>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-warning me-1" onclick="editarConcepto(${concepto.id_concepto})">
                                        ✏️ Editar
                                    </button>
                                    <button class="btn btn-sm ${btnAccionClass}" onclick="${btnAccionFunc}(${concepto.id_concepto})">
                                        ${btnAccionText} ${accionText}
                                    </button>
                                </div>
                            </td>
                        </tr>`;
                });
            }
            
            html += `</tbody></table>`;
            container.innerHTML = html;
        })
        .catch(error => {
            console.error('Error:', error);
            const container = document.getElementById('conceptos-table-container');
            if (container) {
                container.innerHTML = '<div class="alert alert-danger">Error al cargar los conceptos</div>';
            }
        });
}

function editarConcepto(id) {
    // Primero cargar categorías activas
    fetch('php/catalogos/categorias.php')
        .then(response => response.json())
        .then(categorias => {
            const select = document.getElementById('editarConceptoCategoria');
            if (select) {
                select.innerHTML = '<option value="">Seleccionar...</option>';
                categorias.forEach(categoria => {
                    if (categoria.estatus == 1) {
                        select.innerHTML += `<option value="${categoria.id_categoria}">${categoria.nombre}</option>`;
                    }
                });
            }
            
            // Buscar el concepto específico
            return fetch(`php/catalogos/conceptos.php?id=${id}`)
                .then(response => response.json());
        })
        .then(data => {
            if (data.success && data.concepto) {
                // Llenar la modal de edición
                document.getElementById('editarConceptoId').value = data.concepto.id_concepto;
                document.getElementById('editarConceptoNombre').value = data.concepto.nombre;
                document.getElementById('editarConceptoCategoria').value = data.concepto.id_categoria;
                document.getElementById('editarConceptoEstatus').checked = data.concepto.estatus == 1;
                
                // Mostrar la modal de edición
                showModal('modalEditarConcepto');
            } else {
                showAlert('Concepto no encontrado', 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Error de conexión', 'danger');
        });
}

function guardarConcepto() {
    // IMPORTANTE: En el HTML original, el input hidden usa id="categoriaid" (¡sí, el mismo!)
    const idInput = document.getElementById('categoriaid');
    if (!idInput) {
        console.error('No se encontró el elemento con id="categoriaid" en modalConcepto');
        showAlert('Error en el formulario', 'danger');
        return;
    }
    
    const id = idInput.value;
    const nombre = document.getElementById('conceptoNombre').value.trim();
    const id_categoria = document.getElementById('conceptoCategoria').value;
    const estatus = document.getElementById('conceptoEstatus').checked ? 1 : 0;
    
    if (!nombre) {
        showAlert('El nombre del concepto es requerido', 'danger');
        return;
    }
    
    if (!id_categoria) {
        showAlert('Debe seleccionar una categoría', 'danger');
        return;
    }
    
    const formData = new FormData();
    formData.append('id', id);
    formData.append('nombre', nombre);
    formData.append('id_categoria', id_categoria);
    formData.append('estatus', estatus);
    
    fetch('php/catalogos/conceptos.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeModal('modalConcepto');
            showAlert(id ? 'Concepto actualizado exitosamente' : 'Concepto creado exitosamente', 'success');
            cargarConceptos();
        } else {
            showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
        }
    })
    .catch(error => {
        showAlert('Error de conexión: ' + error.message, 'danger');
    });
}

function actualizarConcepto() {
    const id = document.getElementById('editarConceptoId').value;
    const nombre = document.getElementById('editarConceptoNombre').value.trim();
    const id_categoria = document.getElementById('editarConceptoCategoria').value;
    const estatus = document.getElementById('editarConceptoEstatus').checked ? 1 : 0;
    
    if (!nombre) {
        showAlert('El nombre del concepto es requerido', 'danger');
        return;
    }
    
    if (!id_categoria) {
        showAlert('Debe seleccionar una categoría', 'danger');
        return;
    }
    
    const formData = new FormData();
    formData.append('id', id);
    formData.append('nombre', nombre);
    formData.append('id_categoria', id_categoria);
    formData.append('estatus', estatus);
    
    fetch('php/catalogos/conceptos.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeModal('modalEditarConcepto');
            showAlert('Concepto actualizado exitosamente', 'success');
            cargarConceptos();
        } else {
            showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
        }
    })
    .catch(error => {
        showAlert('Error de conexión: ' + error.message, 'danger');
    });
}

function desactivarConcepto(id) {
    if (confirm('¿Está seguro de desactivar este concepto?')) {
        const data = {
            id: id,
            estatus: 0
        };
        
        fetch('php/catalogos/conceptos.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Concepto desactivado exitosamente', 'success');
                cargarConceptos();
            } else {
                showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
            }
        })
        .catch(error => {
            showAlert('Error de conexión: ' + error.message, 'danger');
        });
    }
}

function activarConcepto(id) {
    if (confirm('¿Está seguro de activar este concepto?')) {
        const data = {
            id: id,
            estatus: 1
        };
        
        fetch('php/catalogos/conceptos.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Concepto activado exitosamente', 'success');
                cargarConceptos();
            } else {
                showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
            }
        })
        .catch(error => {
            showAlert('Error de conexión: ' + error.message, 'danger');
        });
    }
}

// ========== UNIDADES ==========

function cargarUnidades() {
    fetch('php/catalogos/unidades.php')
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('unidades-table-container');
            if (!container) return;
            
            let html = `
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Estatus</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>`;
            
            if (data.length === 0) {
                html += `
                    <tr>
                        <td colspan="4" class="text-center text-muted">No hay unidades registradas</td>
                    </tr>`;
            } else {
                data.forEach(unidad => {
                    const estatusText = unidad.estatus == 1 ? 'Activo' : 'Inactivo';
                    const estatusClass = unidad.estatus == 1 ? 'badge bg-success' : 'badge bg-danger';
                    const btnAccionClass = unidad.estatus == 1 ? 'btn-danger' : 'btn-success';
                    const btnAccionText = unidad.estatus == 1 ? '❌' : '✅';
                    const btnAccionFunc = unidad.estatus == 1 ? 'desactivarUnidad' : 'activarUnidad';
                    const accionText = unidad.estatus == 1 ? 'Desactivar' : 'Activar';
                    
                    html += `
                        <tr>
                            <td>${unidad.id_unidad}</td>
                            <td>${unidad.nombre}</td>
                            <td><span class="badge ${estatusClass}">${estatusText}</span></td>
                            <td>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-warning me-1" onclick="editarUnidad(${unidad.id_unidad})">
                                        ✏️ Editar
                                    </button>
                                    <button class="btn btn-sm ${btnAccionClass}" onclick="${btnAccionFunc}(${unidad.id_unidad})">
                                        ${btnAccionText} ${accionText}
                                    </button>
                                </div>
                            </td>
                        </tr>`;
                });
            }
            
            html += `</tbody></table>`;
            container.innerHTML = html;
        })
        .catch(error => {
            console.error('Error:', error);
            const container = document.getElementById('unidades-table-container');
            if (container) {
                container.innerHTML = '<div class="alert alert-danger">Error al cargar las unidades</div>';
            }
        });
}

function editarUnidad(id) {
    fetch(`php/catalogos/unidades.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.unidad) {
                // Llenar la modal de edición
                document.getElementById('editarUnidadId').value = data.unidad.id_unidad;
                document.getElementById('editarUnidadNombre').value = data.unidad.nombre;
                document.getElementById('editarUnidadEstatus').checked = data.unidad.estatus == 1;
                
                // Mostrar la modal de edición
                showModal('modalEditarUnidad');
            } else {
                showAlert('Error al cargar la unidad', 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Error de conexión', 'danger');
        });
}

function guardarUnidad() {
    // IMPORTANTE: En el HTML original, el input hidden usa id="categoriaid" (¡otra vez!)
    const idInput = document.getElementById('categoriaid');
    if (!idInput) {
        console.error('No se encontró el elemento con id="categoriaid" en modalUnidad');
        showAlert('Error en el formulario', 'danger');
        return;
    }
    
    const id = idInput.value;
    const nombre = document.getElementById('unidadNombre').value.trim();
    const estatus = document.getElementById('unidadEstatus').checked ? 1 : 0;
    
    if (!nombre) {
        showAlert('El nombre de la unidad es requerido', 'danger');
        return;
    }
    
    const formData = new FormData();
    formData.append('id', id);
    formData.append('nombre', nombre);
    formData.append('estatus', estatus);
    
    fetch('php/catalogos/unidades.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeModal('modalUnidad');
            showAlert(id ? 'Unidad actualizada exitosamente' : 'Unidad creada exitosamente', 'success');
            cargarUnidades();
        } else {
            showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
        }
    })
    .catch(error => {
        showAlert('Error de conexión: ' + error.message, 'danger');
    });
}

function actualizarUnidad() {
    const id = document.getElementById('editarUnidadId').value;
    const nombre = document.getElementById('editarUnidadNombre').value.trim();
    const estatus = document.getElementById('editarUnidadEstatus').checked ? 1 : 0;
    
    if (!nombre) {
        showAlert('El nombre de la unidad es requerido', 'danger');
        return;
    }
    
    const formData = new FormData();
    formData.append('id', id);
    formData.append('nombre', nombre);
    formData.append('estatus', estatus);
    
    fetch('php/catalogos/unidades.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeModal('modalEditarUnidad');
            showAlert('Unidad actualizada exitosamente', 'success');
            cargarUnidades();
        } else {
            showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
        }
    })
    .catch(error => {
        showAlert('Error de conexión: ' + error.message, 'danger');
    });
}

function desactivarUnidad(id) {
    if (confirm('¿Está seguro de desactivar esta unidad?')) {
        const data = {
            id: id,
            estatus: 0
        };
        
        fetch('php/catalogos/unidades.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Unidad desactivada exitosamente', 'success');
                cargarUnidades();
            } else {
                showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
            }
        })
        .catch(error => {
            showAlert('Error de conexión: ' + error.message, 'danger');
        });
    }
}

function activarUnidad(id) {
    if (confirm('¿Está seguro de activar esta unidad?')) {
        const data = {
            id: id,
            estatus: 1
        };
        
        fetch('php/catalogos/unidades.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Unidad activada exitosamente', 'success');
                cargarUnidades();
            } else {
                showAlert('Error: ' + (data.error || 'Desconocido'), 'danger');
            }
        })
        .catch(error => {
            showAlert('Error de conexión: ' + error.message, 'danger');
        });
    }
}

// ========== FUNCIONES PARA CARGAR SELECTS ==========

function cargarGerenciasParaSelect(selectId = 'departamentoGerencia') {
    return fetch('php/catalogos/gerencias.php')
        .then(response => response.json())
        .then(gerencias => {
            const select = document.getElementById(selectId);
            if (select) {
                // Limpiar y agregar opción por defecto
                select.innerHTML = '<option value="">Seleccionar...</option>';
                
                // Agregar solo gerencias activas
                if (Array.isArray(gerencias)) {
                    gerencias.forEach(gerencia => {
                        if (gerencia.estatus == 1) {
                            select.innerHTML += `<option value="${gerencia.id_gerencia}">${gerencia.nombre}</option>`;
                        }
                    });
                }
            }
        })
        .catch(error => {
            console.error('Error cargando gerencias:', error);
        });
}

function cargarCategoriasParaSelect(selectId = 'conceptoCategoria') {
    return fetch('php/catalogos/categorias.php')
        .then(response => response.json())
        .then(categorias => {
            const select = document.getElementById(selectId);
            if (select) {
                // Limpiar y agregar opción por defecto
                select.innerHTML = '<option value="">Seleccionar...</option>';
                
                // Agregar solo categorías activas
                if (Array.isArray(categorias)) {
                    categorias.forEach(categoria => {
                        if (categoria.estatus == 1) {
                            select.innerHTML += `<option value="${categoria.id_categoria}">${categoria.nombre}</option>`;
                        }
                    });
                }
            }
        })
        .catch(error => {
            console.error('Error cargando categorías:', error);
        });
}

// ========== EVENT LISTENERS ==========

document.addEventListener('DOMContentLoaded', function() {
    // Cargar todos los catálogos
    cargarGerencias();
    cargarDepartamentos();
    cargarCategorias();
    cargarConceptos();
    cargarUnidades();
    
    // Configurar eventos para modales
    const modalDepartamento = document.getElementById('modalDepartamento');
    if (modalDepartamento) {
        modalDepartamento.addEventListener('show.bs.modal', function() {
            limpiarFormulario('modalDepartamento');
            cargarGerenciasParaSelect('departamentoGerencia');
        });
    }
    
    const modalConcepto = document.getElementById('modalConcepto');
    if (modalConcepto) {
        modalConcepto.addEventListener('show.bs.modal', function() {
            limpiarFormulario('modalConcepto');
            cargarCategoriasParaSelect('conceptoCategoria');
        });
    }
    
    const modalGerencia = document.getElementById('modalGerencia');
    if (modalGerencia) {
        modalGerencia.addEventListener('show.bs.modal', function() {
            limpiarFormulario('modalGerencia');
        });
    }
    
    const modalCategoria = document.getElementById('modalCategoria');
    if (modalCategoria) {
        modalCategoria.addEventListener('show.bs.modal', function() {
            limpiarFormulario('modalCategoria');
        });
    }
    
    const modalUnidad = document.getElementById('modalUnidad');
    if (modalUnidad) {
        modalUnidad.addEventListener('show.bs.modal', function() {
            limpiarFormulario('modalUnidad');
        });
    }
});

// ========== EXPORTAR FUNCIONES GLOBALMENTE ==========

// Gerencias
window.guardarGerencia = guardarGerencia;
window.actualizarGerencia = actualizarGerencia;
window.editarGerencia = editarGerencia;
window.desactivarGerencia = desactivarGerencia;
window.activarGerencia = activarGerencia;

// Departamentos
window.guardarDepartamento = guardarDepartamento;
window.actualizarDepartamento = actualizarDepartamento;
window.editarDepartamento = editarDepartamento;
window.desactivarDepartamento = desactivarDepartamento;
window.activarDepartamento = activarDepartamento;

// Categorías
window.guardarCategoria = guardarCategoria;
window.actualizarCategoria = actualizarCategoria;
window.editarCategoria = editarCategoria;
window.desactivarCategoria = desactivarCategoria;
window.activarCategoria = activarCategoria;

// Conceptos
window.guardarConcepto = guardarConcepto;
window.actualizarConcepto = actualizarConcepto;
window.editarConcepto = editarConcepto;
window.desactivarConcepto = desactivarConcepto;
window.activarConcepto = activarConcepto;

// Unidades
window.guardarUnidad = guardarUnidad;
window.actualizarUnidad = actualizarUnidad;
window.editarUnidad = editarUnidad;
window.desactivarUnidad = desactivarUnidad;
window.activarUnidad = activarUnidad;