<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultados CFDI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .table-responsive { max-height: 600px; }
        .success-badge { background-color: #d1e7dd; color: #0f5132; }
        .error-badge { background-color: #f8d7da; color: #721c24; }
        .details-link { text-decoration: none; }
        .summary-card { background-color: #f8f9fa; }
    </style>
</head>
<body>
    <div class="container-fluid mt-3">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2>Resultados del Procesamiento</h2>
                    <a href="{{ route('cfdi.form') }}" class="btn btn-outline-primary">← Volver</a>
                </div>

                <!-- Resumen -->
                <div class="card summary-card mb-4">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <h5>Carpeta:</h5>
                                <code>{{ $folderPath }}</code>
                            </div>
                            <div class="col-md-2">
                                <h5>Total archivos:</h5>
                                <span class="badge bg-primary">{{ $totalFiles }}</span>
                            </div>
                            <div class="col-md-3">
                                <h5>Procesados exitosamente:</h5>
                                <span class="badge bg-success">{{ $successfulFiles }}</span>
                            </div>
                            <div class="col-md-3">
                                <h5>Con errores:</h5>
                                <span class="badge bg-danger">{{ $totalFiles - $successfulFiles }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de resultados -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Archivos XML Procesados</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover mb-0">
                                <thead class="table-dark sticky-top">
                                    <tr>
                                        <th>Archivo</th>
                                        <th>UUID</th>
                                        <th>Emisor</th>
                                        <th>Receptor</th>
                                        <th>Fecha</th>
                                        <th>Total</th>
                                        <th>Tipo</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($results as $result)
                                        <tr>
                                            <td>
                                                <small class="text-muted">{{ $result['file_name'] }}</small>
                                            </td>
                                            <td>
                                                @if($result['success'])
                                                    <code class="small">{{ $result['data']['timbre_fiscal']['uuid'] ?? 'N/A' }}</code>
                                                @else
                                                    <span class="text-muted">N/A</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($result['success'])
                                                    <strong>{{ $result['data']['emisor']['rfc'] }}</strong><br>
                                                    <small class="text-muted">{{ Str::limit($result['data']['emisor']['nombre'], 20) }}</small>
                                                @else
                                                    <span class="text-muted">N/A</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($result['success'])
                                                    <strong>{{ $result['data']['receptor']['rfc'] }}</strong><br>
                                                    <small class="text-muted">{{ Str::limit($result['data']['receptor']['nombre'], 20) }}</small>
                                                @else
                                                    <span class="text-muted">N/A</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($result['success'])
                                                    {{ \Carbon\Carbon::parse($result['data']['comprobante']['fecha'])->format('d/m/Y') }}
                                                @else
                                                    <span class="text-muted">N/A</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($result['success'])
                                                    <strong>${{ number_format($result['data']['comprobante']['total'], 2) }}</strong>
                                                @else
                                                    <span class="text-muted">N/A</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($result['success'])
                                                    @php
                                                        $tipo = $result['data']['comprobante']['tipo_comprobante'];
                                                        $badgeClass = [
                                                            'I' => 'bg-info',
                                                            'E' => 'bg-warning',
                                                            'N' => 'bg-primary',
                                                            'P' => 'bg-secondary'
                                                        ][$tipo] ?? 'bg-secondary';
                                                    @endphp
                                                    <span class="badge {{ $badgeClass }}">
                                                        {{ $tipo }}
                                                    </span>
                                                @else
                                                    <span class="text-muted">N/A</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($result['success'])
                                                    <span class="badge success-badge">✓ Éxito</span>
                                                @else
                                                    <span class="badge error-badge">✗ Error</span>
                                                    <small class="d-block text-muted">{{ Str::limit($result['error'], 30) }}</small>
                                                @endif
                                            </td>
                                            <td>
                                                @if($result['success'])
                                                    <a href="{{ route('cfdi.file.details', ['filePath' => urlencode($result['file_path'])]) }}" 
                                                       class="btn btn-sm btn-outline-primary details-link" 
                                                       title="Ver detalles">
                                                        👁️ Detalles
                                                    </a>
                                                @else
                                                    <button class="btn btn-sm btn-outline-secondary" disabled>
                                                        👁️ Detalles
                                                    </button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                @if($totalFiles === 0)
                    <div class="alert alert-warning mt-3">
                        No se encontraron archivos XML en la carpeta especificada.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>