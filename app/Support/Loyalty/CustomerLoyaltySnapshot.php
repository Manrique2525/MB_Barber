<?php

namespace App\Support\Loyalty;

final readonly class CustomerLoyaltySnapshot
{
    public const STATUS_READY = 'ready';

    public const STATUS_NO_CARD = 'no_card';

    public const STATUS_NO_ACCOUNT = 'no_account';

    public const STATUS_PROGRAM_INACTIVE = 'program_inactive';

    public const STATUS_UNAVAILABLE = 'unavailable';

    public function __construct(
        public string $status,
        public ?array $program,
        public ?array $summary,
        public array $history,
        public string $notice,
    ) {}

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'program' => $this->program,
            'summary' => $this->summary,
            'history' => $this->history,
            'notice' => $this->notice,
        ];
    }
}
