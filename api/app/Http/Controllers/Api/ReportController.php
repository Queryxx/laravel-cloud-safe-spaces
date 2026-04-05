<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Report;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class ReportController extends Controller
{
    protected ReportService $reportService;

    public function __construct(
        ReportService $reportService
    ) {
        $this->reportService = $reportService;
    }

    /**
     * Dashboard reports
     */
    public function getReports(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated',
                ], 401);
            }

            $limit = null;
            if (!$user->isAdmin()) {
                $limit = min(max((int) $request->input('limit', 20), 1), 100);
            }

            $reports = $this->reportService->getDashboardReports($user, $limit);
            $stats = $this->reportService->getDashboardStats($user);

            return response()->json([
                'success' => true,
                'data' => [
                    'reports' => $reports->map(fn ($report) => [
                        'id' => $report->id,
                        'description' => $report->description,
                        'incident_date' => $report->incident_date?->toIso8601String(),
                        'reported_at' => $report->reported_at?->toIso8601String(),
                        'is_anonymous' => $report->is_anonymous,
                        'reporter' => $report->is_anonymous ? null : [
                            'id' => $report->reporter?->id,
                            'first_name' => $report->reporter?->first_name,
                            'last_name' => $report->reporter?->last_name,
                        ],
                        'location' => [
                            'latitude' => $report->latitude,
                            'longitude' => $report->longitude,
                            'landmark' => $report->landmark,
                            'location_text' => $report->location_text,
                        ],
                        'ai_analysis' => [
                            'summary' => $report->ai_summary,
                            'severity_score' => $report->ai_severity_score,
                            'priority' => $report->priority,
                        ],
                        'assignments' => $report->assignments->map(fn ($assignment) => [
                            'id' => $assignment->id,
                            'organization_id' => $assignment->organization_id,
                            'organization_name' => $assignment->organization?->name,
                            'status' => $assignment->status,
                            'assigned_at' => $assignment->assigned_at?->toIso8601String(),
                        ]),
                    ]),
                    'statistics' => $stats,
                    'user_type' => $user->isAdmin() ? 'admin' : $user->role,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('Dashboard error', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to load dashboard',
            ], 500);
        }
    }

    /**
     * Create report
     */
    public function addReport(Request $request)
    {
        try {
            $user = $request->user();

            $validated = $request->validate([
                'description' => 'required|string|max:10000',
                'incident_date' => 'required|date',
                'is_anonymous' => 'nullable|boolean',
                'latitude' => 'nullable|numeric|between:-90,90',
                'longitude' => 'nullable|numeric|between:-180,180',
                'landmark' => 'nullable|string|max:255',
                'location_text' => 'nullable|string|max:500',
                'priority' => 'nullable|in:Low,Medium,High,Critical',
                'organization_ids' => 'nullable|array',
                'organization_ids.*' => 'uuid|exists:organizations,id',
                'incident_types' => 'nullable|array',
                'incident_types.*' => 'string',
                'location_types' => 'nullable|array',
                'location_types.*' => 'string',
            ]);

            $report = $this->reportService->createReport($validated, $user);

            $this->logAuditAction(
                $request,
                $user?->id,
                'REPORT_CREATED',
                [
                    'report_id' => $report->id,
                    'priority' => $report->priority,
                ],
                $report->id
            );

            /**
             * Send push notification via Firebase Cloud Messaging (FCM)
             * Topic-based → mobile apps subscribe to `reports_new`
             */
            try {
                $message = CloudMessage::withTarget('topic', 'reports_new')
                    ->withNotification(
                        Notification::create(
                            'New Incident Report',
                            'Priority: ' . ($report->priority ?? 'Not specified')
                        )
                    )
                    ->withData([
                        'type' => 'NEW_REPORT',
                        'report_id' => $report->id,
                        'priority' => (string) $report->priority,
                    ]);

                app('firebase.messaging')->send($message);
            } catch (\Throwable $e) {
                Log::warning('FCM notification failed (non-blocking)', [
                    'report_id' => $report->id,
                    'message' => $e->getMessage(),
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Report created successfully',
                'data' => [
                    'id' => $report->id,
                    'priority' => $report->priority,
                ],
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
            ], 422);

        } catch (\Throwable $e) {
            Log::error('Add report error', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create report',
            ], 500);
        }
    }

    /**
     * Public report status lookup
     */
    public function getReportStatus(string $trackingId)
    {
        $report = Report::with('assignments.organization')->find($trackingId);

        if (!$report) {
            return response()->json([
                'success' => false,
                'message' => 'Report not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'tracking_id' => $report->id,
                'status' => $this->getOverallStatus($report),
                'priority' => $report->priority,
                'reported_at' => $report->reported_at?->toIso8601String(),
                'assignments' => $report->assignments->map(fn ($a) => [
                    'organization_name' => $a->organization?->name,
                    'status' => $a->status,
                    'assigned_at' => $a->assigned_at?->toIso8601String(),
                ]),
            ],
        ]);
    }

    protected function getOverallStatus(Report $report): string
    {
        $statuses = $report->assignments->pluck('status')->toArray();

        return match (true) {
            in_array('Resolved', $statuses) => 'Resolved',
            in_array('Under_Review', $statuses) => 'Under_Review',
            in_array('Dismissed', $statuses) => 'Dismissed',
            default => 'Pending',
        };
    }

    protected function logAuditAction(
        Request $request,
        ?string $actorId,
        string $action,
        array $metadata = [],
        ?string $reportId = null
    ): void {
        try {
            AuditLog::create([
                'report_id' => $reportId,
                'actor_id' => $actorId,
                'action' => $action,
                'metadata' => $metadata,
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Audit log failed', [
                'message' => $e->getMessage(),
            ]);
        }
    }
}