<?php

namespace RivoCP\CrowdSec\Services;

/**
 * Computes Dashboard & Statistics analytics (timeline buckets, repeat offenders,
 * top countries, top ASNs, top scenarios, origins, and security findings)
 * matching gOOvER/crowdsec-web-ui Dashboard.tsx & Statistics.tsx.
 */
class CrowdSecStatisticsService
{
    /**
     * @param  array<int, array<string, mixed>>  $alerts
     * @param  array<int, array<string, mixed>>  $decisions
     * @return array<string, mixed>
     */
    public function compute(array $alerts, array $decisions, string $period = '24h'): array
    {
        $scenarios = [];
        $countries = [];
        $asns = [];
        $origins = [];
        $ipCounts = [];
        $ipMeta = [];
        $geoPoints = [];

        foreach ($decisions as $d) {
            $sc = trim((string) ($d['scenario'] ?? 'unknown')) ?: 'unknown';
            $scenarios[$sc] = ($scenarios[$sc] ?? 0) + 1;

            $orig = trim((string) ($d['origin'] ?? 'crowdsec')) ?: 'crowdsec';
            $origins[$orig] = ($origins[$orig] ?? 0) + 1;

            $cn = strtoupper(trim((string) ($d['country'] ?? '')));
            if ($cn !== '') {
                $countries[$cn] = ($countries[$cn] ?? 0) + 1;
            }

            $asn = trim((string) ($d['as_name'] ?? ''));
            if ($asn !== '') {
                $asns[$asn] = ($asns[$asn] ?? 0) + 1;
            }

            $ip = trim((string) ($d['value'] ?? ''));
            if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
                $ipCounts[$ip] = ($ipCounts[$ip] ?? 0) + 1;
                $ipMeta[$ip] ??= ['cn' => $cn, 'as_name' => $asn, 'scenario' => $sc];
            }
        }

        // Timeline buckets
        $bucketCount = match ($period) {
            '7d' => 7,
            '30d' => 15,
            default => 12,
        };
        $now = time();
        $windowSec = match ($period) {
            '7d' => 7 * 86400,
            '30d' => 30 * 86400,
            default => 86400,
        };
        $stepSec = max(1, (int) floor($windowSec / $bucketCount));
        $timeline = [];
        for ($i = $bucketCount - 1; $i >= 0; $i--) {
            $ts = $now - ($i * $stepSec);
            $label = $period === '24h' ? gmdate('H:00', $ts) : gmdate('d.m', $ts);
            $timeline[] = ['label' => $label, 'start' => $ts - $stepSec, 'end' => $ts, 'count' => 0];
        }

        foreach ($alerts as $a) {
            $ip = trim((string) ($a['source']['ip'] ?? ''));
            $cn = strtoupper(trim((string) ($a['source']['cn'] ?? '')));
            $asn = trim((string) ($a['source']['as_name'] ?? ''));
            $sc = trim((string) ($a['scenario'] ?? 'unknown')) ?: 'unknown';

            if ($cn !== '') {
                $countries[$cn] = ($countries[$cn] ?? 0) + 1;
            }
            if ($asn !== '') {
                $asns[$asn] = ($asns[$asn] ?? 0) + 1;
            }
            if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
                $ipCounts[$ip] = ($ipCounts[$ip] ?? 0) + 1;
                $ipMeta[$ip] = [
                    'cn' => $cn !== '' ? $cn : ($ipMeta[$ip]['cn'] ?? ''),
                    'as_name' => $asn !== '' ? $asn : ($ipMeta[$ip]['as_name'] ?? ''),
                    'scenario' => $sc,
                ];
            }

            $created = strtotime((string) ($a['created_at'] ?? ''));
            if ($created !== false) {
                foreach ($timeline as &$slot) {
                    if ($created >= $slot['start'] && $created <= $slot['end']) {
                        $slot['count']++;
                        break;
                    }
                }
                unset($slot);
            }

            // Collect geo point (prefer LAPI lat/lon, fallback to country centroid)
            $lat = isset($a['source']['latitude']) && is_numeric($a['source']['latitude']) ? (float) $a['source']['latitude'] : null;
            $lon = isset($a['source']['longitude']) && is_numeric($a['source']['longitude']) ? (float) $a['source']['longitude'] : null;
            if (($lat === null || $lon === null || ($lat == 0.0 && $lon == 0.0)) && $cn !== '') {
                $centroid = self::countryCentroid($cn);
                if ($centroid !== null) {
                    [$lat, $lon] = $centroid;
                }
            }
            if ($lat !== null && $lon !== null && ! ($lat == 0.0 && $lon == 0.0)) {
                $gKey = round($lat, 1) . ',' . round($lon, 1);
                if (! isset($geoPoints[$gKey])) {
                    $geoPoints[$gKey] = [
                        'lat' => $lat,
                        'lon' => $lon,
                        'x' => round((($lon + 180.0) / 360.0) * 1000.0, 1),
                        'y' => round(((90.0 - $lat) / 180.0) * 500.0, 1),
                        'count' => 0,
                        'cn' => $cn ?: '??',
                        'ip' => $ip,
                        'scenario' => $sc,
                    ];
                }
                $geoPoints[$gKey]['count']++;
            }
        }

        arsort($scenarios);
        arsort($countries);
        arsort($asns);
        arsort($origins);
        arsort($ipCounts);

        $repeatOffenders = [];
        foreach ($ipCounts as $ip => $count) {
            if ($count >= 2) {
                $repeatOffenders[] = [
                    'ip' => $ip,
                    'count' => $count,
                    'cn' => $ipMeta[$ip]['cn'] ?? '',
                    'as_name' => $ipMeta[$ip]['as_name'] ?? '',
                    'scenario' => $ipMeta[$ip]['scenario'] ?? '',
                ];
            }
            if (count($repeatOffenders) >= 12) {
                break;
            }
        }

        // Actionable findings
        $findings = [];
        $topScenarioName = array_key_first($scenarios);
        if ($topScenarioName !== null) {
            $findings[] = [
                'severity' => 'info',
                'title' => "Dominant Attack Vector: {$topScenarioName}",
                'detail' => number_format($scenarios[$topScenarioName]) . ' active bans/alerts match this scenario.',
            ];
        }
        if (count($repeatOffenders) > 0) {
            $topOffender = $repeatOffenders[0];
            $findings[] = [
                'severity' => 'warning',
                'title' => "Repeat Offender Detected: {$topOffender['ip']}",
                'detail' => "{$topOffender['count']} hits ({$topOffender['scenario']}) — consider a Permanent (3650d) ban.",
            ];
        }
        $localCount = ($origins['crowdsec'] ?? 0) + ($origins['rivocp'] ?? 0);
        $capiCount = ($origins['CAPI'] ?? 0) + ($origins['lists'] ?? 0);
        if ($capiCount > 0) {
            $findings[] = [
                'severity' => 'success',
                'title' => 'CrowdSec Community Blocklist Active',
                'detail' => number_format($capiCount) . ' proactive CAPI/list bans protecting your node alongside ' . number_format($localCount) . ' local detections.',
            ];
        }

        usort($geoPoints, fn (array $a, array $b): int => $b['count'] <=> $a['count']);

        return [
            'unique_ips' => count($ipCounts),
            'repeat_offender_count' => count(array_filter($ipCounts, fn (int $c): bool => $c >= 2)),
            'top_scenarios' => array_slice($scenarios, 0, 8, true),
            'top_countries' => array_slice($countries, 0, 8, true),
            'top_asns' => array_slice($asns, 0, 8, true),
            'origins' => $origins,
            'repeat_offenders' => $repeatOffenders,
            'timeline' => array_map(fn (array $s): array => ['label' => $s['label'], 'count' => $s['count']], $timeline),
            'attack_points' => array_slice(array_values($geoPoints), 0, 45),
            'findings' => $findings,
        ];
    }

    /**
     * Approximate [lat, lon] centroids for common ISO-3166 alpha-2 country codes.
     *
     * @return array{0: float, 1: float}|null
     */
    private static function countryCentroid(string $cn): ?array
    {
        static $map = [
            'US' => [39.8, -98.5], 'CA' => [56.1, -106.3], 'MX' => [23.6, -102.5], 'BR' => [-14.2, -51.9],
            'AR' => [-38.4, -63.6], 'CL' => [-35.6, -71.5], 'CO' => [4.5, -74.2], 'PE' => [-9.1, -75.0],
            'GB' => [55.3, -3.4], 'IE' => [53.4, -8.2], 'FR' => [46.2, 2.2], 'DE' => [51.1, 10.4],
            'NL' => [52.1, 5.2], 'BE' => [50.5, 4.4], 'LU' => [49.8, 6.1], 'CH' => [46.8, 8.2],
            'AT' => [47.5, 14.5], 'IT' => [41.8, 12.5], 'ES' => [40.4, -3.7], 'PT' => [39.3, -8.2],
            'PL' => [51.9, 19.1], 'CZ' => [49.8, 15.4], 'SK' => [48.6, 19.6], 'HU' => [47.1, 19.5],
            'RO' => [45.9, 24.9], 'BG' => [42.7, 25.4], 'GR' => [39.0, 21.8], 'SE' => [60.1, 18.6],
            'NO' => [60.4, 8.4], 'FI' => [61.9, 25.7], 'DK' => [56.2, 9.5], 'LT' => [55.1, 23.8],
            'LV' => [56.8, 24.6], 'EE' => [58.5, 25.0], 'UA' => [48.3, 31.1], 'RU' => [61.5, 105.3],
            'TR' => [38.9, 35.2], 'IL' => [31.0, 34.8], 'AE' => [23.4, 53.8], 'SA' => [23.8, 45.0],
            'IR' => [32.4, 53.6], 'IN' => [20.5, 78.9], 'PK' => [30.3, 69.3], 'CN' => [35.8, 104.1],
            'HK' => [22.3, 114.1], 'TW' => [23.6, 120.9], 'JP' => [36.2, 138.2], 'KR' => [35.9, 127.7],
            'SG' => [1.3, 103.8], 'MY' => [4.2, 101.9], 'TH' => [15.8, 100.9], 'VN' => [14.0, 108.2],
            'ID' => [-0.7, 113.9], 'PH' => [12.8, 121.7], 'AU' => [-25.2, 133.7], 'NZ' => [-40.9, 174.8],
            'ZA' => [-30.5, 22.9], 'EG' => [26.8, 30.8], 'NG' => [9.0, 8.6], 'KE' => [-0.02, 37.9],
            'MA' => [31.7, -7.0], 'KZ' => [48.0, 66.9], 'MD' => [47.4, 28.3], 'RS' => [44.0, 21.0],
            'HR' => [45.1, 15.2], 'SI' => [46.1, 14.9], 'IS' => [64.9, -19.0],
        ];

        return $map[strtoupper($cn)] ?? null;
    }
}
