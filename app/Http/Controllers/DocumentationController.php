<?php

namespace App\Http\Controllers;

use App\Support\DocumentationData;
use Inertia\Inertia;
use Inertia\Response;

class DocumentationController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Documentation/Index', [
            'sections' => DocumentationData::sections(),
        ]);
    }
}
