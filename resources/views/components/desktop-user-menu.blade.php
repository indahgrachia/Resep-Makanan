{{-- Menu akun di pojok kanan header (hanya untuk user yang login) --}}
<flux:dropdown position="bottom" align="end">
    <flux:profile
        :initials="auth()->user()->initials()"
        icon:trailing="chevron-down"
        data-test="sidebar-menu-button"
    />

    <flux:menu>
        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
            <flux:avatar :name="auth()->user()->name" :initials="auth()->user()->initials()" />
            <div class="grid flex-1 text-start text-sm leading-tight">
                <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                <flux:text class="truncate">{{ '@'.auth()->user()->username }}</flux:text>
            </div>
        </div>

        <flux:menu.separator />

        <flux:menu.item :href="route('dashboard')" icon="book-open">Resep Saya</flux:menu.item>
        <flux:menu.item :href="route('favorites.index')" icon="heart">Favorit Saya</flux:menu.item>
        @can('admin')
            <flux:menu.item :href="route('admin.categories.index')" icon="shield-check">Panel Admin</flux:menu.item>
        @endcan
        <flux:menu.item :href="route('profile.edit')" icon="cog-6-tooth">Pengaturan</flux:menu.item>

        <flux:menu.separator />

        <form method="POST" action="{{ route('logout') }}" class="w-full">
            @csrf
            <flux:menu.item
                as="button"
                type="submit"
                icon="arrow-right-start-on-rectangle"
                class="w-full cursor-pointer"
                data-test="logout-button"
            >
                Keluar
            </flux:menu.item>
        </form>
    </flux:menu>
</flux:dropdown>
