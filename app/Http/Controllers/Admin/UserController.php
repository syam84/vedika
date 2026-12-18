<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()->where('organization_id', $request->user()->organization_id)
            ->where('role', '!=', UserRole::Customer->value)
            ->with('venues:id,name')->orderBy('role')->orderBy('name')->get();

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.form', ['member' => new User(['role' => UserRole::BookingStaff, 'is_active' => true]), 'venues' => Venue::query()->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);
        $data = $this->validated($request);

        $member = new User(collect($data)->except('venues')->all());
        $member->organization_id = $request->user()->organization_id;
        $member->save();
        $member->venues()->sync($this->venueIds($data));

        return redirect()->route('admin.users.index')->with('status', "{$member->name} added to the team.");
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.users.form', ['member' => $user->load('venues'), 'venues' => Venue::query()->orderBy('name')->get()]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);
        $data = $this->validated($request, $user);

        if ($user->is($request->user())) {
            unset($data['role'], $data['is_active']); // cannot demote or lock yourself out
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update(collect($data)->except('venues')->all());
        $user->venues()->sync($this->venueIds($data));

        return redirect()->route('admin.users.index')->with('status', 'Team member updated.');
    }

    private function validated(Request $request, ?User $member = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($member?->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in(array_keys(UserRole::staffOptions()))],
            'is_active' => ['nullable', 'boolean'],
            'password' => [$member ? 'nullable' : 'required', Password::defaults()],
            'venues' => ['array'],
            // Only venues of the admin's own organization can be assigned.
            'venues.*' => ['integer', Rule::exists('venues', 'id')->where('organization_id', $request->user()->organization_id)],
        ]) + ['is_active' => $request->boolean('is_active')];
    }

    private function venueIds(array $data): array
    {
        return ($data['role'] ?? null) === UserRole::OrgAdmin->value ? [] : ($data['venues'] ?? []);
    }
}
