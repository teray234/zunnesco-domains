<?php

namespace App\REST;

use App\Domains\DomainService;
use App\Http\Controllers\Controller;
use App\Models\Domain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DomainController extends Controller
{
    public function __construct(private DomainService $domains)
    {
    }

    public function search(Request $request): JsonResponse
    {
        $q = $request->query('q', $request->query('fqdn', $request->query('label', '')));
        $tlds = $request->query('tlds');
        $query = is_array($tlds) ? ['label' => $q, 'tlds' => $tlds] : $q;

        return response()->json($this->domains->search($query));
    }

    public function register(Request $request): JsonResponse
    {
        $idem = (string) $request->header('Idempotency-Key', $request->input('idempotency_key', ''));
        $result = $this->domains->register($request->all(), $idem);
        $status = ! empty($result['ok']) ? 201 : 422;

        return response()->json($result, $status);
    }

    public function renew(Request $request, int $id): JsonResponse
    {
        $domain = Domain::query()->findOrFail($id);
        $idem = (string) $request->header('Idempotency-Key', '');

        return response()->json($this->domains->renew($domain, $request->all(), $idem));
    }

    public function transfer(Request $request, int $id): JsonResponse
    {
        $domain = Domain::query()->findOrFail($id);
        $idem = (string) $request->header('Idempotency-Key', '');

        return response()->json($this->domains->transfer($domain, $request->all(), $idem));
    }

    public function lock(Request $request, int $id): JsonResponse
    {
        $domain = Domain::query()->findOrFail($id);

        return response()->json($this->domains->lock($domain, (bool) $request->boolean('locked', true)));
    }

    public function dnsGet(int $id): JsonResponse
    {
        return response()->json($this->domains->dns(Domain::query()->findOrFail($id)));
    }

    public function dnsPut(Request $request, int $id): JsonResponse
    {
        $records = $request->input('records', []);

        return response()->json($this->domains->publishDns(Domain::query()->findOrFail($id), is_array($records) ? $records : []));
    }

    public function connect(Request $request, int $id): JsonResponse
    {
        return response()->json($this->domains->connect(Domain::query()->findOrFail($id), $request->all()));
    }

    public function health(int $id): JsonResponse
    {
        return response()->json($this->domains->health(Domain::query()->findOrFail($id)));
    }
}
