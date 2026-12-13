<?php

namespace App\Http\Controllers;

use App\Services\TelegramApi;
use Illuminate\Http\Request;

class ReminderController extends Controller
{
        public function send(Request $request, TelegramApi $telegram)
    {
        $data = $request->validate([
            'student' => 'required|string|max:120',
            'week'    => 'required|string|max:40',
            'days'    => 'required|string|max:40',
            'chat_id' => 'nullable|string|max:40',
        ]);

        $message = "Coop Tracker — late report reminder\n\n"
            . "Student: {$data['student']}\n"
            . "Report: {$data['week']}\n"
            . "Overdue by: {$data['days']}\n\n"
            . "Please submit your weekly report.";

        if ($telegram->send($message, $data['chat_id'] ?? null)) {
            return back()->with('ok', 'Reminder sent to ' . $data['student']);
        }

        return back()->with('error', 'Could not send the reminder. Check the Telegram settings.');
    }
}