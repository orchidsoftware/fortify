<?php

namespace Orchid\Fortify;

use Illuminate\Http\Request;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Features;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\DropDown;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Layouts\Modal;
use Orchid\Support\Facades\Layout;
use Orchid\Support\Facades\Toast;

trait TwoFactorScreenAuthenticatable
{
    /**
     * Modal identifier shared with the session flash key.
     */
    private const RECOVERY_MODAL = 'two-factor-auth';

    /**
     * Open the recovery codes on the next screen render.
     */
    private const SHOW_CODES = 'show';

    public function twoFactorCommandBar(): DropDown
    {
        $enabled = ! empty(auth()->user()->two_factor_secret);

        return DropDown::make('Two-Factor Auth')
            ->icon('screen-smartphone')
            ->canSee(Features::canManageTwoFactorAuthentication())
            ->list([
                ModalToggle::make('Show Recovery Codes')
                    ->icon('lock-open')
                    ->open(session(self::RECOVERY_MODAL) === self::SHOW_CODES)
                    ->modal(self::RECOVERY_MODAL)
                    ->canSee($enabled),

                Button::make('Enable Two-Factor')
                    ->icon('unlock')
                    ->canSee(! $enabled)
                    ->method('enableTwoFactorAuth')
                    ->confirm(__(
                        'When two factor authentication is enabled, you will be prompted for a secure, '.
                        'random token during authentication. You may retrieve this token from your '.
                        "phone's Google Authenticator application."
                    )),

                Button::make('Regenerate Recovery Codes')
                    ->icon('refresh')
                    ->canSee($enabled)
                    ->method('generateNewRecoveryCodes'),

                Button::make('Disable Two-Factor')
                    ->icon('lock-open')
                    ->canSee($enabled)
                    ->method('disableTwoFactorAuth'),
            ]);
    }

    public function twoFactorLayout(): Modal
    {
        return Layout::modal(
            self::RECOVERY_MODAL,
            Layout::view('orchid-fortify::profile.two-factor-authentication-form')
        )
            ->title(__('Two factor authentication'))
            ->staticBackdrop()
            ->withoutApplyButton();
    }

    /**
     * Disable two-factor authentication for the given user.
     */
    public function disableTwoFactorAuth(
        Request $request,
        DisableTwoFactorAuthentication $disableTwoFactorAuthentication
    ): void {
        $disableTwoFactorAuthentication($request->user());

        Toast::success(__('Two-factor authentication has been disabled.'));
    }

    /**
     * Generate new recovery codes for the user.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function generateNewRecoveryCodes(
        Request $request,
        GenerateNewRecoveryCodes $generateNewRecoveryCodes
    ) {
        $generateNewRecoveryCodes($request->user());

        Toast::success(__('Recovery codes have been updated.'));

        return back()->with(self::RECOVERY_MODAL, self::SHOW_CODES);
    }

    /**
     * Enable two-factor authentication for the user.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function enableTwoFactorAuth(
        Request $request,
        EnableTwoFactorAuthentication $enableTwoFactorAuthentication
    ) {
        $enableTwoFactorAuthentication($request->user());

        Toast::success(__('Two-factor authentication has been enabled.'));

        return back()
            ->with(self::RECOVERY_MODAL, self::SHOW_CODES)
            ->with('status', 'two-factor-authentication-enabled');
    }
}
