<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SystemController extends Controller
{
    public function ping()
    {
        return response()->json(['message' => 'pong', 'status' => 'ok']);
    }
}
