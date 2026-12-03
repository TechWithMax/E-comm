@php($editing = $user->exists)

<x-admin.layout :title="$editing ? 'Edit team member' : 'New team member'">
    <x-admin.page-header
        eyebrow="Access"
        :title="$editing ? 'Edit team member' : 'New team member'"
        :description="$editing ? 'Adjust role, account status or reset the password.' : 'Create staff credentials and assign the narrowest role that fits their work.'"
    >
        <x-slot name="actions">
            <a href="{{ route('admin.users.index') }}" class="border border-black/15 px-5 py-2.5 text-xs font-semibold hover:border-ink">Cancel</a>
        </x-slot>
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="grid gap-6 xl:grid-cols-3">
        @csrf
        @if($editing)
            @method('PUT')
        @endif

        <section class="rounded-2xl border border-black/5 bg-white p-6 xl:col-span-2">
            <h3 class="font-display text-2xl">Account details</h3>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Full name</label>
                    <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose @error('name') border-rose @enderror">
                    @error('name')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="email" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose @error('email') border-rose @enderror">
                    @error('email')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Password {{ $editing ? '(optional)' : '' }}</label>
                    <input id="password" name="password" type="password" {{ $editing ? '' : 'required' }} class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose @error('password') border-rose @enderror">
                    <p class="mt-1 text-[10px] text-black/35">{{ $editing ? 'Leave blank to keep the current password.' : 'At least 10 characters.' }}</p>
                    @error('password')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose">
                </div>
            </div>
        </section>

        <div class="space-y-6">
            <section class="rounded-2xl border border-black/5 bg-white p-6">
                <h3 class="font-display text-2xl">Role & status</h3>
                <div class="mt-5 space-y-5">
                    <div>
                        <label for="role_id" class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-black/45">Role</label>
                        <select id="role_id" name="role_id" required class="w-full border-black/10 bg-white text-sm focus:border-rose focus:ring-rose @error('role_id') border-rose @enderror">
                            <option value="">Choose a role</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" @selected((int) old('role_id', $user->role_id) === $role->id)>{{ $role->name }}</option>
                            @endforeach
                        </select>
                        @error('role_id')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                    </div>
                    <label class="flex items-start gap-3 text-sm">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true)) class="mt-0.5 rounded border-black/20 text-rose focus:ring-rose">
                        <span>
                            <span class="block font-medium">Account active</span>
                            <span class="mt-0.5 block text-xs text-black/45">Suspended accounts cannot sign in or use the administration.</span>
                        </span>
                    </label>
                    @error('is_active')<p class="mt-1 text-xs text-rose">{{ $message }}</p>@enderror
                </div>
            </section>

            <section class="rounded-2xl border border-black/5 bg-cream/60 p-5 text-xs text-black/55">
                <p class="font-semibold uppercase tracking-wider text-black/40">Least privilege</p>
                <p class="mt-2 leading-relaxed">Inventory Managers only manage stock. Order Managers only process orders. Store Administrators run the catalogue but cannot manage staff.</p>
            </section>

            <button type="submit" class="w-full bg-ink px-5 py-3 text-sm font-semibold text-white hover:bg-rose">{{ $editing ? 'Save access' : 'Create team member' }}</button>
        </div>
    </form>
</x-admin.layout>
