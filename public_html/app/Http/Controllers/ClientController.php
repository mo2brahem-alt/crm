<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use App\Services\ClientPortfolioService;
use App\Support\PublicAssetStorage;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    public function __construct(
        private readonly ClientPortfolioService $portfolioService,
    ) {
    }

    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $visibleClientId = $this->visibleClientId();

        $baseQuery = Client::query()
            ->with('user:id,client_id')
            ->withCount('projects')
            ->withCount([
                'projects as active_projects_count' => fn ($query) => $query->whereIn('status', ['new', 'in_progress', 'on_hold']),
            ])
            ->when($visibleClientId, fn ($query) => $query->whereKey($visibleClientId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($clientQuery) use ($search) {
                    $clientQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            });

        $clients = $baseQuery
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Client $client) => [
                'id' => $client->id,
                'name' => $client->name,
                'company_name' => $client->company_name,
                'logo_url' => $client->logoUrl(),
                'phone' => $client->phone,
                'email' => $client->email,
                'address' => $client->address,
                'contact_person' => $client->contact_person,
                'notes' => $client->notes,
                'projects_count' => $client->projects_count,
                'active_projects_count' => $client->active_projects_count,
                'has_portal_account' => (bool) $client->user,
                'created_at' => $client->created_at?->toDateString(),
            ]);

        $statsQuery = Client::query()->when($visibleClientId, fn ($query) => $query->whereKey($visibleClientId));

        return Inertia::render('Clients/Index', [
            'clients' => $clients,
            'filters' => [
                'search' => $search,
            ],
            'stats' => [
                'total' => (clone $statsQuery)->count(),
                'withProjects' => (clone $statsQuery)->has('projects')->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        $this->ensureInternalUser();

        return Inertia::render('Clients/Create');
    }

    public function show(Client $client): Response
    {
        abort_if($this->currentUser()?->isClient(), 403);

        return Inertia::render('Clients/Show', $this->portfolioService->buildClientProfile($client));
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        $this->ensureInternalUser();

        DB::transaction(function () use ($request): void {
            $validated = $request->validated();
            $client = Client::query()->create($this->clientPayload($validated, $request));

            $this->syncPortalUser($client, $validated);
        });

        return to_route('clients.index')->with('success', 'تم إنشاء العميل بنجاح.');
    }

    public function edit(Client $client): Response
    {
        $this->ensureInternalUser();
        $client->load('user');

        return Inertia::render('Clients/Edit', [
            'client' => [
                ...$client->only([
                    'id',
                    'name',
                    'company_name',
                    'phone',
                    'email',
                    'address',
                    'contact_person',
                    'notes',
                ]),
                'logo_url' => $client->logoUrl(),
                'portal_name' => $client->user?->name,
                'portal_email' => $client->user?->email,
            ],
        ]);
    }

    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $this->ensureInternalUser();

        DB::transaction(function () use ($request, $client): void {
            $validated = $request->validated();
            $client->update($this->clientPayload($validated, $request, $client));

            $this->syncPortalUser($client, $validated);
        });

        return to_route('clients.index')->with('success', 'تم تحديث بيانات العميل بنجاح.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        $this->ensureInternalUser();

        if ($client->projects()->exists()) {
            return to_route('clients.index')->with('error', 'لا يمكن حذف عميل مرتبط بمشاريع حالية.');
        }

        if ($client->logo) {
            PublicAssetStorage::delete($client->logo);
        }

        $client->user?->delete();
        $client->delete();

        return to_route('clients.index')->with('success', 'تم حذف العميل بنجاح.');
    }

    private function clientPayload(array $validated, Request $request, ?Client $client = null): array
    {
        $payload = collect($validated)
            ->except(['portal_name', 'portal_email', 'portal_password', 'logo'])
            ->all();

        if ($request->hasFile('logo')) {
            if ($client?->logo) {
                PublicAssetStorage::delete($client->logo);
            }

            $payload['logo'] = PublicAssetStorage::store($request->file('logo'), 'clients/logos');
        } elseif ($client) {
            $payload['logo'] = $client->logo;
        }

        return $payload;
    }

    private function syncPortalUser(Client $client, array $validated): void
    {
        $portalEmail = trim((string) ($validated['portal_email'] ?? ''));

        if ($portalEmail === '') {
            return;
        }

        $user = $client->user ?? new User();
        $user->name = trim((string) ($validated['portal_name'] ?? $client->contact_person ?? $client->name));
        $user->email = $portalEmail;
        $user->role = 'client';
        $user->client_id = $client->id;

        if (filled($validated['portal_password'] ?? null)) {
            $user->password = (string) $validated['portal_password'];
        }

        $user->save();
    }
}
