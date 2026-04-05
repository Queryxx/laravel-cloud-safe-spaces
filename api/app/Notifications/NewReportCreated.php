<?php

namespace App\Notifications;

use App\Models\Report;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Fcm\FcmChannel;

// FIX: Import FcmMessage from the parent namespace
use NotificationChannels\Fcm\FcmMessage; 

// The 'Notification' resource IS inside Resources, so this one stays:
use NotificationChannels\Fcm\Resources\Notification as FcmNotification; 

class NewReportCreated extends Notification
{
    use Queueable;

    protected $report;

    public function __construct(Report $report)
    {
        $this->report = $report;
    }

    public function via($notifiable)
    {
        return [FcmChannel::class];
    }

    public function toFcm($notifiable)
    {
        return FcmMessage::create()
            // CHANGE 1: Use 'data' instead of 'setData'
            ->data([
                'report_id' => (string) $this->report->id,
                'priority' => $this->report->priority,
            ])
            // CHANGE 2: Use 'notification' instead of 'setNotification'
            ->notification(
                FcmNotification::create()
                    // CHANGE 3: Use 'title' and 'body' instead of 'setTitle'/'setBody'
                    ->title('New Report Received')
                    ->body("A new {$this->report->priority} priority report has been submitted.")
            );
    }
}