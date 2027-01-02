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

        return [
            'unique_ips' => count($ipCounts),
            'repeat_offender_count' => count(array_filter($ipCounts, fn (int $c): bool => $c >= 2)),
            'top_scenarios' => array_slice($scenarios, 0, 8, true),
            'top_countries' => array_slice($countries, 0, 8, true),
            'top_asns' => array_slice($asns, 0, 8, true),
            'origins' => $origins,
            'repeat_offenders' => $repeatOffenders,
            'timeline' => array_map(fn (array $s): array => ['label' => $s['label'], 'count' => $s['count']], $timeline),
            'findings' => $findings,
        ];
    }
}
