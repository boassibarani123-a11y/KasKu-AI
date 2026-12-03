<?php

namespace App\Policies;

use App\Policies\Concerns\OwnsWorkspaceRecords;

class WalletPolicy
{
    use OwnsWorkspaceRecords;
}
