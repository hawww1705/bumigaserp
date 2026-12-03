<?php

namespace App\Http\Controllers;

use App\Models\Quotation;
use App\Presenters\ExternalQuotationPresenter;
use Illuminate\View\View;

/**
 * Controller TERPISAH khusus tampilan EKSTERNAL (klien/vendor).
 * TIDAK PERNAH mengirimkan model Quotation utuh ataupun field harga beli/biaya/margin/untung ke Blade.
 */
class ExternalQuotationController extends Controller
{
    public function __construct(
        private readonly ExternalQuotationPresenter $presenter
    ) {
    }

    public function show(Quotation $quotation): View
    {
        $this->authorize('viewExternal', $quotation);

        $externalData = $this->presenter->present($quotation);

        return view('quotations.external', [
            'data' => $externalData,
        ]);
    }
}
