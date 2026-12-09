<?php

namespace Tests\Unit;

use App\Http\Middleware\AdminMiddleware;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Calls the middleware directly with a fake request. Extends the Laravel
 * TestCase only because abort() needs the app container; no database or routes.
 */
class AdminMiddlewareTest extends TestCase
{
    private function handle(?User $user): Response
    {
        $request = Request::create('/admin/dashboard');
        $request->setUserResolver(fn () => $user);

        return (new AdminMiddleware)->handle($request, fn () => new Response('passed'));
    }

    public function test_admin_is_let_through(): void
    {
        $response = $this->handle((new User)->forceFill(['role' => 'admin']));

        $this->assertSame('passed', $response->getContent());
    }

    public function test_normal_user_gets_403(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Access denied. Admins only.');

        $this->handle((new User)->forceFill(['role' => 'user']));
    }

    public function test_guest_gets_403(): void
    {
        try {
            $this->handle(null);
            $this->fail('Expected a 403.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }
}
