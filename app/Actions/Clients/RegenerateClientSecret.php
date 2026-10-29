<?php

namespace App\Actions\Clients;

use App\Models\Passport\Client;
use Illuminate\Support\Str;

final readonly class RegenerateClientSecret
{
    /**
     * Rotate the client secret and return the new plain-text value (only available once).
     */
    public function handle(Client $client): string
    {
        $secret = Str::random(40);

        $client->forceFill(['secret' => $secret])->save();

        return $secret;
    }
}
