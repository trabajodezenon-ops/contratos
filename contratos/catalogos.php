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
    <title>Catálogos - Sistema de Contratos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="principal.php">📋 Sistema de Contratos</a>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link active" href="catalogos.php">📁 Catálogos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contratos.php">📄 Contratos</a>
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
        <h1 class="mb-4">📁 Administración de Catálogos</h1>
        
        <!-- Tabs para diferentes catálogos -->
        <ul class="nav nav-tabs" id="catalogosTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="gerencias-tab" data-bs-toggle="tab" data-bs-target="#gerencias">
                    Gerencias
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="departamentos-tab" data-bs-toggle="tab" data-bs-target="#departamentos">
                    Departamentos
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="categorias-tab" data-bs-toggle="tab" data-bs-target="#categorias">
                    Categorías
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="conceptos-tab" data-bs-toggle="tab" data-bs-target="#conceptos">
                    Conceptos
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="unidades-tab" data-bs-toggle="tab" data-bs-target="#unidades">
                    Unidades
                </button>
            </li>
        </ul>

        <div class="tab-content mt-3" id="catalogosTabContent">
            <!-- Tab Gerencias -->
            <div class="tab-pane fade show active table-container" id="gerencias" role="tabpanel">
                <div class="d-flex justify-content-between mb-3">
                    <h3>Gerencias</h3>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalGerencia">
                        + Nueva Gerencia
                    </button>
                </div>
                <div id="gerencias-table-container">
                    <!-- Tabla se cargará con AJAX -->
                    <p>Cargando datos...</p>
                </div>
            </div>

            <!-- Tab Departamentos -->
            <div class="tab-pane fade table-container" id="departamentos" role="tabpanel">
                <div class="d-flex justify-content-between mb-3">
                    <h3>Departamentos</h3>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalDepartamento">
                        + Nuevo Departamento
                    </button>
                </div>
                <div id="departamentos-table-container">
                    <!-- Tabla se cargará con AJAX -->
                    <p>Cargando datos...</p>
                </div>
            </div>

            <!-- Tab Categorías -->
            <div class="tab-pane fade table-container" id="categorias" role="tabpanel">
                <div class="d-flex justify-content-between mb-3">
                    <h3>Categorías</h3>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCategoria">
                        + Nueva Categoría
                    </button>
                </div>
                <div id="categorias-table-container">
                    <!-- Tabla se cargará con AJAX -->
                    <p>Cargando datos...</p>
                </div>
            </div>

            <!-- Tab Conceptos -->
            <div class="tab-pane fade table-container" id="conceptos" role="tabpanel">
                <div class="d-flex justify-content-between mb-3">
                    <h3>Conceptos</h3>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalConcepto">
                        + Nuevo Concepto
                    </button>
                </div>
                <div id="conceptos-table-container">
                    <!-- Tabla se cargará con AJAX -->
                    <p>Cargando datos...</p>
                </div>
            </div>

            <!-- Tab Unidades -->
            <div class="tab-pane fade table-container" id="unidades" role="tabpanel">
                <div class="d-flex justify-content-between mb-3">
                    <h3>Unidades</h3>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalUnidad">
                        + Nueva Unidad
                    </button>
                </div>
                <div id="unidades-table-container">
                    <!-- Tabla se cargará con AJAX -->
                    <p>Cargando datos...</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Gerencia -->
    <div class="modal fade" id="modalGerencia" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nueva Gerencia</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formGerencia">
                        <div class="mb-3">
                            <label for="gerenciaNombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="gerenciaNombre" required>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="gerenciaEstatus" checked>
                            <label class="form-check-label" for="gerenciaEstatus">Activo</label>
                        </div>
                        <input type="hidden" id="gerenciaId">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="guardarGerencia()">Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Departamento -->
    <div class="modal fade" id="modalDepartamento" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nuevo Departamento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formDepartamento">
                        <div class="mb-3">
                            <label for="departamentoNombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="departamentoNombre" required>
                        </div>
                        <div class="mb-3">
                            <label for="departamentoGerencia" class="form-label">Gerencia</label>
                            <select class="form-control" id="departamentoGerencia" required>
                                <option value="">Seleccionar...</option>
                            </select>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="departamentoEstatus" checked>
                            <label class="form-check-label" for="departamentoEstatus">Activo</label>
                        </div>
                        <input type="hidden" id="departamentoId">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="guardarDepartamento()">Guardar</button>
                </div>
            </div>
        </div>
    </div>


    <!-- Modal Categorias -->
    <div class="modal fade" id="modalCategoria" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nueva Categoria</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formCategoria">
                        <div class="mb-3">
                            <label for="categoriaNombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="categoriaNombre" required>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="categoriaEstatus" checked>
                            <label class="form-check-label" for="categoriaEstatus">Activo</label>
                        </div>
                        <input type="hidden" id="categoriaid">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="guardarCategoria()">Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Conceptos -->
    <div class="modal fade" id="modalConcepto" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nuevo Concepto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formConcepto">
                        <div class="mb-3">
                            <label for="conceptoNombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="conceptoNombre" required>
                        </div>
                        <div class="mb-3">
                            <label for="conceptoCategoria" class="form-label">Categoria</label>
                            <select class="form-control" id="conceptoCategoria" required>
                                <option value="">Seleccionar...</option>
                            </select>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="conceptoEstatus" checked>
                            <label class="form-check-label" for="conceptoEstatus">Activo</label>
                        </div>
                        <input type="hidden" id="conceptoId">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="guardarConcepto()">Guardar</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Unidades -->
    <div class="modal fade" id="modalUnidad" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nueva Unidad</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formUnidad">
                        <div class="mb-3">
                            <label for="unidadNombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="unidadNombre" required>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="unidadEstatus" checked>
                            <label class="form-check-label" for="unidadEstatus">Activo</label>
                        </div>
                        <input type="hidden" id="unidadId">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="guardarUnidad()">Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Después de la última modal existente, añade estas nuevas modales -->

    <!-- Modal Editar Gerencia -->
    <div class="modal fade" id="modalEditarGerencia" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Gerencia</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formEditarGerencia">
                        <div class="mb-3">
                            <label for="editarGerenciaNombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="editarGerenciaNombre" required>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="editarGerenciaEstatus">
                            <label class="form-check-label" for="editarGerenciaEstatus">Activo</label>
                        </div>
                        <input type="hidden" id="editarGerenciaId">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="actualizarGerencia()">Actualizar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Editar Departamento -->
    <div class="modal fade" id="modalEditarDepartamento" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Departamento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formEditarDepartamento">
                        <div class="mb-3">
                            <label for="editarDepartamentoNombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="editarDepartamentoNombre" required>
                        </div>
                        <div class="mb-3">
                            <label for="editarDepartamentoGerencia" class="form-label">Gerencia</label>
                            <select class="form-control" id="editarDepartamentoGerencia" required>
                                <option value="">Seleccionar...</option>
                            </select>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="editarDepartamentoEstatus">
                            <label class="form-check-label" for="editarDepartamentoEstatus">Activo</label>
                        </div>
                        <input type="hidden" id="editarDepartamentoId">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="actualizarDepartamento()">Actualizar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Editar Categoria -->
    <div class="modal fade" id="modalEditarCategoria" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Categoría</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formEditarCategoria">
                        <div class="mb-3">
                            <label for="editarCategoriaNombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="editarCategoriaNombre" required>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="editarCategoriaEstatus">
                            <label class="form-check-label" for="editarCategoriaEstatus">Activo</label>
                        </div>
                        <input type="hidden" id="editarCategoriaId">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="actualizarCategoria()">Actualizar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Editar Concepto -->
    <div class="modal fade" id="modalEditarConcepto" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Concepto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formEditarConcepto">
                        <div class="mb-3">
                            <label for="editarConceptoNombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="editarConceptoNombre" required>
                        </div>
                        <div class="mb-3">
                            <label for="editarConceptoCategoria" class="form-label">Categoría</label>
                            <select class="form-control" id="editarConceptoCategoria" required>
                                <option value="">Seleccionar...</option>
                            </select>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="editarConceptoEstatus">
                            <label class="form-check-label" for="editarConceptoEstatus">Activo</label>
                        </div>
                        <input type="hidden" id="editarConceptoId">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="actualizarConcepto()">Actualizar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Editar Unidad -->
    <div class="modal fade" id="modalEditarUnidad" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Unidad</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formEditarUnidad">
                        <div class="mb-3">
                            <label for="editarUnidadNombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="editarUnidadNombre" required>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="editarUnidadEstatus">
                            <label class="form-check-label" for="editarUnidadEstatus">Activo</label>
                        </div>
                        <input type="hidden" id="editarUnidadId">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="actualizarUnidad()">Actualizar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
    
<script>
    // Cargar datos al abrir la página
    document.addEventListener('DOMContentLoaded', function() {
        cargarGerencias();
        cargarDepartamentos();
        cargarCategorias();
        cargarConceptos();
        cargarUnidades();
        
        // Configurar evento para cargar gerencias en la modal de nuevo departamento
        const modalDepartamento = document.getElementById('modalDepartamento');
        if (modalDepartamento) {
            modalDepartamento.addEventListener('show.bs.modal', function() {
                cargarGerenciasParaSelect('departamentoGerencia');
            });
        }
        
        // Configurar evento para cargar categorías en la modal de nuevo concepto
        const modalConcepto = document.getElementById('modalConcepto');
        if (modalConcepto) {
            modalConcepto.addEventListener('show.bs.modal', function() {
                cargarCategoriasParaSelect('conceptoCategoria');
            });
        }
    });
</script>
</body>
</html>