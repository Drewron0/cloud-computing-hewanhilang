<?php

namespace App\Jobs;

use App\Mail\AnimalReportMail;
use App\Models\Animal;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class SendAnimalReportReceipt implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $animalId)
    {
        $this->onConnection('database')->onQueue('report-receipts')->beforeCommit();
    }

    public function handle(): void
    {
        $animal = Animal::find($this->animalId);
        if (! $animal || $animal->receipt_status !== 'pending') {
            return;
        }

        if (Mail::to($animal->email)->send(new AnimalReportMail($animal)) === null) {
            throw new RuntimeException('Report receipt was not accepted by the mail transport.');
        }

        $animal->forceFill(['receipt_status' => 'sent'])->save();
    }

    public function failed(?Throwable $exception): void
    {
        Animal::whereKey($this->animalId)->where('receipt_status', 'pending')->update(['receipt_status' => 'failed']);
    }
}
