<?php
// principal.php, ejercido.php, catalogos.php, etc.
session_start();
require_once 'php/auth/check_session.php';
requireLogin(); // Esto redirigirá automáticamente al login si no hay sesión

// Si llegas aquí, el usuario está autenticado
$user = getCurrentUser();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Contratos - Contratos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .badge-activo {
            background-color: #198754;
        }
        .badge-inactivo {
            background-color: #dc3545;
        }
        .table-container {
            max-height: 500px;
            overflow-y: auto;
        }
        .card-total {
            border-left: 4px solid #0d6efd !important;
        }
        .cursor-pointer {
            cursor: pointer;
        }
        .readonly-field {
            background-color: #f8f9fa;
            cursor: not-allowed;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="principal.php">📋 Sistema de Contratos</a>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="catalogos.php">📁 Catálogos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="contratos.php">📄 Contratos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="ejercido.php">💰 Ejercido</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reportes.php">📊 Reportes</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h1 class="mb-4"><i class="bi bi-file-earmark-text"></i> Gestión de Contratos</h1>
        
        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="bi bi-funnel"></i> Filtros de Búsqueda</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="filtroGerencia" class="form-label">Gerencia</label>
                            <select class="form-control" id="filtroGerencia">
                                <option value="">Todas las gerencias</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="filtroDepartamento" class="form-label">Departamento</label>
                            <select class="form-control" id="filtroDepartamento">
                                <option value="">Todos los departamentos</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="filtroCategoria" class="form-label">Categoría</label>
                            <select class="form-control" id="filtroCategoria">
                                <option value="">Todas las categorías</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="filtroEstatus" class="form-label">Estatus</label>
                            <select class="form-control" id="filtroEstatus">
                                <option value="">Todos</option>
                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <button class="btn btn-primary me-2" onclick="aplicarFiltros()">
                            <i class="bi bi-search"></i> Aplicar Filtros
                        </button>
                        <button class="btn btn-secondary" onclick="limpiarFiltros()">
                            <i class="bi bi-eraser"></i> Limpiar Filtros
                        </button>
                        <button class="btn btn-success float-end" onclick="nuevoContrato()">
                            <i class="bi bi-plus-circle"></i> Nuevo Contrato
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Resumen -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card text-white bg-primary">
                    <div class="card-body">
                        <h5 class="card-title">Total Contratos</h5>
                        <h3 class="card-text" id="totalContratos">0</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-success">
                    <div class="card-body">
                        <h5 class="card-title">Contratos Activos</h5>
                        <h3 class="card-text" id="totalActivos">0</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-info">
                    <div class="card-body">
                        <h5 class="card-title">Monto Total</h5>
                        <h3 class="card-text" id="montoTotal">$0.00</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-warning">
                    <div class="card-body">
                        <h5 class="card-title">Promedio por Contrato</h5>
                        <h3 class="card-text" id="promedioContrato">$0.00</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla de contratos -->
        <div class="table-container">
            <table class="table table-striped table-hover">
                <thead class="table-dark sticky-top">
                    <tr>
                        <th>ID</th>
                        <th>N° Contrato</th>
                        <th>Gerencia</th>
                        <th>Departamento</th>
                        <th>Categoría</th>
                        <th>Concepto</th>
                        <th>Precio Unitario</th>
                        <th>Cantidad</th>
                        <th>Total</th>
                        <th>Fecha Inicio</th>
                        <th>Fecha Término</th>
                        <th>Estatus</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="contratos-table-body">
                    <tr>
                        <td colspan="13" class="text-center text-muted">Cargando datos...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal para Contrato -->
    <div class="modal fade" id="modalContrato" tabindex="-1" aria-labelledby="modalContratoLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalContratoLabel">Nuevo Contrato</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="formContrato">
                        <input type="hidden" id="contratoId">
                        <input type="hidden" id="contratoOriginal">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="numeroContrato" class="form-label">Número de Contrato *</label>
                                    <input type="text" class="form-control" id="numeroContrato" required 
                                           placeholder="Ej: CTO-2024-001" onblur="verificarContratoExistente()">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="gerencia" class="form-label">Gerencia *</label>
                                    <select class="form-control" id="gerencia" required onchange="cargarDepartamentos()">
                                        <option value="">Seleccionar...</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="categoria" class="form-label">Categoría *</label>
                                    <select class="form-control" id="categoria" required>
                                        <option value="">Seleccionar...</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="precioUnitario" class="form-label">Precio Unitario *</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="precioUnitario" 
                                               required step="0.01" min="0" oninput="calcularTotalContrato()">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="fechaInicio" class="form-label">Fecha Inicio</label>
                                    <input type="date" class="form-control" id="fechaInicio">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="departamento" class="form-label">Departamento *</label>
                                    <select class="form-control" id="departamento" required>
                                        <option value="">Seleccionar...</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="concepto" class="form-label">Concepto *</label>
                                    <select class="form-control" id="concepto" required>
                                        <option value="">Seleccionar...</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="unidad" class="form-label">Unidad de Medida</label>
                                    <select class="form-control" id="unidad">
                                        <option value="">Seleccionar...</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="cantidadContratada" class="form-label">Cantidad Contratada *</label>
                                    <input type="number" class="form-control" id="cantidadContratada" 
                                           required step="0.01" min="0" oninput="calcularTotalContrato()">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="fechaTermino" class="form-label">Fecha Término</label>
                                    <input type="date" class="form-control" id="fechaTermino">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Total calculado -->
                        <div class="row">
                            <div class="col-md-12">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label">Total del Contrato</label>
                                                    <input type="text" class="form-control readonly-field bg-warning" 
                                                           id="totalContrato" readonly>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label">Estatus</label>
                                                    <select class="form-control" id="estatus">
                                                        <option value="1">Activo</option>
                                                        <option value="0">Inactivo</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Cancelar
                    </button>
                    <button type="button" class="btn btn-primary" onclick="guardarContrato()">
                        <i class="bi bi-save"></i> Guardar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ver Detalles -->
    <div class="modal fade" id="modalDetalles" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalles del Contrato</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Información General</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th>ID:</th>
                                    <td id="detalleId"></td>
                                </tr>
                                <tr>
                                    <th>N° Contrato:</th>
                                    <td id="detalleContrato"></td>
                                </tr>
                                <tr>
                                    <th>Gerencia:</th>
                                    <td id="detalleGerencia"></td>
                                </tr>
                                <tr>
                                    <th>Departamento:</th>
                                    <td id="detalleDepartamento"></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Detalles Técnicos</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th>Categoría:</th>
                                    <td id="detalleCategoria"></td>
                                </tr>
                                <tr>
                                    <th>Concepto:</th>
                                    <td id="detalleConcepto"></td>
                                </tr>
                                <tr>
                                    <th>Unidad:</th>
                                    <td id="detalleUnidad"></td>
                                </tr>
                                <tr>
                                    <th>Estatus:</th>
                                    <td id="detalleEstatus"></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-12">
                            <h6>Información Económica</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th>Precio Unitario:</th>
                                    <td id="detallePrecio"></td>
                                    <th>Cantidad:</th>
                                    <td id="detalleCantidad"></td>
                                </tr>
                                <tr>
                                    <th>Total Contrato:</th>
                                    <td id="detalleTotal" colspan="3" class="fw-bold"></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-12">
                            <h6>Fechas</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th>Fecha Inicio:</th>
                                    <td id="detalleFechaInicio"></td>
                                    <th>Fecha Término:</th>
                                    <td id="detalleFechaTermino"></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/contratos.js"></script>
    
    <script>
        // Cargar datos al abrir la página
        document.addEventListener('DOMContentLoaded', function() {
            cargarContratos();
            cargarCatalogosFiltros();
            cargarResumen();
            
            // Cargar catálogos para el formulario
            cargarCatalogosFormulario();
            
            // Configurar eventos de la modal
            const modalContrato = document.getElementById('modalContrato');
            if (modalContrato) {
                modalContrato.addEventListener('hidden.bs.modal', function() {
                    limpiarFormularioContrato();
                });
            }
        });
    </script>
</body>
</html>