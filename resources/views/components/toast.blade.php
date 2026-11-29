{{--
    Toast notifikasi.
    Cara memunculkan toast:
    1. Dari Controller : return redirect()->...->with('toast', ['type' => 'success', 'message' => 'Tersimpan!']);
    2. Dari JavaScript : window.toast('Tersimpan!', 'success');
    3. Dari Livewire   : $this->dispatch('toast', type: 'success', message: 'Tersimpan!');
    Tipe: success | error | info
--}}
@php
    // Toast dari flash session (dikirim controller lewat ->with('toast', [...]))
    $initial = session()->has('toast') ? [session('toast')] : [];
@endphp

<div
    x-data="toastStack(@js($initial))"
    x-on:toast.window="push($event.detail)"
    class="pointer-events-none fixed inset-x-0 bottom-4 z-[60] flex flex-col items-center gap-2 px-4 sm:inset-x-auto sm:right-4 sm:items-end"
    role="status"
    aria-live="polite"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-show="toast.visible"
            x-transition:leave="transition duration-200 ease-in"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-2"
            class="surface pointer-events-auto flex w-full max-w-sm animate-toast-in items-start gap-3 border-l-4 px-4 py-3 shadow-card-hover"
            :class="{
                'border-pandan': toast.type === 'success',
                'border-cabai': toast.type === 'error',
                'border-terakota': toast.type === 'info',
            }"
        >
            <span
                class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full text-sm font-bold text-white"
                :class="{
                    'bg-pandan': toast.type === 'success',
                    'bg-cabai': toast.type === 'error',
                    'bg-terakota': toast.type === 'info',
                }"
                x-text="toast.type === 'success' ? '✓' : (toast.type === 'error' ? '!' : 'i')"
                aria-hidden="true"
            ></span>

            <p class="flex-1 text-sm font-medium" x-text="toast.message"></p>

            <button
                type="button"
                class="-m-1 rounded-md p-1 text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200"
                x-on:click="dismiss(toast.id)"
                aria-label="Tutup notifikasi"
            >
                <flux:icon.x-mark variant="mini" />
            </button>
        </div>
    </template>
</div>
