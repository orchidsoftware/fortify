<?php

namespace Orchid\Fortify\Tests;

use Illuminate\Foundation\Auth\User;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Features;
use Orchestra\Testbench\TestCase;
use Orchid\Alert\Toast;
use Orchid\Fortify\TwoFactorScreenAuthenticatable;

class TwoFactorScreenTest extends TestCase
{
    use TwoFactorScreenAuthenticatable;

    public function testCommandsFollowFeatureAndEnrollmentState(): void
    {
        $user = new User();
        $this->actingAs($user);
        config(['fortify.features' => []]);
        $this->assertFalse($this->twoFactorCommandBar()->isSee());

        config(['fortify.features' => [Features::twoFactorAuthentication()]]);
        $menu = $this->twoFactorCommandBar();
        $this->assertTrue($menu->isSee());
        [$codes, $enable, $regenerate, $disable] = $menu->get('list');
        $this->assertTrue($enable->isSee());
        $this->assertSame('enableTwoFactorAuth', $enable->get('method'));
        $this->assertFalse($codes->isSee());
        $this->assertFalse($regenerate->isSee());
        $this->assertFalse($disable->isSee());

        $user->forceFill(['two_factor_secret' => 'enrolled']);
        session(['two-factor-auth' => 'show']);
        [$codes, $enable, $regenerate, $disable] = $this->twoFactorCommandBar()->get('list');
        $this->assertFalse($enable->isSee());
        $this->assertTrue($regenerate->isSee());
        $this->assertSame('generateNewRecoveryCodes', $regenerate->get('method'));
        $this->assertTrue($disable->isSee());
        $this->assertSame('disableTwoFactorAuth', $disable->get('method'));
        $this->assertTrue($codes->isSee());
        $this->assertSame($this->twoFactorLayout()->getSlug(), $codes->get('modal'));
        $this->assertTrue($codes->get('open'));
    }

    public function testEnablingShowsRecoveryCodesAndFlashesStatus(): void
    {
        $user = new User();
        request()->setUserResolver(fn () => $user);
        $action = $this->createMock(EnableTwoFactorAuthentication::class);
        $action->expects($this->once())->method('__invoke')->with($this->identicalTo($user));

        $response = $this->enableTwoFactorAuth(request(), $action);

        $this->assertSame(url()->previous(), $response->getTargetUrl());
        $this->assertSame('show', session('two-factor-auth'));
        $this->assertSame('two-factor-authentication-enabled', session('status'));
        $this->assertSame('Two-factor authentication has been enabled.', session(Toast::SESSION_MESSAGE));
    }

    public function testRegeneratingShowsNewCodes(): void
    {
        $user = new User();
        request()->setUserResolver(fn () => $user);
        $action = $this->createMock(GenerateNewRecoveryCodes::class);
        $action->expects($this->once())->method('__invoke')->with($this->identicalTo($user));

        $response = $this->generateNewRecoveryCodes(request(), $action);

        $this->assertSame(url()->previous(), $response->getTargetUrl());
        $this->assertSame('show', session('two-factor-auth'));
        $this->assertSame('Recovery codes have been updated.', session(Toast::SESSION_MESSAGE));
    }

    public function testDisablingNotifiesTheCurrentUser(): void
    {
        $user = new User();
        request()->setUserResolver(fn () => $user);
        $action = $this->createMock(DisableTwoFactorAuthentication::class);
        $action->expects($this->once())->method('__invoke')->with($this->identicalTo($user));

        $this->disableTwoFactorAuth(request(), $action);

        $this->assertSame('Two-factor authentication has been disabled.', session(Toast::SESSION_MESSAGE));
    }
}
