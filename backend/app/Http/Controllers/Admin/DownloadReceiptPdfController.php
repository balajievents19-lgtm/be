<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InvoiceReceipt;
use App\Support\Billing\CustomerReceiptDocument;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class DownloadReceiptPdfController extends Controller
{
    public function __invoke(Request $request, InvoiceReceipt $receipt, CustomerReceiptDocument $document): Response
    {
        Gate::authorize('view', $receipt);

        $html = $document->html($receipt);

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$receipt->number.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
