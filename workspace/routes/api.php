<?php
use App\Http\Controllers\AssignmentController;
use Illuminate\Support\Facades\Route;

Route::get('/tasks/{taskId}', [AssignmentController::class, 'show']);
Route::post('/tasks/{taskId}/claim', [AssignmentController::class, 'claim']);
