<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 - School Platform
|--------------------------------------------------------------------------
| Déclarer ici les routes par module.
| Enregistrer ce fichier dans bootstrap/app.php via withRouting()
| ou l'inclure depuis routes/api.php selon la version de Laravel.
*/

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Ajouter les routes des modules ici.
});
