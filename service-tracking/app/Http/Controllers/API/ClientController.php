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
        // Gate::authorize('view clients'); 

        return ClientResource::collection(
            Client::withCount('projects')->latest()->paginate(10)
        );
    }

    public function store(StoreClientRequest $request)
    {
        // Untuk create/update/delete, validasi diatur di Frontend (menyembunyikan tombol)
        // Atau biarkan Gate di sini jika ingin strict di backend

        $client = Client::create($request->validated());
        return response()->json(new ClientResource($client), 201);
    }

    public function show(Client $client)
    {
        // Gate::authorize('view clients');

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
        // Gate::authorize('delete client'); // Opsional: boleh dinyalakan jika ingin extra aman
        $client->delete();
        return response()->noContent();
    }
}