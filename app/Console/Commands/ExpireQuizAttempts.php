<?php

namespace App\Console\Commands;

use App\Services\AttemptService;
use Illuminate\Console\Command;

class ExpireQuizAttempts extends Command
{
    protected $signature = 'brainbox:expire-attempts';

    protected $description = 'Finalize quiz attempts whose time has expired';

    public function handle(AttemptService $attemptService): int
    {
        $count = $attemptService->expireOverdueAttempts();

        $this->info("Finalized {$count} expired quiz attempt(s).");

        return self::SUCCESS;
    }
}

