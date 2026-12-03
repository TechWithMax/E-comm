<x-admin.layout title="Team & roles">
    <x-admin.page-header eyebrow="Access" title="Team & roles" description="Grant staff the access they need. Only Super Administrators can manage team members.">
        <x-slot name="actions">
            <a href="{{ route('admin.users.create') }}" class="bg-ink px-5 py-2.5 text-xs font-semibold text-white hover:bg-rose">New team member</a>
        </x-slot>
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-5 rounded-xl border border-black/5 bg-white/70 p-4">
        <div class="grid gap-3 md:grid-cols-4">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search name or email" class="border-black/10 bg-white text-sm focus:border-rose focus:ring-rose md:col-span-2">
            <select name="role_id" class="border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                <option value="">All roles</option>
                @foreach($roles as $role)
                    <option value="{{ $role->id }}" @selected($roleId === $role->id)>{{ $role->name }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-ink px-4 py-2 text-xs font-semibold text-white hover:bg-rose">Filter</button>
                <a href="{{ route('admin.users.index') }}" class="border border-black/10 px-3 py-2 text-xs text-black/45 hover:text-ink">Clear</a>
            </div>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-black/5 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-black/5 text-sm">
                <thead class="bg-black/[0.02] text-left text-[10px] font-semibold uppercase tracking-wider text-black/40">
                    <tr>
                        <th class="px-6 py-3">Person</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Joined</th>
                        <th class="px-6 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black/5">
                    @forelse($users as $user)
                        <tr>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-cream text-xs font-semibold">{{ str($user->name)->substr(0, 1)->upper() }}</div>
                                    <div>
                                        <p class="font-medium">{{ $user->name }}</p>
                                        <p class="mt-0.5 text-xs text-black/40">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-xs">{{ $user->role?->name ?? 'No role' }}</td>
                            <td class="px-4 py-4">
                                <span class="inline-flex rounded-full border px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider {{ $user->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-rose/20 bg-rose/10 text-rose' }}">
                                    {{ $user->is_active ? 'Active' : 'Suspended' }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-xs text-black/45">{{ $user->created_at->format('M j, Y') }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.users.edit', $user) }}" class="text-xs font-medium hover:text-rose">Edit access</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-14 text-center text-sm text-black/45">No team members match those filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="border-t border-black/5 px-6 py-4">{{ $users->links() }}</div>
        @endif
    </div>
</x-admin.layout>
