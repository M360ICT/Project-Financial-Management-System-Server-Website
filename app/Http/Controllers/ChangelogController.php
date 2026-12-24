<?php

namespace App\Http\Controllers;

use App\Support\ChangelogData;
use Inertia\Inertia;
use Inertia\Response;

class ChangelogController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Changelog/Index', [
            'changelog' => ChangelogData::payload(),
        ]);
    }
}
