<?php

namespace Orchid\Fortify\Tests;

use Illuminate\Support\Facades\File;
use Laravel\Fortify\Contracts\ConfirmPasswordViewResponse;
use Laravel\Fortify\Contracts\LoginViewResponse;
use Laravel\Fortify\Contracts\RegisterViewResponse;
use Laravel\Fortify\Contracts\RequestPasswordResetLinkViewResponse;
use Laravel\Fortify\Contracts\ResetPasswordViewResponse;
use Laravel\Fortify\Contracts\TwoFactorChallengeViewResponse;
use Laravel\Fortify\Contracts\VerifyEmailViewResponse;
use Orchestra\Testbench\TestCase;
use Orchid\Fortify\AuthServiceProvider;
use PHPUnit\Framework\Attributes\TestWith;

class AuthViewTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [AuthServiceProvider::class];
    }

    #[TestWith([LoginViewResponse::class, 'login'])]
    #[TestWith([RegisterViewResponse::class, 'register'])]
    #[TestWith([RequestPasswordResetLinkViewResponse::class, 'forgot-password'])]
    #[TestWith([ResetPasswordViewResponse::class, 'reset-password'])]
    #[TestWith([VerifyEmailViewResponse::class, 'verify-email'])]
    #[TestWith([TwoFactorChallengeViewResponse::class, 'two-factor-challenge'])]
    #[TestWith([ConfirmPasswordViewResponse::class, 'confirm-password'])]
    public function testApplicationViewTakesPrecedenceOverOrchid(string $contract, string $name): void
    {
        $base = sys_get_temp_dir().'/orchid-fortify-'.bin2hex(random_bytes(8));
        $this->app->setBasePath($base);
        $response = app($contract);

        try {
            $this->assertSame("orchid-fortify::auth.$name", $response->toResponse(request())->name());

            File::ensureDirectoryExists(resource_path('views/auth'));
            File::put(resource_path("views/auth/$name.blade.php"), 'Custom view');
            view()->addLocation(resource_path('views'));

            $this->assertSame("auth.$name", $response->toResponse(request())->name());
        } finally {
            File::deleteDirectory($base);
        }
    }
}
