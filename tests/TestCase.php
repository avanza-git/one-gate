<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;
use Laravel\Passport\Passport;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // Starter-kit tests sign in plain users; PortalAccessTest covers the superadmin-only portal.
        config(['sso.portal_superadmin_only' => false, 'sso.registration_enabled' => true]);

        Passport::loadKeysFrom($this->ensureOAuthKeysExist());
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    /**
     * Generate a throwaway RSA key pair for signing tokens during tests.
     */
    private function ensureOAuthKeysExist(): string
    {
        $directory = sys_get_temp_dir().'/sso-test-oauth-keys';
        $privateKeyPath = $directory.'/oauth-private.key';
        $publicKeyPath = $directory.'/oauth-public.key';

        if (! is_file($privateKeyPath) || ! is_file($publicKeyPath)) {
            @mkdir($directory, 0700, true);

            $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
            openssl_pkey_export($key, $privateKey);

            file_put_contents($privateKeyPath, $privateKey);
            file_put_contents($publicKeyPath, openssl_pkey_get_details($key)['key']);
            chmod($privateKeyPath, 0600);
            chmod($publicKeyPath, 0600);
        }

        return $directory;
    }
}
