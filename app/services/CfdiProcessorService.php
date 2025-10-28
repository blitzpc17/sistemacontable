<?php


namespace App\Services;

use SimpleXMLElement;
use DOMDocument;
use Illuminate\Support\Facades\Storage;

class CfdiProcessorService
{

    public function processCfdiFromFolder($folderPath)
    {
        if (!is_dir($folderPath)) {
            throw new \Exception("La carpeta no existe: {$folderPath}");
        }

        $results = [];
        $files = scandir($folderPath);

        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'xml') {
                $filePath = $folderPath . '/' . $file;
                
                try {
                    $cfdiData = $this->processCfdiFromFile($filePath);
                    $results[] = [
                        'file_name' => $file,
                        'file_path' => $filePath,
                        'success' => true,
                        'data' => $cfdiData
                    ];
                } catch (\Exception $e) {

 logger()->error("Error extrayendo datos CFDI", [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

                    $results[] = [
                        'file_name' => $file,
                        'file_path' => $filePath,
                        'success' => false,
                        'error' => $e->getMessage()
                    ];
                }
            }
        }

        return $results;
    }

    public function getFolderXmlFiles($folderPath)
    {
        if (!is_dir($folderPath)) {
            throw new \Exception("La carpeta no existe: {$folderPath}");
        }

        $xmlFiles = [];
        $files = scandir($folderPath);

        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'xml') {
                $xmlFiles[] = [
                    'name' => $file,
                    'path' => $folderPath . '/' . $file,
                    'size' => filesize($folderPath . '/' . $file)
                ];
            }
        }

        return $xmlFiles;
    }

    public function processCfdiFromFile($filePath)
    {
        if (!file_exists($filePath)) {
            throw new \Exception("Archivo no encontrado: {$filePath}");
        }

        $xmlContent = file_get_contents($filePath);
        return $this->processCfdiFromString($xmlContent);
    }

    public function processCfdiFromString($xmlString)
    {
        // Limpiar el BOM si está presente
        $xmlString = $this->removeBom($xmlString);
        
        // Convertir a objeto SimpleXML
        $xmlObject = simplexml_load_string($xmlString);
        
        if ($xmlObject === false) {
            throw new \Exception("Error al parsear el XML");
        }

        // Registrar namespaces
        $xmlObject->registerXPathNamespace('cfdi', 'http://www.sat.gob.mx/cfd/4');
        $xmlObject->registerXPathNamespace('nomina12', 'http://www.sat.gob.mx/nomina12');
        $xmlObject->registerXPathNamespace('tfd', 'http://www.sat.gob.mx/TimbreFiscalDigital');

        return $this->extractCfdiData($xmlObject);
    }

    private function removeBom($string)
    {
        $bom = pack('H*', 'EFBBBF');
        return preg_replace("/^{$bom}/", '', $string);
    }

    private function extractCfdiData(SimpleXMLElement $xml)
    {
        $cfdiData = [];

        // Datos básicos del comprobante
        $cfdiData['comprobante'] = [
            'version' => (string)$xml['Version'],
            'serie' => (string)$xml['Serie'],
            'folio' => (string)$xml['Folio'],
            'fecha' => (string)$xml['Fecha'],
            'subtotal' => (float)$xml['SubTotal'],
            'descuento' => isset($xml['Descuento']) ? (float)$xml['Descuento'] : 0,
            'total' => (float)$xml['Total'],
            'moneda' => (string)$xml['Moneda'],
            'tipo_comprobante' => (string)$xml['TipoDeComprobante'],
            'metodo_pago' => (string)$xml['MetodoPago'],
            'lugar_expedicion' => (string)$xml['LugarExpedicion'],
        ];

        // Emisor
        $cfdiData['emisor'] = [
            'rfc' => (string)$xml->Emisor['Rfc'],
            'nombre' => (string)$xml->Emisor['Nombre'],
            'regimen_fiscal' => (string)$xml->Emisor['RegimenFiscal'],
        ];

        // Receptor
        $cfdiData['receptor'] = [
            'rfc' => (string)$xml->Receptor['Rfc'],
            'nombre' => (string)$xml->Receptor['Nombre'],
            'uso_cfdi' => (string)$xml->Receptor['UsoCFDI'],
            'regimen_fiscal' => (string)$xml->Receptor['RegimenFiscalReceptor'],
            'domicilio_fiscal' => (string)$xml->Receptor['DomicilioFiscalReceptor'],
        ];

        // Conceptos
        
        $cfdiData['conceptos'] = [];

      //  dd($xml->Conceptos);
        foreach ($xml->Conceptos/*->Concepto*/ as $concepto) {
            $cfdiData['conceptos'][] = [
                'clave_prod_serv' => (string)$concepto['ClaveProdServ'],
                'descripcion' => (string)$concepto['Descripcion'],
                'cantidad' => (float)$concepto['Cantidad'],
                'valor_unitario' => (float)$concepto['ValorUnitario'],
                'importe' => (float)$concepto['Importe'],
                'descuento' => isset($concepto['Descuento']) ? (float)$concepto['Descuento'] : 0,
            ];
        }
        
        // Complementos (Nómina)
        $nomina = $xml->xpath('//nomina12:Nomina');
        if (!empty($nomina)) {
            $nomina = $nomina[0];
            $cfdiData['nomina'] = [
                'fecha_inicial_pago' => (string)$nomina['FechaInicialPago'],
                'fecha_final_pago' => (string)$nomina['FechaFinalPago'],
                'num_dias_pagados' => (float)$nomina['NumDiasPagados'],
                'total_percepciones' => (float)$nomina['TotalPercepciones'],
                'total_deducciones' => (float)$nomina['TotalDeducciones'],
            ];

            // Percepciones
            $cfdiData['nomina']['percepciones'] = [];
            foreach ($nomina->Percepciones->Percepcion as $percepcion) {
                $cfdiData['nomina']['percepciones'][] = [
                    'clave' => (string)$percepcion['Clave'],
                    'concepto' => (string)$percepcion['Concepto'],
                    'importe_gravado' => (float)$percepcion['ImporteGravado'],
                    'importe_exento' => (float)$percepcion['ImporteExento'],
                ];
            }

            // Deducciones
            $cfdiData['nomina']['deducciones'] = [];
            foreach ($nomina->Deducciones->Deduccion as $deduccion) {
                $cfdiData['nomina']['deducciones'][] = [
                    'clave' => (string)$deduccion['Clave'],
                    'concepto' => (string)$deduccion['Concepto'],
                    'importe' => (float)$deduccion['Importe'],
                ];
            }
        }

        // Timbre Fiscal Digital
        $tfd = $xml->xpath('//tfd:TimbreFiscalDigital');
        if (!empty($tfd)) {
            $tfd = $tfd[0];
            $cfdiData['timbre_fiscal'] = [
                'uuid' => (string)$tfd['UUID'],
                'fecha_timbrado' => (string)$tfd['FechaTimbrado'],
                'sello_cfd' => (string)$tfd['SelloCFD'],
                'no_certificado_sat' => (string)$tfd['NoCertificadoSAT'],
                'sello_sat' => (string)$tfd['SelloSAT'],
            ];
        }

        return $cfdiData;
    }
}