<?php

namespace App\Http\Controllers;

use App\Mail\InvoiceMail;
use App\Models\Research;
use App\Models\VwDetailInvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;

class MailController extends Controller
{
    public function mailVerification(Request $request) {
        $research = Research::with([
            'user',
            'map',
            'payment_type',
            'research_type',
            'usage_type',
            'lab',
            'research_lab_instrument' => [ 'instrument' ],
            'research_lab_item' => [ 'item' ],
            'research_lab_tool' => [ 'tool' ],
            'research_history' => [ 'status_submission' ],
            'invoice' => [ 'invoice_detail' ],
            'status_submission'])
        ->where('flag_aktif', 1)->where('uuid', $request->uuid)->first();
        return view('testmail', ['research' => $research]);
        // Mail::send('mail', $data, function($message) {
        //     $message->to('luthfikurniawan134@gmail.com', 'Test')->subject('Test Mail from Selva');
        //     $message->from('test@test.com','Test');
        // });
        // echo "Email Sent. Check your inbox.";
    }

    public function invoice(Request $request) {
        $invoice = VwDetailInvoice::with(['invoice_detail' => ['jenis_barang']])->where('uuid', $request->uuid)->first();
        foreach ($invoice['invoice_detail'] as $key => $value) {
            $value['tgl_penambahan_barang'] = \Carbon\Carbon::parse($value['tgl_penambahan_barang'])->locale('id')->isoFormat('DD MMMM YYYY HH.mm');
        }
        Mail::to("luthfikurniawan134@gmail.com")->send(new InvoiceMail($invoice));
    }
}