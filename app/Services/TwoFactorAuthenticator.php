<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use PragmaRX\Google2FA\Google2FA;

/**
 * Thin wrapper around google2fa (RFC 6238 TOTP) so controllers don't deal
 * with time-steps and replay protection themselves.
 */
class TwoFactorAuthenticator
{
    /** Accept the previous/next 30s step to allow for clock drift. */
    private const WINDOW = 1;

    public function __construct(private readonly Google2FA $google2fa) {}

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function qrCodeSvg(User $user, string $secret): string
    {
        $uri = $this->google2fa->getQRCodeUrl(config('app.name'), $user->email, $secret);

        $writer = new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd));

        return $writer->writeString($uri);
    }

    /**
     * Returns the matched time-step, or null when the code is wrong or is
     * not newer than $lastUsedTimestep (i.e. it was already used).
     */
    public function verify(string $secret, string $code, ?int $lastUsedTimestep = null): ?int
    {
        $timestep = $this->google2fa->verifyKeyNewer($secret, $code, $lastUsedTimestep ?? 0, self::WINDOW);

        return $timestep === false ? null : (int) $timestep;
    }

    public function verifyForUser(User $user, string $code): bool
    {
        if (! $user->hasTwoFactorEnabled()) {
            return false;
        }

        $timestep = $this->verify($user->two_factor_secret, $code, $user->two_factor_last_timestep);

        if ($timestep === null) {
            return false;
        }

        $user->forceFill(['two_factor_last_timestep' => $timestep])->save();

        return true;
    }
}
