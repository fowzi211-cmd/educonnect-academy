<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Support\CenterContext;
use Illuminate\Http\RedirectResponse;

class CenterEntryController extends Controller
{
    /** Stop working inside a center and go back to the platform. */
    public function leave(): RedirectResponse
    {
        if (CenterContext::isActingAsCenter()) {
            AuditLog::record('center.left');
        }

        session()->forget(CenterContext::SESSION_KEY);
        CenterContext::flush();

        return redirect()->route('admin.centers');
    }
}