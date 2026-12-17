<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Center;
use App\Services\Centers\CenterExport;
use App\Support\CenterContext;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CenterExportController extends Controller
{
    /** A center administrator takes a copy of their own center. */
    public function own(CenterExport $export): StreamedResponse
    {
        $id = CenterContext::restrictedId();
        abort_unless($id, 403);

        return $this->send($export, Center::findOrFail($id));
    }

    /** Platform staff take a copy of any center. */
    public function center(Center $center, CenterExport $export): StreamedResponse
    {
        abort_if($center->is_mother, 404);

        return $this->send($export, $center);
    }

    private function send(CenterExport $export, Center $center): StreamedResponse
    {
        AuditLog::record('center.exported', subject: $center);

        return $export->download($center);
    }
}