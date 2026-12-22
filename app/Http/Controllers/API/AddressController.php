<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddressRequest;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class AddressController extends Controller
{
    use AuthorizesRequests;

    /**
     * Get all addresses for the authenticated user.
     */
    public function index(): AnonymousResourceCollection
    {
        $addresses = Address::where('userId', Auth::id())
            ->orderBy('default', 'desc')
            ->get();

        return AddressResource::collection($addresses);
    }

    /**
     * Show a single address.
     */
    public function show(Address $address): AddressResource
    {
        $this->authorize('view', $address);

        return new AddressResource($address);
    }

    /**
     * Store a new address.
     */
    public function store(AddressRequest $request): AddressResource
    {
        $data = $request->validated();
        $data['userId'] = Auth::id();

        $isFirst = Address::where('userId', Auth::id())->doesntExist();

        if ($isFirst || !empty($data['default'])) {
            $data['default'] = true;
            Address::where('userId', Auth::id())->update(['default' => false]);
        }

        $address = Address::create($data);

        return new AddressResource($address);
    }

    /**
     * Update an existing address.
     */
    public function update(AddressRequest $request, Address $address): AddressResource
    {
        $this->authorize('update', $address);

        $data = $request->validated();

        if (!empty($data['default'])) {
            Address::where('userId', Auth::id())->update(['default' => false]);
        }

        $address->update($data);

        return new AddressResource($address->fresh());
    }

    /**
     * Set an address as the default.
     */
    public function setDefault(Address $address): AddressResource
    {
        $this->authorize('update', $address);

        Address::where('userId', Auth::id())->update(['default' => false]);
        $address->update(['default' => true]);

        return new AddressResource($address->fresh());
    }

    /**
     * Delete an address.
     */
    public function destroy(Address $address): JsonResponse
    {
        $this->authorize('delete', $address);

        $address->delete();

        return response()->json(null, 204);
    }
}