<?php

namespace Orchid\Fortify\Tests;

use Laravel\Fortify\Contracts\LoginViewResponse;
use Orchestra\Testbench\TestCase;
use Orchid\Fortify\AuthServiceProvider;

class LoginViewTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [AuthServiceProvider::class];
    }

    public function testLoginUsesOrchidView(): void
    {
        $view = app(LoginViewResponse::class)->toResponse(request());

        $this->assertSame('orchid-fortify::auth.login', $view->name());
    }
}
