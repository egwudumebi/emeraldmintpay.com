<?php

namespace App\Http\Controllers;

use App\Http\Requests\CookiePreferenceRequest;
use App\Http\Requests\NewsletterRequest;
use App\LegalDocuments;
use App\LegalPack;
use App\Services\OperatingStatus;
use App\Support\LegalDocumentPdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PageController extends Controller
{
    public function banking(OperatingStatus $status): View
    {
        return view('pages.banking', [
            'accounts' => $status->component('accounts'),
            'transfers' => $status->component('transfers'),
        ]);
    }

    public function yields(): View
    {
        return view('pages.yields');
    }

    public function cards(OperatingStatus $status): View
    {
        return view('pages.cards', [
            'cards' => $status->component('cards'),
        ]);
    }

    public function security(): View
    {
        return view('pages.security');
    }

    public function company(): View
    {
        return view('pages.company');
    }

    public function whitepaper(): View
    {
        return view('pages.whitepaper');
    }

    public function developers(): View
    {
        return view('pages.developers');
    }

    public function terms(): View
    {
        return $this->legalDocument('terms');
    }

    public function privacy(): View
    {
        return $this->legalDocument('privacy');
    }

    public function fees(): View
    {
        return $this->legalDocument('fees');
    }

    /**
     * Download a legal agreement document as a formatted PDF.
     */
    public function downloadLegal(string $document): Response
    {
        $legal = LegalDocuments::find($document);

        abort_if($legal === null, 404);

        $pdf = LegalDocumentPdf::render(
            $legal['title'],
            $legal['summary'],
            LegalPack::VERSION,
            array_map(
                fn (array $section, int $index): array => [
                    'heading' => ($index + 1).'. '.$section['heading'],
                    'lines' => LegalDocuments::lines($section),
                ],
                $legal['sections'],
                array_keys($legal['sections']),
            ),
        );

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$legal['filename'].'"',
            'Content-Length' => (string) strlen($pdf),
        ]);
    }

    private function legalDocument(string $key): View
    {
        $document = LegalDocuments::find($key);

        abort_if($document === null, 404);

        return view('pages.legal-document', [
            'document' => $document,
            'version' => LegalPack::VERSION,
            'effectiveDate' => LegalDocuments::effectiveDate(),
        ]);
    }

    public function cookies(Request $request): View
    {
        $preference = $request->session()->get('emerald-mint.cookies', 'essential');

        return view('pages.cookies', [
            'preference' => $preference === 'all' ? 'all' : 'essential',
        ]);
    }

    /**
     * Remember a cookie choice for this preview session.
     */
    public function updateCookies(CookiePreferenceRequest $request): RedirectResponse
    {
        $request->session()->put('emerald-mint.cookies', $request->string('preference')->toString());

        return back()->with('status', 'Cookie preference saved for this preview session.');
    }

    /**
     * Accept a preview signup without storing the address.
     */
    public function updates(NewsletterRequest $request): RedirectResponse
    {
        return back()->with('newsletter', 'You are on the preview list. That address was not stored.');
    }
}
