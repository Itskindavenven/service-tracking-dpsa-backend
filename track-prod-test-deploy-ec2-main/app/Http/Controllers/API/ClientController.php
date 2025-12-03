<?php
namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use Illuminate\Support\Facades\Gate;

class ClientController extends Controller
{
    public function index()
    {
        Gate::authorize('view clients');
        return ClientResource::collection(Client::latest()->paginate(10));
    }

    public function store(StoreClientRequest $request)
    {
        $client = Client::create($request->validated());
        return response()->json(new ClientResource($client), 201);
    }

    public function show(Client $client)
    {
        if (auth()->user()->hasRole('Client')) {
            if (auth()->user()->client_id !== $client->id) {
                return response()->json(['message' => 'Tidak punya akses'], 403);
            }
            return new ClientResource($client);
        }

        Gate::authorize('view clients');
        $client->load(['projects.marketing']);
        return new ClientResource($client);
    }

    public function update(UpdateClientRequest $request, Client $client)
    {
        $client->update($request->validated());
        return new ClientResource($client);
    }

    public function destroy(Client $client)
    {
        Gate::authorize('delete client');
        $client->delete();
        return response()->noContent();
    }

    
}