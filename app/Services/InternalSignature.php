<?php

namespace App\Services;

use App\Contracts\SignatureProvider;
use App\Models\Application;
use App\Support\Audit;

class InternalSignature implements SignatureProvider
{
    public function sign(Application $application, string $signerName, string $ipHash): void
    {
        $application->update(['offer_signed_at' => now(), 'offer_signature_name' => $signerName]);
        Audit::log('offer.signed', $application, ['ip_hash' => $ipHash, 'provider' => 'internal']);
    }
}
