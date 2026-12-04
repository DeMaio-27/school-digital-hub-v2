<?php

declare(strict_types=1);

use App\Http\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function testDispatchesRegisteredGetRoute(): void
    {
        $router = new Router();
        $called = false;
        $router->get('dashboard', static function () use (&$called): void {
            $called = true;
        });

        self::assertTrue($router->dispatch('GET', 'dashboard'));
        self::assertTrue($called);
    }

    public function testRoutesAreScopedByHttpMethod(): void
    {
        $router = new Router();
        $called = false;
        $router->post('save', static function () use (&$called): void {
            $called = true;
        });

        self::assertFalse($router->dispatch('GET', 'save'));
        self::assertTrue($router->dispatch('POST', 'save'));
        self::assertTrue($called);
    }

    public function testUnknownRouteReturnsFalse(): void
    {
        self::assertFalse((new Router())->dispatch('GET', 'missing'));
    }

    public function testDuplicateRouteKeyIsRejected(): void
    {
        $router = new Router();
        $handler = static function (): void {};
        $router->get('home', $handler);

        $this->expectException(InvalidArgumentException::class);
        $router->get('home', $handler);
    }
}
