<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Clients\CreateClient;
use App\Actions\Clients\DeleteClient;
use App\Actions\Clients\RegenerateClientSecret;
use App\Actions\Clients\UpdateClient;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClientRequest;
use App\Models\Passport\Client;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/clients/index', [
            'clients' => Client::query()
                ->where('revoked', false)
                ->whereJsonContains('grant_types', 'authorization_code')
                ->withCount(['tokens as active_tokens_count' => fn ($query) => $query
                    ->where('revoked', false)
                    ->where('expires_at', '>', now())])
                ->latest()
                ->get()
                ->map(fn (Client $client): array => [
                    ...$this->present($client),
                    'active_tokens_count' => $client->active_tokens_count,
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/clients/create');
    }

    public function store(ClientRequest $request, CreateClient $createClient): RedirectResponse
    {
        $client = $createClient->handle($request->clientAttributes());

        if ($client->confidential()) {
            Inertia::flash('clientSecret', $client->plainSecret);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Client created.')]);

        return to_route('admin.clients.edit', $client);
    }

    public function edit(Client $client): Response
    {
        abort_if($client->revoked, 404);

        return Inertia::render('admin/clients/edit', [
            'client' => $this->present($client),
            'issuer' => config('oidc.issuer'),
        ]);
    }

    public function update(ClientRequest $request, Client $client, UpdateClient $updateClient): RedirectResponse
    {
        $updateClient->handle($client, $request->clientAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Client updated.')]);

        return to_route('admin.clients.edit', $client);
    }

    public function regenerateSecret(Client $client, RegenerateClientSecret $regenerateClientSecret): RedirectResponse
    {
        abort_unless($client->confidential(), 422, __('Public clients do not have a secret.'));

        Inertia::flash('clientSecret', $regenerateClientSecret->handle($client));
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Client secret regenerated.')]);

        return to_route('admin.clients.edit', $client);
    }

    public function destroy(Client $client, DeleteClient $deleteClient): RedirectResponse
    {
        $deleteClient->handle($client);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Client deleted.')]);

        return to_route('admin.clients.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Client $client): array
    {
        return [
            'id' => $client->id,
            'name' => $client->name,
            'description' => $client->description,
            'logo_url' => $client->logo_url,
            'confidential' => $client->confidential(),
            'redirect_uris' => $client->redirect_uris,
            'post_logout_redirect_uris' => $client->post_logout_redirect_uris ?? [],
            'skips_authorization' => $client->skips_authorization,
            'created_at' => $client->created_at?->toDateString(),
        ];
    }
}
