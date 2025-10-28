<?php

use Illuminate\Support\Facades\Route;


use App\Http\Controllers\CfdiController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('cfdi')->group(function () {
    Route::post('/process-file', [CfdiController::class, 'processFromFile']);
    Route::post('/process-content', [CfdiController::class, 'processFromContent']);
    Route::post('/process-multiple', [CfdiController::class, 'processMultipleFiles']);


      Route::get('/', [CfdiController::class, 'showForm'])->name('cfdi.form');
    Route::post('/process-folder', [CfdiController::class, 'processFolder'])->name('cfdi.process.folder');
    Route::get('/file-details/{filePath}', [CfdiController::class, 'showFileDetails'])->name('cfdi.file.details');


      // Mantener las rutas API si las necesitas
    Route::prefix('api')->group(function () {
        Route::post('/process-file', [CfdiController::class, 'processFromFile']);
        Route::post('/process-content', [CfdiController::class, 'processFromContent']);
        Route::post('/process-multiple', [CfdiController::class, 'processMultipleFiles']);
    });


});
