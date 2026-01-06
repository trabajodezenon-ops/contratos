

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Contratos - Reportes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <script src="https://code.highcharts.com/highcharts.js"></script>
    <script src="https://code.highcharts.com/modules/exporting.js"></script>
    <script src="https://code.highcharts.com/modules/export-data.js"></script>
    <script src="https://code.highcharts.com/modules/accessibility.js"></script>
    <style>
        .chart-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 20px;
            height: 400px;
        }
        .card-report {
            border-left: 4px solid #0d6efd !important;
        }
        .card-report h5 {
            color: #0d6efd;
        }
        .filter-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .btn-export {
            background: #198754;
            color: white;
            border: none;
            padding: 5px 15px;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn-export:hover {
            background: #157347;
        }
        .stat-card {
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .highcharts-credits {
            display: none;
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
                        <a class="nav-link" href="ejercido.php">💰 Ejercido</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="reportes.php">📊 Reportes</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h1 class="mb-4"><i class="bi bi-graph-up"></i> Reportes y Estadísticas</h1>
        
        <!-- Filtros Generales -->
        <div class="filter-card">
            <h5><i class="bi bi-funnel"></i> Filtros de Reportes</h5>
            <div class="row">
                <div class="col-md-3">
                    <div class="mb-3">
                        <label for="filtroAnio" class="form-label">Año</label>
                        <select class="form-control" id="filtroAnio">
                            <option value="">Todos los años</option>
                        </select>
                    </div>
                </div>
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
            </div>
            <div class="row">
                <div class="col-md-12">
                    <button class="btn btn-primary me-2" onclick="aplicarFiltrosReportes()">
                        <i class="bi bi-search"></i> Aplicar Filtros
                    </button>
                    <button class="btn btn-secondary" onclick="limpiarFiltrosReportes()">
                        <i class="bi bi-eraser"></i> Limpiar Filtros
                    </button>
                    <button class="btn btn-success" onclick="exportarReportes()">
                        <i class="bi bi-download"></i> Exportar Reporte
                    </button>
                </div>
            </div>
        </div>

        <!-- Estadísticas Resumen -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card text-white bg-primary stat-card">
                    <div class="card-body">
                        <h5 class="card-title">Total Contratos</h5>
                        <h3 class="card-text" id="totalContratosReporte">0</h3>
                        <p class="card-text"><small>Activos</small></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-success stat-card">
                    <div class="card-body">
                        <h5 class="card-title">Monto Total</h5>
                        <h3 class="card-text" id="montoTotalReporte">$0.00</h3>
                        <p class="card-text"><small>Contratado</small></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-info stat-card">
                    <div class="card-body">
                        <h5 class="card-title">Ejercido</h5>
                        <h3 class="card-text" id="totalEjercidoReporte">$0.00</h3>
                        <p class="card-text"><small>Total</small></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-warning stat-card">
                    <div class="card-body">
                        <h5 class="card-title">% Ejercido</h5>
                        <h3 class="card-text" id="porcentajeEjercidoReporte">0%</h3>
                        <p class="card-text"><small>Del total</small></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficas principales -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="chart-container">
                    <h5><i class="bi bi-pie-chart"></i> Distribución por Gerencia</h5>
                    <div id="chartGerencias"></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="chart-container">
                    <h5><i class="bi bi-bar-chart"></i> Ejercido por Mes</h5>
                    <div id="chartEjercidoMensual"></div>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-6">
                <div class="chart-container">
                    <h5><i class="bi bi-pie-chart-fill"></i> Contratos por Categoría</h5>
                    <div id="chartCategorias"></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="chart-container">
                    <h5><i class="bi bi-graph-up-arrow"></i> Comparativa Ejercido vs Contratado</h5>
                    <div id="chartComparativa"></div>
                </div>
            </div>
        </div>

        <!-- Reporte detallado -->
        <div class="row">
            <div class="col-md-12">
                <div class="card card-report">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="bi bi-table"></i> Reporte Detallado</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="tablaReportes">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Contrato</th>
                                        <th>Gerencia</th>
                                        <th>Departamento</th>
                                        <th>Categoría</th>
                                        <th>Concepto</th>
                                        <th>Total Contratado</th>
                                        <th>Total Ejercido</th>
                                        <th>% Ejercido</th>
                                        <th>Saldo</th>
                                    </tr>
                                </thead>
                                <tbody id="reporte-detallado-body">
                                    <tr>
                                        <td colspan="9" class="text-center text-muted">Cargando datos...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Exportar -->
    <div class="modal fade" id="modalExportar" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-download"></i> Exportar Reporte</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="formatoExportacion" class="form-label">Formato de exportación</label>
                        <select class="form-control" id="formatoExportacion">
                            <option value="pdf">PDF</option>
                            <option value="excel">Excel</option>
                            <option value="csv">CSV</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="incluirGraficos" class="form-label">Incluir gráficos</label>
                        <select class="form-control" id="incluirGraficos">
                            <option value="si">Sí</option>
                            <option value="no">No</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="rangoFechas" class="form-label">Rango de fechas</label>
                        <input type="text" class="form-control" id="rangoFechas" placeholder="Ej: 2024-01-01 a 2024-12-31">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="confirmarExportacion()">Exportar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/reportes.js"></script>
    
    <script>
        // Cargar reportes al abrir la página
        document.addEventListener('DOMContentLoaded', function() {
            cargarFiltrosReportes();
            cargarReportes();
        });
    </script>
</body>
</html>