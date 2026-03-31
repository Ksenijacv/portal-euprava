<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes (SPA host)
|--------------------------------------------------------------------------
| U produkciji se React (Create React App) build kopira u public/ folder,
| pa Laravel servira index.html kao ulaznu tačku Single Page Application-a.
| Sve rute koje nisu /api/* i nemaju odgovarajući statički fajl vraćaju
| index.html kako bi React Router preuzeo klijentsko rutiranje.
*/

$spa = function () {
    $index = public_path('index.html');

    // Ako frontend još nije build-ovan (npr. čist backend dev), padni na welcome view.
    if (! is_file($index)) {
        return view('welcome');
    }

    return response(file_get_contents($index), 200, [
        'Content-Type' => 'text/html; charset=UTF-8',
    ]);
};

Route::get('/', $spa);

// Catch-all za klijentske rute (React Router). /api/* je obrađen u routes/api.php;
// ako neka /api ruta ne postoji, vraćamo JSON 404 umesto HTML-a.
Route::fallback(function (Request $request) use ($spa) {
    if ($request->is('api/*')) {
        return response()->json(['message' => 'Not Found.'], 404);
    }

    return $spa();
});
