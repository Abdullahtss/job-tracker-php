<?php
declare(strict_types=1);

use App\Core\Response;
use App\Core\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router();
        $this->router->add('GET', '/api/jobs', fn() => Response::json(['list']));
        $this->router->add('PATCH', '/api/jobs/{id}', fn(int $id) => Response::json(['id' => $id]));
    }

    public function testPassesPathNumbersToTheAction(): void
    {
        $this->assertSame('{"id":42}', $this->router->dispatch('PATCH', '/api/jobs/42')->body);
    }

    public function testIgnoresQueryStringAndTrailingSlash(): void
    {
        $this->assertSame(200, $this->router->dispatch('GET', '/api/jobs/?status=saved')->status);
    }

    public function testUnknownPathIs404AndWrongMethodIs405(): void
    {
        $this->assertSame(404, $this->router->dispatch('GET', '/nope')->status);
        $this->assertSame(405, $this->router->dispatch('DELETE', '/api/jobs')->status);
    }

    public function testIdMustBeANumber(): void
    {
        $this->assertSame(404, $this->router->dispatch('PATCH', '/api/jobs/abc')->status);
    }
}
