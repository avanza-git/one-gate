<?php

namespace App\Models\Passport;

use Illuminate\Contracts\Auth\Authenticatable;
use Laravel\Passport\Client as PassportClient;
use Laravel\Passport\Scope;

/**
 * @property string $id
 * @property string $name
 * @property string|null $description
 * @property string|null $logo_url
 * @property list<string> $redirect_uris
 * @property list<string>|null $post_logout_redirect_uris
 * @property bool $skips_authorization
 * @property bool $revoked
 * @property int|null $active_tokens_count
 */
class Client extends PassportClient
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'post_logout_redirect_uris' => 'array',
            'skips_authorization' => 'boolean',
        ];
    }

    /**
     * Trusted first-party clients may skip the consent screen.
     *
     * @param  array<int, Scope>  $scopes
     */
    public function skipsAuthorization(Authenticatable $user, array $scopes): bool
    {
        return $this->skips_authorization;
    }

    /**
     * Best-effort home page of the client, derived from its first redirect URI.
     */
    public function homeUrl(): ?string
    {
        $parts = parse_url($this->redirect_uris[0] ?? '');

        if (! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }

    public function allowsPostLogoutRedirectUri(string $uri): bool
    {
        return in_array($uri, $this->post_logout_redirect_uris ?? [], true);
    }
}
