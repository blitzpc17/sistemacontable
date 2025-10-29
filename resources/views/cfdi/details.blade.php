<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles CFDI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2>Detalles del CFDI</h2>
            <div>
                <a href="javascript:history.back()" class="btn btn-outline-secondary">← Volver</a>
                <a href="{{ route('cfdi.form') }}" class="btn btn-outline-primary">Inicio</a>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Archivo: {{ $fileName }}</h5>
            </div>
        </div>

        <!-- Información General -->
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0">Información del Comprobante</h6>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <tr><td><strong>UUID:</strong></td><td>{{ $cfdiData['timbre_fiscal']['uuid'] ?? 'N/A' }}</td></tr>
                            <tr><td><strong>Fecha:</strong></td><td>{{ $cfdiData['comprobante']['fecha'] }}</td></tr>
                            <tr><td><strong>Serie/Folio:</strong></td><td>{{ $cfdiData['comprobante']['serie'] }}/{{ $cfdiData['comprobante']['folio'] }}</td></tr>
                            <tr><td><strong>Tipo:</strong></td><td>{{ $cfdiData['comprobante']['tipo_comprobante'] }}</td></tr>
                            <tr><td><strong>Moneda:</strong></td><td>{{ $cfdiData['comprobante']['moneda'] }}</td></tr>
                            <tr><td><strong>SubTotal:</strong></td><td>${{ number_format($cfdiData['comprobante']['subtotal'], 2) }}</td></tr>
                            <tr><td><strong>Total:</strong></td><td>${{ number_format($cfdiData['comprobante']['total'], 2) }}</td></tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h6 class="mb-0">Emisor y Receptor</h6>
                    </div>
                    <div class="card-body">
                        <h6>Emisor:</h6>
                        <table class="table table-sm">
                            <tr><td><strong>RFC:</strong></td><td>{{ $cfdiData['emisor']['rfc'] }}</td></tr>
                            <tr><td><strong>Nombre:</strong></td><td>{{ $cfdiData['emisor']['nombre'] }}</td></tr>
                            <tr><td><strong>Régimen:</strong></td><td>{{ $cfdiData['emisor']['regimen_fiscal'] }}</td></tr>
                        </table>

                        <h6>Receptor:</h6>
                        <table class="table table-sm">
                            <tr><td><strong>RFC:</strong></td><td>{{ $cfdiData['receptor']['rfc'] }}</td></tr>
                            <tr><td><strong>Nombre:</strong></td><td>{{ $cfdiData['receptor']['nombre'] }}</td></tr>
                            <tr><td><strong>Uso CFDI:</strong></td><td>{{ $cfdiData['receptor']['uso_cfdi'] }}</td></tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Conceptos -->
        <div class="card mt-4">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0">Conceptos</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Descripción</th>
                                <th>Cantidad</th>
                                <th>Valor Unitario</th>
                                <th>Importe</th>
                                <th>Descuento</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($cfdiData['conceptos'] as $concepto)
                                <tr>
                                    <td>{{ $concepto['descripcion'] }}</td>
                                    <td>{{ $concepto['cantidad'] }}</td>
                                    <td>${{ number_format($concepto['valor_unitario'], 2) }}</td>
                                    <td>${{ number_format($concepto['importe'], 2) }}</td>
                                    <td>${{ number_format($concepto['descuento']??0, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Nómina (si existe) -->
        @if(isset($cfdiData['nomina']))
        <div class="card mt-4">
            <div class="card-header bg-warning text-dark">
                <h6 class="mb-0">Información de Nómina</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Período:</h6>
                        <table class="table table-sm">
                            <tr><td><strong>Del:</strong></td><td>{{ $cfdiData['nomina']['fecha_inicial_pago'] }}</td></tr>
                            <tr><td><strong>Al:</strong></td><td>{{ $cfdiData['nomina']['fecha_final_pago'] }}</td></tr>
                            <tr><td><strong>Días pagados:</strong></td><td>{{ $cfdiData['nomina']['num_dias_pagados'] }}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6>Totales:</h6>
                        <table class="table table-sm">
                            <tr><td><strong>Percepciones:</strong></td><td>${{ number_format($cfdiData['nomina']['total_percepciones'], 2) }}</td></tr>
                            <tr><td><strong>Deducciones:</strong></td><td>${{ number_format($cfdiData['nomina']['total_deducciones'], 2) }}</td></tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>