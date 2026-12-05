<?php

declare(strict_types=1);

namespace RoleWarden\Access;

use CodeIgniter\Commands\Utilities\Routes\FilterCollector;
use CodeIgniter\Commands\Utilities\Routes\SampleURIGenerator;
use CodeIgniter\Router\DefinedRouteCollector;
use CodeIgniter\Router\RouteCollection;
use Throwable;

/**
 * The application's defined routes, read from CodeIgniter's own route
 * collection and filter configuration (the sources of `php spark routes`),
 * each with the permission that protects it: service('rwRoutes').
 *
 * A route is "protected" when a permission or group filter runs before it
 * (RoleWarden's can:, Shield's permission: and group:), "login" when only a
 * sign-in filter does (Shield's session, tokens, chain, jwt, hmac), "open"
 * otherwise. Filters are found as the router would find them: from the route,
 * its group, and Config\Filters (globals, methods, filters by pattern).
 *
 * Routes reached through auto routing are not listed: autoRouting() says
 * whether it is on, because then the list cannot be complete.
 */
class RouteList
{
    public const STATUSES = ['protected', 'login', 'open'];

    /** Filter classes that check a permission or a group, with the kind of their arguments. */
    private const PERMISSION_FILTERS = [
        'RoleWarden\Filters\PermissionFilter' => 'permission',
        'CodeIgniter\Shield\Filters\PermissionFilter' => 'permission',
        'CodeIgniter\Shield\Filters\GroupFilter' => 'group',
    ];

    /** Filter classes that only require someone signed in. */
    private const AUTH_FILTERS = [
        'CodeIgniter\Shield\Filters\SessionAuth',
        'CodeIgniter\Shield\Filters\TokenAuth',
        'CodeIgniter\Shield\Filters\ChainAuth',
        'CodeIgniter\Shield\Filters\JWTAuth',
        'CodeIgniter\Shield\Filters\HmacAuth',
    ];

    /** @var list<array<string, mixed>>|null */
    private ?array $routes = null;

    /**
     * Every defined route, sorted by path then method: method, path, name
     * (null when the route has none), handler, filters (the "before" filters
     * as written, e.g. "can:tickets.view"), permissions, groups, origin
     * ('app' or the namespace of the module that declares the handler) and
     * status (see STATUSES).
     *
     * @return list<array{method: string, path: string, name: ?string, handler: string, filters: list<string>, permissions: list<string>, groups: list<string>, origin: string, status: string}>
     */
    public function all(): array
    {
        if ($this->routes !== null) {
            return $this->routes;
        }

        $collection = service('routes');
        assert($collection instanceof RouteCollection);
        $collection->loadRoutes();
        // Finding the filters builds a router, which sets the collection's verb: put it back afterwards.
        $verb = $collection->getHTTPVerb();
        $aliases = config('Filters')->aliases;
        $samples = new SampleURIGenerator();
        $finder = new FilterCollector();
        $namespaces = $this->namespaces();
        $rows = [];

        try {
            foreach ((new DefinedRouteCollector($collection))->collect() as $route) {
                $method = strtoupper($route['method']);

                try {
                    $filters = $method === 'CLI' ? [] : $finder->get($method, $samples->get($route['route']))['before'];
                } catch (Throwable) {
                    $filters = ['<unknown>'];
                }

                $rows[] = [
                    'method' => $method,
                    'path' => $route['route'],
                    'name' => $route['name'] !== $route['route'] ? $route['name'] : null,
                    'handler' => ltrim($route['handler'], '\\'),
                    'origin' => self::origin($route['handler'], $namespaces),
                ] + self::classify($filters, $aliases);
            }
        } finally {
            $collection->setHTTPVerb($verb);
        }

        usort($rows, static fn (array $a, array $b): int => [$a['path'], $a['method']] <=> [$b['path'], $b['method']]);

        return $this->routes = $rows;
    }

    /** Whether auto routing is on: then routes it exposes are not in all(). */
    public function autoRouting(): bool
    {
        return service('routes')->shouldAutoRoute();
    }

    /**
     * Filters, permissions, groups and status of a route from its "before"
     * filters as CodeIgniter lists them ("alias" or "alias:arg1,arg2", or a
     * class name). An alias may stand for a class or a list of classes.
     *
     * @param list<string>                                $filters
     * @param array<string, class-string|list<class-string>> $aliases
     *
     * @return array{filters: list<string>, permissions: list<string>, groups: list<string>, status: string}
     */
    public static function classify(array $filters, array $aliases): array
    {
        $permissions = [];
        $groups = [];
        $signIn = false;
        $checks = false;

        foreach ($filters as $filter) {
            [$name, $args] = array_pad(explode(':', $filter, 2), 2, '');
            $classes = $aliases[$name] ?? $name;

            foreach ((array) $classes as $class) {
                $class = ltrim((string) $class, '\\');
                $kind = self::kind($class, self::PERMISSION_FILTERS);

                if ($kind !== null) {
                    $checks = true;
                    $values = array_values(array_filter(array_map('trim', explode(',', $args)), static fn (string $v): bool => $v !== ''));

                    if ($kind === 'group') {
                        array_push($groups, ...$values);
                    } else {
                        array_push($permissions, ...$values);
                    }
                } elseif (self::kind($class, array_fill_keys(self::AUTH_FILTERS, true)) !== null) {
                    $signIn = true;
                }
            }
        }

        return [
            'filters' => array_values($filters),
            'permissions' => array_values(array_unique($permissions)),
            'groups' => array_values(array_unique($groups)),
            'status' => $checks ? 'protected' : ($signIn ? 'login' : 'open'),
        ];
    }

    /**
     * @param array<string, mixed> $known class => value
     */
    private static function kind(string $class, array $known): mixed
    {
        if (isset($known[$class])) {
            return $known[$class];
        }

        // A host filter extending one of them (e.g. its own SessionAuth) counts the same.
        if (class_exists($class)) {
            foreach ($known as $parent => $value) {
                if (is_subclass_of($class, $parent)) {
                    return $value;
                }
            }
        }

        return null;
    }

    /**
     * 'app' for the application's own handlers, closures and views; otherwise
     * the longest registered namespace the handler belongs to.
     *
     * @param list<string> $namespaces
     */
    private static function origin(string $handler, array $namespaces): string
    {
        $handler = ltrim($handler, '\\');

        if (str_starts_with($handler, '(') || str_starts_with($handler, 'App\\')) {
            return 'app';
        }

        foreach ($namespaces as $namespace) {
            if (str_starts_with($handler, $namespace . '\\')) {
                return $namespace;
            }
        }

        return explode('\\', $handler)[0];
    }

    /** @return list<string> longest first */
    private function namespaces(): array
    {
        $names = array_keys(service('autoloader')->getNamespace());
        $names = array_values(array_filter($names, static fn ($n): bool => is_string($n) && ! in_array($n, ['App', 'Config', 'CodeIgniter'], true)));
        usort($names, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return $names;
    }
}
