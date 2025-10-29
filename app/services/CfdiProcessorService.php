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

        // Registrar namespaces para XPath
        $xml->registerXPathNamespace('cfdi', 'http://www.sat.gob.mx/cfd/4');
        $xml->registerXPathNamespace('tfd', 'http://www.sat.gob.mx/TimbreFiscalDigital');

        // Datos básicos del comprobante (sin namespace para atributos)
        $cfdiData['comprobante'] = [
            'version' => (string)$xml['Version'],
            'serie' => (string)$xml['Serie'],
            'folio' => (string)$xml['Folio'],
            'fecha' => (string)$xml['Fecha'],
            'subtotal' => (float)$xml['SubTotal'],
            'total' => (float)$xml['Total'],
            'moneda' => (string)$xml['Moneda'],
            'tipo_comprobante' => (string)$xml['TipoDeComprobante'],
            'metodo_pago' => (string)$xml['MetodoPago'],
            'lugar_expedicion' => (string)$xml['LugarExpedicion'],
        ];

        // Emisor usando XPath
        $emisor = $xml->xpath('//cfdi:Emisor');
        if (!empty($emisor)) {
            $emisor = $emisor[0];
            $cfdiData['emisor'] = [
                'rfc' => (string)$emisor['Rfc'],
                'nombre' => (string)$emisor['Nombre'],
                'regimen_fiscal' => (string)$emisor['RegimenFiscal'],
            ];
        }

        // Receptor usando XPath
        $receptor = $xml->xpath('//cfdi:Receptor');
        if (!empty($receptor)) {
            $receptor = $receptor[0];
            $cfdiData['receptor'] = [
                'rfc' => (string)$receptor['Rfc'],
                'nombre' => (string)$receptor['Nombre'],
                'uso_cfdi' => (string)$receptor['UsoCFDI'],
                'regimen_fiscal' => (string)$receptor['RegimenFiscalReceptor'],
                'domicilio_fiscal' => (string)$receptor['DomicilioFiscalReceptor'],
            ];
        }

        // Conceptos usando XPath
        $cfdiData['conceptos'] = [];
        $conceptos = $xml->xpath('//cfdi:Conceptos/cfdi:Concepto');
        
        foreach ($conceptos as $concepto) {
            $cfdiData['conceptos'][] = [
                'clave_prod_serv' => (string)$concepto['ClaveProdServ'],
                'descripcion' => (string)$concepto['Descripcion'],
                'cantidad' => (float)$concepto['Cantidad'],
                'valor_unitario' => (float)$concepto['ValorUnitario'],
                'importe' => (float)$concepto['Importe'],
                'no_identificacion' => (string)$concepto['NoIdentificacion'],
                'clave_unidad' => (string)$concepto['ClaveUnidad'],
            ];
        }

        // Timbre Fiscal Digital usando XPath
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