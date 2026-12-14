<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAgentRequest;
use App\Http\Requests\UpdateAgentRequest;
use App\Models\Agent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AgentController extends Controller
{
    private array $documentFields = [
        'citizenship_document',
        'photo',
        'agent_licence_document',
        'pan_document',
        'certificate_document',
    ];

    public function index(Request $request)
    {
        $perPage = max(1, min((int) $request->query('per_page', 20), 100));
        $search = trim((string) $request->query('search', ''));

        $agents = Agent::with('clients')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . strtolower($search) . '%';
                $query->where(function ($q) use ($like) {
                    $q->whereRaw('LOWER(name) like ?', [$like])
                        ->orWhereRaw('LOWER(mobile_no) like ?', [$like])
                        ->orWhereRaw('LOWER(email) like ?', [$like])
                        ->orWhereRaw('LOWER(agent_licence_no) like ?', [$like]);
                });
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return response()->json($agents);
    }

    public function store(StoreAgentRequest $request)
    {
        $agent = DB::transaction(function () use ($request) {
            $data = $request->safe()->except($this->documentFields);
            $data['created_by'] = $request->user()?->id;
            $data['updated_by'] = $request->user()?->id;

            foreach ($this->documentFields as $field) {
                if ($request->hasFile($field)) {
                    $data[$field] = $request->file($field)->store('agents', 'public');
                }
            }

            return Agent::create($data);
        });

        return response()->json($agent->load('clients'), 201);
    }

    public function show(Agent $agent)
    {
        return response()->json($agent->load('clients'));
    }

    public function update(UpdateAgentRequest $request, Agent $agent)
    {
        DB::transaction(function () use ($request, $agent) {
            $data = $request->safe()->except($this->documentFields);
            $data['updated_by'] = $request->user()?->id;

            foreach ($this->documentFields as $field) {
                if ($request->hasFile($field)) {
                    if ($agent->{$field}) {
                        Storage::disk('public')->delete($agent->{$field});
                    }
                    $data[$field] = $request->file($field)->store('agents', 'public');
                }
            }

            $agent->update($data);
        });

        return response()->json($agent->fresh()->load('clients'));
    }

    public function destroy(Agent $agent)
    {
        $agent->delete();

        return response()->json(null, 204);
    }
}
