<?php

namespace RivoCP\CrowdSec\Services;

use Illuminate\Support\Facades\Http;

/**
 * Scrapes and parses CrowdSec's local Prometheus metrics endpoint (`http://127.0.0.1:6060/metrics`)
 * for the native Metrics tab (1:1 parity with crowdsec-web-ui Metrics.tsx).
 */
class CrowdSecMetricsService
{
    /**
     * @return array{
     *   reachable: bool,
     *   endpoint: string,
     *   error: ?string,
     *   parsers: array<int, array{name: string, parsed: int, unparsed: int}>,
     *   buckets: array<int, array{name: string, poured: int, overflowed: int, current: int}>,
     *   acquisition: array<int, array{source: string, lines_read: int, lines_parsed: int, lines_unparsed: int}>,
     *   lapi_routes: array<int, array{route: string, method: string, count: int}>,
     *   active_decisions_by_origin: array<string, int>,
     *   totals: array{lines_parsed: int, lines_unparsed: int, bucket_overflows: int, lapi_requests: int}
     * }
     */
    public function scrape(string $endpoint = 'http://127.0.0.1:6060/metrics'): array
    {
        $empty = [
            'reachable' => false,
            'endpoint' => $endpoint,
            'error' => null,
            'parsers' => [],
            'buckets' => [],
            'acquisition' => [],
            'lapi_routes' => [],
            'active_decisions_by_origin' => [],
            'totals' => [
                'lines_parsed' => 0,
                'lines_unparsed' => 0,
                'bucket_overflows' => 0,
                'lapi_requests' => 0,
            ],
        ];

        $endpoint = trim($endpoint);
        if ($endpoint === '' || ! filter_var($endpoint, FILTER_VALIDATE_URL)) {
            $empty['error'] = 'Invalid Prometheus metrics URL';

            return $empty;
        }

        try {
            $resp = Http::timeout(4)->get($endpoint);
            if (! $resp->successful()) {
                $empty['error'] = 'HTTP ' . $resp->status();

                return $empty;
            }

            return $this->parsePrometheusText($resp->body(), $endpoint);
        } catch (\Throwable $e) {
            $empty['error'] = $e->getMessage();

            return $empty;
        }
    }

    /**
     * Parses Prometheus exposition format text into structured CrowdSec telemetry.
     *
     * @return array<string, mixed>
     */
    public function parsePrometheusText(string $text, string $endpoint = 'http://127.0.0.1:6060/metrics'): array
    {
        $parsers = [];
        $buckets = [];
        $acq = [];
        $lapi = [];
        $activeByOrigin = [];
        $totals = [
            'lines_parsed' => 0,
            'lines_unparsed' => 0,
            'bucket_overflows' => 0,
            'lapi_requests' => 0,
        ];

        foreach (preg_split('/\r?\n/', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (! preg_match('/^([a-zA-Z_:][a-zA-Z0-9_:]*)(?:\{([^}]*)\})?\s+([0-9eE.+\-]+)$/', $line, $m)) {
                continue;
            }

            $metric = $m[1];
            $labelsRaw = $m[2] ?? '';
            $value = (int) round((float) $m[3]);
            $labels = $this->parseLabels($labelsRaw);

            switch ($metric) {
                case 'cs_parser_hits_ok_total':
                    $name = (string) ($labels['name'] ?? 'unknown');
                    $parsers[$name]['name'] = $name;
                    $parsers[$name]['parsed'] = ($parsers[$name]['parsed'] ?? 0) + $value;
                    $parsers[$name]['unparsed'] = $parsers[$name]['unparsed'] ?? 0;
                    $totals['lines_parsed'] += $value;
                    break;

                case 'cs_parser_hits_ko_total':
                    $name = (string) ($labels['name'] ?? 'unknown');
                    $parsers[$name]['name'] = $name;
                    $parsers[$name]['parsed'] = $parsers[$name]['parsed'] ?? 0;
                    $parsers[$name]['unparsed'] = ($parsers[$name]['unparsed'] ?? 0) + $value;
                    $totals['lines_unparsed'] += $value;
                    break;

                case 'cs_bucket_poured_total':
                    $name = (string) ($labels['name'] ?? 'unknown');
                    $buckets[$name]['name'] = $name;
                    $buckets[$name]['poured'] = ($buckets[$name]['poured'] ?? 0) + $value;
                    $buckets[$name]['overflowed'] = $buckets[$name]['overflowed'] ?? 0;
                    $buckets[$name]['current'] = $buckets[$name]['current'] ?? 0;
                    break;

                case 'cs_bucket_overflowed_total':
                    $name = (string) ($labels['name'] ?? 'unknown');
                    $buckets[$name]['name'] = $name;
                    $buckets[$name]['poured'] = $buckets[$name]['poured'] ?? 0;
                    $buckets[$name]['overflowed'] = ($buckets[$name]['overflowed'] ?? 0) + $value;
                    $buckets[$name]['current'] = $buckets[$name]['current'] ?? 0;
                    $totals['bucket_overflows'] += $value;
                    break;

                case 'cs_buckets':
                    $name = (string) ($labels['name'] ?? 'unknown');
                    $buckets[$name]['name'] = $name;
                    $buckets[$name]['poured'] = $buckets[$name]['poured'] ?? 0;
                    $buckets[$name]['overflowed'] = $buckets[$name]['overflowed'] ?? 0;
                    $buckets[$name]['current'] = ($buckets[$name]['current'] ?? 0) + $value;
                    break;

                case 'cs_reader_hits_total':
                    $src = (string) ($labels['source'] ?? 'unknown');
                    $acq[$src]['source'] = $src;
                    $acq[$src]['lines_read'] = ($acq[$src]['lines_read'] ?? 0) + $value;
                    $acq[$src]['lines_parsed'] = $acq[$src]['lines_parsed'] ?? 0;
                    $acq[$src]['lines_unparsed'] = $acq[$src]['lines_unparsed'] ?? 0;
                    break;

                case 'cs_lapi_route_requests_total':
                    $route = (string) ($labels['route'] ?? '/');
                    $method = (string) ($labels['method'] ?? 'GET');
                    $key = $method . ' ' . $route;
                    $lapi[$key]['route'] = $route;
                    $lapi[$key]['method'] = $method;
                    $lapi[$key]['count'] = ($lapi[$key]['count'] ?? 0) + $value;
                    $totals['lapi_requests'] += $value;
                    break;

                case 'cs_active_decisions':
                    $origin = (string) ($labels['origin'] ?? 'crowdsec');
                    $activeByOrigin[$origin] = ($activeByOrigin[$origin] ?? 0) + $value;
                    break;
            }
        }

        usort($parsers, fn ($a, $b) => ($b['parsed'] ?? 0) <=> ($a['parsed'] ?? 0));
        usort($buckets, fn ($a, $b) => ($b['overflowed'] ?? 0) <=> ($a['overflowed'] ?? 0) ?: (($b['poured'] ?? 0) <=> ($a['poured'] ?? 0)));
        usort($acq, fn ($a, $b) => ($b['lines_read'] ?? 0) <=> ($a['lines_read'] ?? 0));
        usort($lapi, fn ($a, $b) => ($b['count'] ?? 0) <=> ($a['count'] ?? 0));
        arsort($activeByOrigin);

        return [
            'reachable' => true,
            'endpoint' => $endpoint,
            'error' => null,
            'parsers' => array_slice(array_values($parsers), 0, 20),
            'buckets' => array_slice(array_values($buckets), 0, 20),
            'acquisition' => array_slice(array_values($acq), 0, 20),
            'lapi_routes' => array_slice(array_values($lapi), 0, 20),
            'active_decisions_by_origin' => $activeByOrigin,
            'totals' => $totals,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function parseLabels(string $raw): array
    {
        $out = [];
        if ($raw === '') {
            return $out;
        }
        if (preg_match_all('/([a-zA-Z_][a-zA-Z0-9_]*)="((?:[^"\\\\]|\\\\.)*)"/', $raw, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $out[$m[1]] = stripcslashes($m[2]);
            }
        }

        return $out;
    }
}
