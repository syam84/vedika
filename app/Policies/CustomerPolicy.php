<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy extends Policy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->inOrganization($user, $customer)
            && Customer::query()->visibleTo($user)->whereKey($customer->id)->exists();
    }
}
