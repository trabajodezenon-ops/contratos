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
    <title>Ejercido - Sistema de Contratos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .badge-activo {
            background-color: #198754;
        }
        .badge-inactivo {
            background-color: #dc3545;
        }
        .readonly-field {
            background-color: #f8f9fa;
            cursor: not-allowed;
        }
        .total-cell {
            font-weight: bold;
            background-color: #fff3cd !important;
        }
        .table-container {
            max-height: 500px;
            overflow-y: auto;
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
                        <a class="nav-link" href="contratos.php">📄 Contratos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="ejercido.php">💰 Ejercido</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reportes.php">📊 Reportes</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h1 class="mb-4">💰 Registro de Ejercido</h1>
        
        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0">Filtros de Búsqueda</h5>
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
                            <label for="filtroContrato" class="form-label">Contrato</label>
                            <select class="form-control" id="filtroContrato">
                                <option value="">Todos los contratos</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="filtroRemision" class="form-label">Remisión</label>
                            <input type="text" class="form-control" id="filtroRemision" placeholder="Número de remisión">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="filtroFactura" class="form-label">Factura</label>
                            <input type="text" class="form-control" id="filtroFactura" placeholder="Número de factura">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="filtroFecha" class="form-label">Fecha (Mes/Año)</label>
                            <input type="month" class="form-control" id="filtroFecha">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <button class="btn btn-primary me-2" onclick="aplicarFiltros()">
                            🔍 Aplicar Filtros
                        </button>
                        <button class="btn btn-secondary" onclick="limpiarFiltros()">
                            🗑️ Limpiar Filtros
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
                        <h5 class="card-title">Total Contratado</h5>
                        <h3 class="card-text" id="totalContratado">$0.00</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-success">
                    <div class="card-body">
                        <h5 class="card-title">Total Ejercido</h5>
                        <h3 class="card-text" id="totalEjercido">$0.00</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-info">
                    <div class="card-body">
                        <h5 class="card-title">Por Ejercer</h5>
                        <h3 class="card-text" id="porEjercer">$0.00</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-warning">
                    <div class="card-body">
                        <h5 class="card-title">Porcentaje Ejercido</h5>
                        <h3 class="card-text" id="porcentajeEjercido">0%</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Botón para nuevo registro -->
        <div class="d-flex justify-content-between mb-3">
            <h3>Registros de Ejercido</h3>
            <button class="btn btn-primary" onclick="nuevoEjercido()">
                + Nuevo Ejercicio
            </button>
        </div>

        <!-- Tabla de ejercido -->
        <div class="table-container">
            <table class="table table-striped table-hover">
                <!-- En la sección de la tabla, agrega la columna ID -->
                <thead class="table-dark sticky-top">
                    <tr>
                        <th>ID</th>  <!-- Nueva columna -->
                        <th>Contrato</th>
                        <th>Gerencia</th>
                        <th>Departamento</th>
                        <th>Concepto</th>
                        <th>Cantidad</th>
                        <th>Total</th>
                        <th>Remisión</th>
                        <th>Factura</th>
                        <th>Fecha</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="ejercido-table-body">
                    <!-- Los datos se cargarán con JavaScript -->
                    <tr>
                        <td colspan="11" class="text-center text-muted">Cargando datos...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Ejercido (el que ya tenías) -->
    <div class="modal fade" id="modalEjercido" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEjercidoTitle">Nuevo Ejercicio</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formEjercido">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="ejercidoContrato" class="form-label">Contrato *</label>
                                    <select class="form-control" id="ejercidoContrato" required onchange="cargarInfoContrato()">
                                        <option value="">Seleccionar...</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="ejercidoRemision" class="form-label">Remisión</label>
                                    <input type="text" class="form-control" id="ejercidoRemision">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="ejercidoFechaRemision" class="form-label">Fecha Remisión</label>
                                    <input type="date" class="form-control" id="ejercidoFechaRemision">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="ejercidoCantidad" class="form-label">Cantidad Ejercida *</label>
                                    <input type="number" class="form-control" id="ejercidoCantidad" required step="0.01" min="0" oninput="calcularTotal()">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="ejercidoFactura" class="form-label">Factura</label>
                                    <input type="text" class="form-control" id="ejercidoFactura">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="ejercidoFechaFactura" class="form-label">Fecha Factura</label>
                                    <input type="date" class="form-control" id="ejercidoFechaFactura">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Información del contrato (solo lectura) -->
                        <div class="card mt-3">
                            <div class="card-header bg-info text-white">
                                Información del Contrato Seleccionado
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label class="form-label">Gerencia</label>
                                            <input type="text" class="form-control readonly-field" id="infoGerencia" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label class="form-label">Departamento</label>
                                            <input type="text" class="form-control readonly-field" id="infoDepartamento" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label class="form-label">Categoría</label>
                                            <input type="text" class="form-control readonly-field" id="infoCategoria" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="mb-3">
                                            <label class="form-label">Concepto</label>
                                            <input type="text" class="form-control readonly-field" id="infoConcepto" readonly>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Precio Unitario</label>
                                            <input type="text" class="form-control readonly-field" id="infoPrecioUnitario" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Cantidad Contratada</label>
                                            <input type="text" class="form-control readonly-field" id="infoCantidadContratada" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Total (Precio x Cantidad Ejercida)</label>
                                            <input type="text" class="form-control readonly-field bg-warning" id="infoTotal" readonly>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Total Contratado</label>
                                            <input type="text" class="form-control readonly-field" id="infoTotalContratado" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Ejercido Anterior</label>
                                            <input type="text" class="form-control readonly-field" id="infoEjercidoAnterior" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">Saldo por Ejercer</label>
                                            <input type="text" class="form-control readonly-field bg-light" id="infoSaldoEjercer" readonly>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <input type="hidden" id="ejercidoRemisionOriginal">
                        <input type="hidden" id="precioUnitario">
                        <input type="hidden" id="cantidadContratada">
                        <input type="hidden" id="ejercidoAnterior">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="guardarEjercido()">Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ver Detalles -->
    <div class="modal fade" id="modalDetalles" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalles del Ejercicio</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Información del Ejercicio</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th>ID:</th>
                                    <td id="detalleId"></td>
                                </tr>
                                <tr>
                                    <th>Contrato:</th>
                                    <td id="detalleContrato"></td>
                                </tr>
                                <tr>
                                    <th>Cantidad Ejercida:</th>
                                    <td id="detalleCantidad"></td>
                                </tr>
                                <tr>
                                    <th>Total:</th>
                                    <td id="detalleTotal"></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Información de Documentos</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th>Remisión:</th>
                                    <td id="detalleRemision"></td>
                                </tr>
                                <tr>
                                    <th>Fecha Remisión:</th>
                                    <td id="detalleFechaRemision"></td>
                                </tr>
                                <tr>
                                    <th>Factura:</th>
                                    <td id="detalleFactura"></td>
                                </tr>
                                <tr>
                                    <th>Fecha Factura:</th>
                                    <td id="detalleFechaFactura"></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-12">
                            <h6>Información del Contrato</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th>Gerencia:</th>
                                    <td id="detalleGerencia"></td>
                                    <th>Departamento:</th>
                                    <td id="detalleDepartamento"></td>
                                </tr>
                                <tr>
                                    <th>Categoría:</th>
                                    <td id="detalleCategoria"></td>
                                    <th>Concepto:</th>
                                    <td id="detalleConcepto"></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/ejercido.js"></script>
    
    <script>
        // Cargar datos al abrir la página
        document.addEventListener('DOMContentLoaded', function() {
            cargarEjercido();
            cargarFiltros();
            cargarResumen();
            
            // Configurar evento para cargar contratos en la modal
            const modalEjercido = document.getElementById('modalEjercido');
            if (modalEjercido) {
                modalEjercido.addEventListener('show.bs.modal', function() {
                    cargarContratosParaSelect();
                });
            }
            
            // Limpiar formulario cuando se cierra la modal
            if (modalEjercido) {
                modalEjercido.addEventListener('hidden.bs.modal', function() {
                    limpiarFormularioEjercido();
                });
            }
        });
    </script>
</body>
</html>