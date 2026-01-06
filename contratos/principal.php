<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Contratos</title>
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
                        <a class="nav-link" href="catalogos.html">📁 Catálogos</a>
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

    <div class="container mt-5">
        <div class="row">
            <div class="col-md-12 text-center">
                <h1 class="display-4">Bienvenido al Sistema de Gestión de Contratos</h1>
                <p class="lead">Gestiona contratos, catálogos y ejercicios financieros</p>
            </div>
        </div>

        <div class="row mt-5">
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">📁 Catálogos</h5>
                        <p class="card-text">Administra gerencias, departamentos, categorías, conceptos y unidades</p>
                        <a href="catalogos.html" class="btn btn-primary">Ir a Catálogos</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">📄 Contratos</h5>
                        <p class="card-text">Registra y gestiona contratos</p>
                        <a href="contratos.html" class="btn btn-success">Ir a Contratos</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">💰 Ejercido</h5>
                        <p class="card-text">Registra ejercicios financieros de contratos</p>
                        <a href="ejercido.html" class="btn btn-warning">Ir a Ejercido</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">📊 Reportes</h5>
                        <p class="card-text">Visualiza gráficas y reportes</p>
                        <a href="reportes.html" class="btn btn-info">Ir a Reportes</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
</body>
</html>