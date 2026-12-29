<?php

declare(strict_types=1);

namespace App\Services\ZeroTrust;

use App\Models\ExternalSession;

class ExternalSessionContext
{
    private ?ExternalSession $session = null;

    public function set(?ExternalSession $session): void
    {
        $this->session = $session;
    }

    public function session(): ?ExternalSession
    {
        return $this->session;
    }

    public function companyId(): ?int
    {
        return $this->session?->company_id;
    }

    public function contactId(): ?int
    {
        return $this->session?->contact_id;
    }

    public function sessionUuid(): ?string
    {
        return $this->session?->uuid;
    }
}
