<?php

namespace App\Observers\Billing;

use App\Models\Chapter;
use App\Services\Billing\UsageMeter;

class ChapterUsageObserver
{
    public function __construct(protected UsageMeter $usageMeter) {}

    /**
     * Charge credits when chapter text is generated, edited or rewritten.
     */
    public function updated(Chapter $chapter): void
    {
        if ($chapter->status === 'complete' && $chapter->wasChanged(['status', 'body'])) {
            $this->usageMeter->chargeChapter($chapter);
        }
    }
}
