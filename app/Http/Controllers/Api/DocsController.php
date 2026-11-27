<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class DocsController extends Controller
{
    /**
     * Serve the OpenAPI specification as JSON.
     */
    public function __invoke(): Response
    {
        $path = base_path('docs/openapi.json');

        abort_unless(is_file($path), 404, 'OpenAPI specification not found.');

        return response(
            (string) file_get_contents($path),
            Response::HTTP_OK,
            ['Content-Type' => 'application/json']
        );
    }
}
