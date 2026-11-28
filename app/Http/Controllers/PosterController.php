<?php

namespace App\Http\Controllers;

use App\Services\Poster\PosterGenerator;
use Illuminate\Http\Response;

/**
 * The live poster page (the same HTML that `poster:generate` renders to an image).
 */
class PosterController extends Controller
{
    public function __invoke(PosterGenerator $generator): Response
    {
        return response($generator->html())
            ->header('X-Robots-Tag', 'noindex')
            ->header('Cache-Control', 'public, max-age=300');
    }
}
