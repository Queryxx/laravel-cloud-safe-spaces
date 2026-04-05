<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'reports';

    /**
     * The primary key type.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * Indicates if the model should be timestamped.
     * The reports table doesn't have created_at/updated_at columns.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id',
        'description',
        'incident_date',
        'reported_at',
        'is_anonymous',
        'reporter_id',
        'latitude',
        'longitude',
        'location',
        'landmark',
        'location_text',
        'ai_summary',
        'ai_severity_score',
        'priority',
        'device_hash',
        'ip_address_hash',
        'spam_score',
        'is_spam',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'incident_date' => 'datetime',
        'reported_at' => 'datetime',
        'is_anonymous' => 'boolean',
        'is_spam' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
        'ai_severity_score' => 'float',
        'spam_score' => 'float',
    ];

    /**
     * Get the reporter (user) that created the report.
     */
    public function reporter()
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /**
     * Get the report assignments (organizations assigned to this report).
     */
    public function assignments()
    {
        return $this->hasMany(ReportAssignment::class);
    }

    /**
     * Get the evidence files for this report.
     */
    public function evidenceFiles()
    {
        return $this->hasMany(EvidenceFile::class);
    }

    /**
     * Get the tags for this report.
     */
    public function tags()
    {
        return $this->hasMany(ReportTag::class);
    }
}

