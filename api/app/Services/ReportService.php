<?php

namespace App\Services;

use App\Models\Report;
use App\Models\ReportAssignment;
use App\Models\User;
use App\Models\ReportTag;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Notifications\NewReportCreated;
use Illuminate\Support\Facades\Notification;

class ReportService
{
    /**
     * Get reports for dashboard
     * For admin users, returns all reports
     * For non-admin users, returns only reports concerning the user
     * (reports they created OR reports assigned to their organization)
     *
     * @param User $user
     * @param int|null $limit Optional limit (only applied for non-admin users)
     * @return Collection
     */
    public function getDashboardReports(User $user, ?int $limit = null): Collection
    {
        $query = Report::query()
            ->with(['reporter', 'assignments.organization'])
            ->orderBy('reported_at', 'desc');

        // If user is admin, get all reports (no filtering, no limit)
        if ($user->isAdmin()) {
            return $query->get();
        }

        // For non-admin users, get only reports concerning them:
        // 1. Reports they created (reporter_id = user.id)
        // 2. Reports assigned to their organization
        $query->where(function ($q) use ($user) {
            // Reports created by the user
            $q->where('reporter_id', $user->id);
            
            // OR reports assigned to user's organization
            if ($user->organization_id) {
                $q->orWhereHas('assignments', function ($subQ) use ($user) {
                    $subQ->where('organization_id', $user->organization_id);
                });
            }
        });

        // Apply limit only for non-admin users if specified
        if ($limit !== null && $limit > 0) {
            $query->limit($limit);
        }

        return $query->get();
    }

    /**
     * Get report statistics for dashboard
     *
     * @param User $user
     * @return array
     */
    public function getDashboardStats(User $user): array
    {
        $query = Report::query();

        // If not admin, filter to reports concerning the user
        if (!$user->isAdmin()) {
            $query->where(function ($q) use ($user) {
                // Reports created by the user
                $q->where('reporter_id', $user->id);
                
                // OR reports assigned to user's organization
                if ($user->organization_id) {
                    $q->orWhereHas('assignments', function ($subQ) use ($user) {
                        $subQ->where('organization_id', $user->organization_id);
                    });
                }
            });
        }

        return [
            'total_reports' => (clone $query)->count(),
            'pending_reports' => (clone $query)
                ->whereHas('assignments', function ($q) {
                    $q->where('status', 'Pending');
                })
                ->count(),
            'resolved_reports' => (clone $query)
                ->whereHas('assignments', function ($q) {
                    $q->where('status', 'Resolved');
                })
                ->count(),
            'recent_reports_count' => (clone $query)
                ->where('reported_at', '>=', now()->subDays(7))
                ->count(),
        ];
    }

    /**
     * Create a new report
     *
     * @param array $reportData
     * @param User|null $user
     * @return Report
     */
    public function createReport(array $reportData, ?User $user = null): Report
    {
        DB::beginTransaction();
        
        try {
            // Generate UUID for the report
            $reportData['id'] = Str::uuid()->toString();
            
            // Set reported_at if not provided
            if (!isset($reportData['reported_at'])) {
                $reportData['reported_at'] = now();
            }
            
            // Handle anonymous reports
            if (isset($reportData['is_anonymous']) && $reportData['is_anonymous']) {
                $reportData['reporter_id'] = null;
            } elseif ($user) {
                // If user is authenticated and not anonymous, set reporter_id
                $reportData['reporter_id'] = $user->id;
                $reportData['is_anonymous'] = false;
            } else {
                // If no user and not explicitly anonymous, default to anonymous
                $reportData['is_anonymous'] = true;
                $reportData['reporter_id'] = null;
            }
            
            // Set default priority if not provided
            if (!isset($reportData['priority'])) {
                $reportData['priority'] = 'Low';
            }
            
            // Set default values for spam prevention fields
            if (!isset($reportData['spam_score'])) {
                $reportData['spam_score'] = 0.0;
            }
            if (!isset($reportData['is_spam'])) {
                $reportData['is_spam'] = false;
            }
            if (!isset($reportData['ai_severity_score'])) {
                $reportData['ai_severity_score'] = 0.0;
            }
            
            // Extract location data before creating report
            $latitude = null;
            $longitude = null;
            if (isset($reportData['latitude']) && isset($reportData['longitude'])) {
                $latitude = (float) $reportData['latitude'];
                $longitude = (float) $reportData['longitude'];
                // Remove location from reportData as we'll set it separately
                unset($reportData['location']);
            }
            
            // Extract organization_ids before creating report (not part of Report model)
            $organizationIds = $reportData['organization_ids'] ?? null;
            unset($reportData['organization_ids']);
            
            // Extract incident_types and location_types for tags
            $incidentTypes = $reportData['incident_types'] ?? null;
            unset($reportData['incident_types']);
            $locationTypes = $reportData['location_types'] ?? null;
            unset($reportData['location_types']);
            
            // Create the report
            $report = Report::create($reportData);
            
            // Set PostGIS geometry point if latitude and longitude are provided
            if ($latitude !== null && $longitude !== null) {
                DB::statement(
                    "UPDATE reports SET location = ST_SetSRID(ST_MakePoint(?, ?), 4326) WHERE id = ?",
                    [$longitude, $latitude, $report->id]
                );
                // Reload to get the updated location
                $report->refresh();
            }
            
            // Create tags for incident types
            if ($incidentTypes && is_array($incidentTypes)) {
                foreach ($incidentTypes as $type) {
                    ReportTag::create([
                        'id' => Str::uuid()->toString(),
                        'report_id' => $report->id,
                        'tag_name' => $type,
                        'confidence_score' => 1.0,
                    ]);
                }
            }
            
            // If organization_ids are provided, create report assignments
            if ($organizationIds && is_array($organizationIds)) {
                foreach ($organizationIds as $organizationId) {
                    ReportAssignment::create([
                        'id' => Str::uuid()->toString(),
                        'report_id' => $report->id,
                        'organization_id' => $organizationId,
                        'status' => 'Pending',
                    ]);
                }
            }
            
            DB::commit();

            if ($organizationIds && is_array($organizationIds)) {
                $this->sendNotificationsToOrganizations($organizationIds, $report);
            }
            
            // Reload the report with relationships
            return $report->load(['reporter', 'assignments.organization']);
            
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Helper to find users in organizations and send notifications
     */
    private function sendNotificationsToOrganizations(array $organizationIds, Report $report)
    {
        // 1. Find all users belonging to the assigned organizations
        // We assume User model has 'organization_id' based on your getDashboardReports logic
        $recipients = User::whereIn('organization_id', $organizationIds)->get();

        // 2. Send notification if recipients exist
        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new NewReportCreated($report));
        }
    }
}

