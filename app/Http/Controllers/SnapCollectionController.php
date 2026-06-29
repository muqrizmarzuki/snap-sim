<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class SnapCollectionController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(config('snap_collections'));
    }
}
