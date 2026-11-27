<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class DocsController extends Controller
{
    private static ?string $contents = null;

    /**
     * Serve the OpenAPI specification as JSON.
     */
    public function __invoke(): Response
    {
        $path = base_path('docs/openapi.json');

        abort_unless(is_file($path), 404, 'OpenAPI specification not found.');

        self::$contents ??= (string) file_get_contents($path);

        return response(self::$contents, Response::HTTP_OK, [
            'Content-Type' => 'application/json',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }
}
