<?php

use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

uses(TestCase::class);

it('documente chaque méthode et URL des routes api.v1', function () {
    $documentation = file_get_contents(base_path('docs/api.md'));

    expect($documentation)->not->toBeFalse();

    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RouteDefinition $route): bool => str_starts_with((string) $route->getName(), 'api.v1.'))
        ->flatMap(function (RouteDefinition $route): array {
            $uri = '/'.ltrim($route->uri(), '/');

            return collect($route->methods())
                ->reject(fn (string $method): bool => $method === 'HEAD')
                ->map(fn (string $method): string => "{$method} {$uri}")
                ->all();
        });

    expect($routes)->not->toBeEmpty();

    foreach ($routes as $route) {
        expect($documentation)->toContain($route);
    }
});
