<?php

namespace App\Http\Controllers;

use App\Http\Requests\MemoryRequest;
use App\Http\Resources\MemoryResource;
use App\Models\Memory;
use App\Models\Province;
use App\Services\MapStateService;
use App\Services\MemoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class MemoryController extends Controller
{
    public function __construct(
        private readonly MemoryService $memories,
        private readonly MapStateService $mapState,
    ) {}

    public function store(MemoryRequest $request, Province $province): JsonResponse
    {
        $memory = $this->memories->create($request->user(), $province, $request->validated());

        return $this->respond($memory, 201);
    }

    public function update(MemoryRequest $request, Memory $memory): JsonResponse
    {
        $memory->update($request->validated());

        return $this->respond($memory);
    }

    public function destroy(Memory $memory): JsonResponse
    {
        Gate::authorize('delete', $memory);

        $this->memories->delete($memory);

        return response()->json(['state' => $this->mapState->forProvince($memory->user, $memory->province)]);
    }

    private function respond(Memory $memory, int $status = 200): JsonResponse
    {
        return response()->json([
            'memory' => new MemoryResource($memory),
            'state' => $this->mapState->forProvince($memory->user, $memory->province),
        ], $status);
    }
}
