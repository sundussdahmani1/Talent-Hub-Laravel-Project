<?php

namespace App\Services;

use App\Models\Company;
use App\Models\JobOffer;

class OfferFeed
{
    public static function item(Company $company, JobOffer $o): array
    {
        return [
            'id' => $o->id,
            'title' => $o->title,
            'url' => route('career.show', [$company->slug, $o->slug]),
            'apply_url' => route('career.show', [$company->slug, $o->slug]).'#postuler',
            'api_apply_url' => url('/api/v1/offers/'.$o->id.'/applications'),
            'location' => $o->location,
            'remote' => $o->remote ? 'oui' : 'non',
            'contract' => $o->contract_type,
            'salary_min' => $o->salary_min,
            'salary_max' => $o->salary_max,
            'description' => strip_tags($o->description),
            'published_at' => optional($o->published_at)->toIso8601String(),
            'closes_at' => optional($o->closes_at)->toDateString(),
        ];
    }
}
