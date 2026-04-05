<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/test-fcm', function () {
    // 1. Capture the failure event so we can see it
    $errors = [];
    Event::listen(NotificationFailed::class, function ($event) use (&$errors) {
        $errors[] = $event->data;
    });

    // 2. Setup Dummy Data
    $user = new \App\Models\User();
    $user->id = 1;
    $user->fcm_token = 'TEST-TOKEN-THIS-SHOULD-FAIL'; 
    
    $report = new \App\Models\Report();
    $report->id = Str::uuid();
    $report->priority = 'High';

    // 3. Send
    // IMPORTANT: If your notification class has "use Queueable", 
    // it might not fail immediately unless you change your queue driver to 'sync'.
    $user->notifyNow(new \App\Notifications\NewReportCreated($report));

    // 4. Output results
    if (count($errors) > 0) {
        return response()->json([
            'status' => 'Connection Successful (Google Replied)',
            'google_response' => 'Google rejected the token as expected.',
            'raw_error' => $errors
        ]);
    }

    return response()->json([
        'status' => 'Sent',
        'message' => 'No errors detected. If the token was real, this would have arrived.',
    ]);
});