<?php

namespace App\Http\Controllers;

use App\Services\Inbox;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = Inbox::visible();
        Inbox::markAll(auth()->user(), sessionForGuests: true);

        return view('notifications.index', compact('notifications'));
    }
}
