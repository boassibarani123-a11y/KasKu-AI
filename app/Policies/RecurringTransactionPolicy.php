<?php

namespace App\Policies;

use App\Policies\Concerns\OwnsWorkspaceRecords;

class RecurringTransactionPolicy
{
    use OwnsWorkspaceRecords;
}
