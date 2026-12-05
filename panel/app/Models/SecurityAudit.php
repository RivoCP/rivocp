<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class SecurityAudit extends Model
{
    use RecordsDatalog;

    protected $table = 'rivo_security_audits';

    public $timestamps = false;

    protected $fillable = [
        'server_id',
        'scanner',
        'target',
        'status',
        'score',
        'grade',
        'critical_count',
        'high_count',
        'medium_count',
        'low_count',
        'findings_json',
        'summary',
        'requested_by',
        'created_at',
        'completed_at',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function parsedFindings(): array
    {
        if (empty($this->findings_json)) {
            return [];
        }
        $decoded = json_decode((string) $this->findings_json, true);

        return is_array($decoded) ? $decoded : [];
    }
}
