<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\User;

/** Find-or-create a customer inside ONE organization (email first, then phone). */
class CustomerResolver
{
    public function resolve(int $organizationId, array $data, ?User $portalUser = null): Customer
    {
        $email = isset($data['email']) && $data['email'] ? strtolower(trim($data['email'])) : null;
        $phone = isset($data['phone']) && $data['phone'] ? trim($data['phone']) : null;

        $query = fn () => Customer::withoutGlobalScopes()->where('organization_id', $organizationId);

        $customer = $email ? $query()->where('email', $email)->first() : null;
        $customer ??= $phone ? $query()->where('phone', $phone)->first() : null;

        if (! $customer) {
            $customer = new Customer(['name' => trim($data['name']), 'email' => $email, 'phone' => $phone]);
            $customer->organization_id = $organizationId;
            $customer->save();
        } else {
            $customer->fill(array_filter([
                'email' => $customer->email ?: $email,
                'phone' => $customer->phone ?: $phone,
            ]))->save();
        }

        // Link to the portal account only when it is the same verified identity (same email).
        if ($portalUser && ! $customer->user_id && $email && strtolower($portalUser->email) === $email) {
            $customer->forceFill(['user_id' => $portalUser->id])->save();
        }

        return $customer;
    }
}
