<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\CfdiProcessorService;
use Illuminate\Support\Facades\Storage;

use Illuminate\Support\Str;
use ZipArchive;
use RarArchive;

class CfdiController extends Controller
{
    protected $cfdiProcessor;

    public function __construct(CfdiProcessorService $cfdiProcessor)
    {
        $this->cfdiProcessor = $cfdiProcessor;
    }

    // Mostrar el formulario
    public function showForm()
    {
        return view('cfdi.form');
    }

    // Procesar carpeta
    public function processFolder(Request $request)
    {

        
        $request->validate([
            'compressed_file' => 'required|file|mimes:zip,rar|max:10240', // 10MB máximo
        ]);     

     /*   $request->validate([
            'folder_path' => 'required|string'
        ]);*/

        try {


            $file = $request->file('compressed_file');
            //dd($file);
            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();
            
            // Crear nombre único para la carpeta de destino
            $folderName = Str::slug($originalName) . '_' . uniqid();
            $extractPath = storage_path('app/public/extracted/' . $folderName);
            
            // Crear directorio si no existe
            if (!file_exists($extractPath)) {
                mkdir($extractPath, 0755, true);
            }

            // Guardar archivo temporalmente
            $tempPath = $file->storeAs('temp', $folderName . '.' . $extension);

            // Descomprimir según la extensión
            if ($extension === 'zip') {
                $success = $this->extractZip(storage_path('app/' . $tempPath), $extractPath);
            } elseif ($extension === 'rar') {
                $success = $this->extractRar(storage_path('app/' . $tempPath), $extractPath);
            } else {
                throw new \Exception('Formato de archivo no soportado');
            }

            if (!$success) {
                throw new \Exception('Error al descomprimir el archivo');
            }

            // Eliminar archivo temporal
            Storage::delete($tempPath);

            // Obtener lista de archivos extraídos
            $extractedFiles = $this->getExtractedFiles($extractPath);

            $folderPath = 'extracted/' . $folderName;

            if(count($extractedFiles)>0){
                $prePAth =$extractedFiles[0]["path"];
                $prePAth =  str_replace('\\', '/', $prePAth);
                $prePAth = explode("/",$prePAth);
                //dd( $prePAth[count($prePAth)-2]);
                $folderPath .="/".   $prePAth[count($prePAth)-2];
            }


        //   dd($folderPath);

            
            // Verificar si la carpeta existe
        /*    if (!is_dir($folderPath)) {
                return back()->with('error', 'La carpeta no existe: ' . $folderPath);
            }*/

            $results = $this->cfdiProcessor->processCfdiFromFolder($folderPath);
            
            return view('cfdi.results', [
                'results' => $results,
                'folderPath' => $folderPath,
                'totalFiles' => count($results),
                'successfulFiles' => count(array_filter($results, function($item) {
                    return $item['success'];
                }))
            ]);
            
        } catch (\Exception $e) {
            dd($e);
            Log::error($e);
            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }


    private function extractZip($zipPath, $extractPath)
    {
        $zip = new ZipArchive();
        
        if ($zip->open($zipPath) === TRUE) {
            $zip->extractTo($extractPath);
            $zip->close();
            return true;
        }
        
        return false;
    }

    private function extractRar($rarPath, $extractPath)
    {
        // Verificar si la extensión RAR está disponible
        if (!class_exists('RarArchive')) {
            throw new \Exception('La extensión RAR no está disponible en este servidor');
        }

        $rar = RarArchive::open($rarPath);
        
        if ($rar === FALSE) {
            return false;
        }

        $entries = $rar->getEntries();
        
        if ($entries === FALSE) {
            $rar->close();
            return false;
        }

        foreach ($entries as $entry) {
            if ($entry->isDirectory()) {
                continue;
            }
            
            $entry->extract($extractPath);
        }

        $rar->close();
        return true;
    }

    private function getExtractedFiles($path)
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $relativePath = str_replace($path . '/', '', $file->getPathname());
                $files[] = [
                    'name' => $file->getFilename(),
                    'path' => $relativePath,
                    'size' => $this->formatBytes($file->getSize()),
                    'extension' => $file->getExtension()
                ];
            }
        }

        return $files;
    }

    private function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    private function deleteDirectory($dir)
    {
        if (!file_exists($dir)) {
            return true;
        }

        if (!is_dir($dir)) {
            return unlink($dir);
        }

        foreach (scandir($dir) as $item) {
            if ($item == '.' || $item == '..') {
                continue;
            }

            if (!$this->deleteDirectory($dir . DIRECTORY_SEPARATOR . $item)) {
                return false;
            }
        }

        return rmdir($dir);
    }

    public function listExtractedFiles($folder)
    {
        $extractPath = storage_path('app/public/extracted/' . $folder);
        
        if (!file_exists($extractPath)) {
            return response()->json(['error' => 'Carpeta no encontrada'], 404);
        }

        $files = $this->getExtractedFiles($extractPath);

        return response()->json([
            'folder' => $folder,
            'files' => $files
        ]);
    }

    // Procesar archivo individual (para mostrar detalles)
    public function showFileDetails(Request $request)
    {
        try {
            $decodedFilePath = urldecode($request->filePath);
            $cfdiData = $this->cfdiProcessor->processCfdiFromFile($decodedFilePath);
            
            return view('cfdi.details', [
                'cfdiData' => $cfdiData,
                'fileName' => basename($decodedFilePath)
            ]);
            
        } catch (\Exception $e) {
            return back()->with('error', 'Error al procesar el archivo: ' . $e->getMessage());
        }
    }


    public function processFromFile(Request $request)
    {
        $request->validate([
            'xml_file' => 'required|file|mimes:xml|max:1024'
        ]);

        try {
            $file = $request->file('xml_file');
            $filePath = $file->getRealPath();
            
            $cfdiData = $this->cfdiProcessor->processCfdiFromFile($filePath);
            
            return response()->json([
                'success' => true,
                'data' => $cfdiData
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function processFromContent(Request $request)
    {
        $request->validate([
            'xml_content' => 'required|string'
        ]);

        try {
            $cfdiData = $this->cfdiProcessor->processCfdiFromString($request->xml_content);
            
            return response()->json([
                'success' => true,
                'data' => $cfdiData
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function processMultipleFiles(Request $request)
    {
        $request->validate([
            'xml_files' => 'required|array',
            'xml_files.*' => 'file|mimes:xml|max:1024'
        ]);

        $results = [];

        foreach ($request->file('xml_files') as $file) {
            try {
                $filePath = $file->getRealPath();
                $cfdiData = $this->cfdiProcessor->processCfdiFromFile($filePath);
                $results[] = [
                    'file_name' => $file->getClientOriginalName(),
                    'success' => true,
                    'data' => $cfdiData
                ];
            } catch (\Exception $e) {
                $results[] = [
                    'file_name' => $file->getClientOriginalName(),
                    'success' => false,
                    'error' => $e->getMessage()
                ];
            }
        }

        return response()->json($results);
    }
}
