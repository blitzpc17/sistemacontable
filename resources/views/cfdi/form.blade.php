<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Procesador de CFDI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .container { max-width: 800px; }
        .card { margin-top: 20px; }
        .folder-icon { font-size: 4rem; color: #6c757d; }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h2 class="mb-0">Procesador de CFDI</h2>
            </div>
            <div class="card-body">
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                <div class="text-center mb-4">
                    <div class="folder-icon">📁</div>
                    <h4>Selecciona una carpeta para procesar archivos XML</h4>
                </div>

                <form action="{{ route('cfdi.process.folder') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="folder_path" class="form-label">Ruta de la carpeta:</label>
                        <input type="text" class="form-control" id="folder_path" name="folder_path" 
                               placeholder="Ej: C:\Users\Usuario\Documents\CFDI o /home/usuario/cfdi" 
                               value="{{ old('folder_path') }}" required>
                        <div class="form-text">
                            Ingresa la ruta completa de la carpeta que contiene los archivos XML
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            📂 Procesar Archivos XML
                        </button>
                    </div>
                </form>

                <div class="mt-4">
                    <h5>Ejemplos de rutas:</h5>
                    <ul>
                        <li><strong>Windows:</strong> C:\Users\TuUsuario\Documents\CFDI</li>
                        <li><strong>Linux/Mac:</strong> /home/tuusuario/documentos/cfdi</li>
                        <li><strong>Proyecto Laravel:</strong> {{ base_path('storage/cfdi') }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>