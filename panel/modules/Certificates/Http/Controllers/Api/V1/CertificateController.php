<?php

namespace RivoCP\Certificates\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RivoCP\Certificates\Models\Certificate;
use RivoCP\Certificates\Services\AcmeShCommandBuilder;

class CertificateController extends Controller
{
    /**
     * List all managed TLS/ACME certificates and their Web/Mail/FTP service bindings.
     */
    public function index(): JsonResponse
    {
        $certs = Certificate::query()->orderBy('domain')->get();

        return response()->json(['data' => $certs]);
    }

    /**
     * Create a new ACME certificate (Let's Encrypt, ZeroSSL, Buypass, Google)
     * with shared Web, Mail (SNI/DANE), and/or FTP bindings.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'server_id' => ['required', 'integer', 'min:1'],
            'domain' => ['required', 'string', 'max:255'],
            'san_domains' => ['sometimes', 'nullable', 'string'],
            'acme_provider' => ['sometimes', 'string', 'in:letsencrypt,zerossl,buypass,google,custom'],
            'challenge_type' => ['sometimes', 'string', 'in:http-01,dns-01'],
            'dns_provider' => ['sometimes', 'nullable', 'string', 'max:64'],
            'key_type' => ['sometimes', 'string', 'in:ec-256,ec-384,rsa-4096'],
            'bind_web' => ['sometimes', 'string', 'in:y,n'],
            'bind_mail' => ['sometimes', 'string', 'in:y,n'],
            'bind_ftp' => ['sometimes', 'string', 'in:y,n'],
            'auto_renew' => ['sometimes', 'string', 'in:y,n'],
        ]);

        $validated['acme_provider'] = $validated['acme_provider'] ?? 'letsencrypt';
        $validated['challenge_type'] = $validated['challenge_type'] ?? 'http-01';
        $validated['key_type'] = $validated['key_type'] ?? 'ec-256';
        $validated['bind_web'] = $validated['bind_web'] ?? 'y';
        $validated['bind_mail'] = $validated['bind_mail'] ?? 'n';
        $validated['bind_ftp'] = $validated['bind_ftp'] ?? 'n';
        $validated['auto_renew'] = $validated['auto_renew'] ?? 'y';
        $validated['status'] = 'pending';

        $cert = Certificate::create($validated);

        return response()->json(['data' => $cert], 201);
    }

    /**
     * Return the acme.sh issue & multi-service install-cert commands + DANE TLSA record.
     */
    public function acmeCommands(int $id, AcmeShCommandBuilder $builder): JsonResponse
    {
        $cert = Certificate::query()->where('id', $id)->firstOrFail();

        return response()->json([
            'data' => [
                'certificate_id' => $cert->id,
                'domain' => $cert->domain,
                'bound_services' => $cert->boundServices(),
                'issue_command' => $builder->issueCommand($cert),
                'install_command' => $builder->installCommand($cert),
                'dane_tlsa' => $builder->daneTlsaRecord($cert),
            ],
        ]);
    }

    /**
     * Delete a managed certificate record.
     */
    public function destroy(int $id): JsonResponse
    {
        Certificate::query()->where('id', $id)->firstOrFail()->delete();

        return response()->json(['deleted' => true]);
    }
}
