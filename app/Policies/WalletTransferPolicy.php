<?php

namespace App\Policies;

use App\Policies\Concerns\OwnsWorkspaceRecords;

class WalletTransferPolicy
{
    use OwnsWorkspaceRecords;
}
