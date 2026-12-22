<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The notification page of the admin and the customer: GET /notifications */
class AlertController extends Controller
{
    public function index(Request $request): View
    {
        // Only MY notifications, newest first
        $alerts = Alert::where('user_id', $request->user()->id)->orderByDesc('id')->limit(50)->get();

        // They are seen now. $alerts was loaded before, so the new ones are still highlighted this time.
        Alert::where('user_id', $request->user()->id)->update(['is_read' => true]);

        return view('notifications', ['alerts' => $alerts]);
    }
}
