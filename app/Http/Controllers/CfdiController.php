<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\CfdiProcessorService;
use Illuminate\Support\Facades\Storage;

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
            'folder_path' => 'required|string'
        ]);

        try {
            $folderPath = $request->folder_path;
            
            // Verificar si la carpeta existe
            if (!is_dir($folderPath)) {
                return back()->with('error', 'La carpeta no existe: ' . $folderPath);
            }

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
            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    // Procesar archivo individual (para mostrar detalles)
    public function showFileDetails($filePath)
    {
        dd($filePath);
        try {
            $decodedFilePath = urldecode($filePath);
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
