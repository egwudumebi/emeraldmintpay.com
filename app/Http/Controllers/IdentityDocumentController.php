<?php

namespace App\Http\Controllers;

use App\AuditAction;
use App\Models\IdentityCheck;
use App\Models\User;
use App\Services\AuditLog;
use App\Services\IdentityDocumentVault;
use App\StaffLane;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdentityDocumentController extends Controller
{
    /**
     * Stream a customer's decrypted ID document to reviewing staff.
     */
    public function show(Request $request, IdentityCheck $identityCheck, IdentityDocumentVault $vault, AuditLog $audit): Response
    {
        $staff = $request->user();

        abort_unless($staff instanceof User && $staff->allows(StaffLane::Review), 403);

        $document = $vault->open($identityCheck);

        abort_if($document === null, 404);

        $audit->record(
            $staff,
            $identityCheck->user,
            AuditAction::IdentityDocumentViewed,
            'Viewed the identity document for '.($identityCheck->user->name ?? 'that account').'.',
        );

        return response($document['contents'], 200, [
            'Content-Type' => $document['mime'],
            'Content-Disposition' => 'inline; filename="'.$document['filename'].'"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
