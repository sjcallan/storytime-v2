<?php

namespace App\Observers\Billing;

use App\Enums\ImageStatus;
use App\Models\Image;
use App\Services\Billing\UsageMeter;

class ImageUsageObserver
{
    public function __construct(protected UsageMeter $usageMeter) {}

    /**
     * Charge credits when a generation finishes. Uploads are created already complete and are never charged.
     */
    public function updated(Image $image): void
    {
        if ($image->status === ImageStatus::Complete && $image->wasChanged(['status', 'image_url'])) {
            $this->usageMeter->chargeImage($image);
        }
    }
}
