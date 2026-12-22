<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class OperatorPortalController extends Controller
{
    public function menu(): Response
    {
        return Inertia::render('operator/menu');
    }

    public function inputMesin(): Response
    {
        return Inertia::render('operator/input-mesin');
    }
}
