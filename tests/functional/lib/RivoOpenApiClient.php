<?php
/**
 * RivoCP OpenAPI 3.1 HTTP Client for Docker functional tests.
 * Replaces the removed legacy SOAP/JSON remoting client.
 */
class RivoOpenApiClient
{
    private string $baseUrl;
    private ?string $token = null;

    public function __construct(string $baseUrl = 'http://127.0.0.1:8090/api/v1')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public function login(string $username, string $password): string
    {
        $res = $this->request('POST', '/auth/token', [
            'username' => $username,
            'password' => $password,
            'token_name' => 'functional-test',
        ]);

        if ($res['status'] !== 201 || empty($res['body']['access_token'])) {
            throw new RuntimeException('RivoCP OpenAPI login failed: HTTP ' . $res['status']);
        }

        $this->token = (string) $res['body']['access_token'];

        return $this->token;
    }

    /**
     * @param  array<string, mixed>|null  $payload
     * @return array{status: int, body: array<string, mixed>}
     */
    public function request(string $method, string $path, ?array $payload = null): array
    {
        $url = $this->baseUrl . '/' . ltrim($path, '/');
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
        ];
        if ($this->token !== null) {
            $headers[] = 'Authorization: Bearer ' . $this->token;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 15,
        ]);

        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_THROW_ON_ERROR));
        }

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException("RivoCP OpenAPI request error ($method $url): $err");
        }

        $decoded = json_decode((string) $raw, true);

        return [
            'status' => $status,
            'body' => is_array($decoded) ? $decoded : ['raw' => $raw],
        ];
    }
}
