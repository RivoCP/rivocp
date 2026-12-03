<?php

namespace RivoCP\Dns\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DnsRecord;
use App\Models\DnsZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DnsController extends Controller
{
    /**
     * List authoritative DNS zones across dns_server nodes.
     */
    public function zones(): JsonResponse
    {
        $zones = DnsZone::query()
            ->orderBy('origin')
            ->get(['id', 'server_id', 'origin', 'ns', 'mbox', 'serial', 'ttl', 'active']);

        return response()->json(['data' => $zones]);
    }

    /**
     * Create an authoritative DNS zone on a target dns_server node.
     */
    public function storeZone(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'server_id' => ['required', 'integer', 'min:1'],
            'origin' => ['required', 'string', 'max:255'],
            'ns' => ['required', 'string', 'max:255'],
            'mbox' => ['required', 'string', 'max:255'],
            'ttl' => ['sometimes', 'integer', 'min:60'],
            'active' => ['sometimes', 'string', 'in:Y,N'],
        ]);

        $zone = DnsZone::create($validated);

        return response()->json(['data' => $zone], 201);
    }

    /**
     * List DNS resource records for a zone.
     */
    public function records(int $zoneId): JsonResponse
    {
        $zone = DnsZone::query()->where('id', $zoneId)->firstOrFail();
        $records = $zone->records()->orderBy('type')->orderBy('name')->get();

        return response()->json(['data' => $records]);
    }

    /**
     * Add a DNS record (automatically increments parent zone SOA serial).
     */
    public function storeRecord(Request $request, int $zoneId): JsonResponse
    {
        $zone = DnsZone::query()->where('id', $zoneId)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:A,AAAA,CNAME,MX,TXT,NS,SRV,CAA,PTR,TLSA,SSHFP'],
            'data' => ['required', 'string', 'max:1024'],
            'aux' => ['sometimes', 'integer', 'min:0'],
            'ttl' => ['sometimes', 'integer', 'min:60'],
            'active' => ['sometimes', 'string', 'in:Y,N'],
        ]);

        $validated['zone'] = $zone->id;
        $validated['server_id'] = $zone->server_id;
        $validated['active'] = $validated['active'] ?? 'Y';

        $record = DnsRecord::create($validated);

        return response()->json(['data' => $record], 201);
    }
}
