/**
 * JavaScript utama "Resep Masakan".
 *
 * Alpine.js sudah dimuat otomatis oleh Livewire, jadi TIDAK perlu di-import/instal ulang.
 * Kita cukup mendaftarkan komponen Alpine saat event "alpine:init".
 */

/** Ambil token CSRF dari <meta name="csrf-token"> (lihat partials/head.blade.php). */
const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

/**
 * Format takaran agar enak dibaca: 1.5 → "1½", 0.25 → "¼", 150 → "150".
 * - Di bawah 10: dibulatkan ke kelipatan ¼ terdekat (takaran dapur).
 * - 10 ke atas : dibulatkan ke bilangan bulat (mis. gram/ml).
 */
const formatQuantity = (value) => {
    if (value >= 10) {
        return Math.round(value).toLocaleString('id-ID');
    }

    const quarter = Math.round(value * 4) / 4;

    if (quarter === 0) {
        return value.toLocaleString('id-ID', { maximumFractionDigits: 2 });
    }

    const whole = Math.floor(quarter);
    const symbol = { 0.25: '¼', 0.5: '½', 0.75: '¾' }[quarter - whole] ?? '';

    return whole === 0 ? symbol : `${whole}${symbol}`;
};

/**
 * Helper global untuk memunculkan toast dari mana saja:
 *   window.toast('Resep tersimpan!', 'success')   // success | error | info
 */
window.toast = (message, type = 'success') => {
    window.dispatchEvent(new CustomEvent('toast', { detail: { message, type } }));
};

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    /**
     * Tumpukan toast di pojok layar (komponen <x-toast>).
     */
    Alpine.data('toastStack', (initial = []) => ({
        toasts: [],
        nextId: 1,

        init() {
            initial.forEach((toast) => this.push(toast));
        },

        push({ message, type = 'success' }) {
            if (!message) {
                return;
            }

            const id = this.nextId++;
            this.toasts.push({ id, message, type, visible: true });
            setTimeout(() => this.dismiss(id), 4000);
        },

        dismiss(id) {
            const toast = this.toasts.find((item) => item.id === id);

            if (!toast) {
                return;
            }

            toast.visible = false;
            // Tunggu animasi keluar selesai, lalu hapus dari daftar.
            setTimeout(() => {
                this.toasts = this.toasts.filter((item) => item.id !== id);
            }, 250);
        },
    }));

    /**
     * Tombol favorit (komponen <x-favorite-button>).
     * "Optimistic update": tampilan langsung berubah, lalu disinkronkan dengan jawaban server.
     */
    Alpine.data('favoriteButton', ({ url, favorited }) => ({
        favorited,
        busy: false,
        popping: false,

        async toggle() {
            if (this.busy) {
                return;
            }

            const previous = this.favorited;
            this.busy = true;
            this.favorited = !previous;

            if (this.favorited) {
                this.popping = true;
                setTimeout(() => (this.popping = false), 450);
            }

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (response.status === 401) {
                    window.location.href = '/login';
                    return;
                }

                if (!response.ok) {
                    const messages = {
                        403: 'Verifikasi email kamu dulu untuk menyimpan favorit.',
                        419: 'Sesi kedaluwarsa. Muat ulang halaman, ya.',
                        429: 'Pelan-pelan dulu, coba lagi sebentar lagi.',
                    };
                    throw new Error(messages[response.status] ?? 'Gagal menyimpan favorit. Coba lagi, ya.');
                }

                const data = await response.json();
                this.favorited = data.favorited;
                window.toast(data.message, 'success');

                // Beri tahu komponen lain (mis. halaman Favorit Saya / jumlah penyimpan) bahwa status berubah.
                this.$dispatch('favorite-toggled', { url, favorited: data.favorited, count: data.count });
            } catch (error) {
                this.favorited = previous;
                window.toast(error.message, 'error');
            } finally {
                this.busy = false;
            }
        },
    }));

    /**
     * Form resep bertahap: 1 Info → 2 Bahan → 3 Langkah → 4 Pratinjau.
     * Semua langkah berada di SATU <form>, jadi hanya ada satu kali submit ke server.
     */
    Alpine.data('recipeForm', ({ state, categories, difficulties, initialStep = 1, maxImageKb = 2048 }) => {
        let nextKey = 1;
        const withKey = (row) => ({ ...row, key: nextKey++ }); // key unik untuk x-for

        return {
            step: initialStep,
            furthest: initialStep,
            submitting: false,

            // Langkah 1: Info
            title: state.title,
            category_id: state.category_id,
            description: state.description,
            cooking_time: state.cooking_time,
            servings: state.servings,
            difficulty: state.difficulty,
            imagePreview: state.image_url,
            hadImage: Boolean(state.image_url),
            removeImage: false,
            imageError: '',

            // Langkah 2 & 3: baris dinamis
            ingredients: state.ingredients.map(withKey),
            steps: state.steps.map(withKey),

            categories,
            difficulties,

            get categoryLabel() {
                const category = this.categories.find((item) => String(item.id) === String(this.category_id));
                return category ? `${category.icon} ${category.name}` : '—';
            },

            get filledIngredients() {
                return this.ingredients.filter((row) => row.name.trim() !== '');
            },

            get filledSteps() {
                return this.steps.filter((row) => row.instruction.trim() !== '');
            },

            // ------------------------- Navigasi langkah -------------------------
            goTo(target) {
                if (target <= this.furthest) {
                    this.step = target;
                }
            },

            next() {
                if (!this.validatePanel(this.step)) {
                    return;
                }
                this.step++;
                this.furthest = Math.max(this.furthest, this.step);
                this.$nextTick(() => this.$root.scrollIntoView({ behavior: 'smooth', block: 'start' }));
            },

            prev() {
                this.step = Math.max(1, this.step - 1);
            },

            /** Cek validasi HTML5 (required, min, max, ...) untuk satu panel. */
            validatePanel(panelNumber) {
                const panel = this.$refs[`panel${panelNumber}`];
                if (!panel) {
                    return true;
                }

                for (const field of panel.querySelectorAll('input, select, textarea')) {
                    if (!field.checkValidity()) {
                        this.step = panelNumber;
                        this.$nextTick(() => field.reportValidity());
                        return false;
                    }
                }

                return true;
            },

            submit(event) {
                // Validasi ulang panel 1–3 sebelum benar-benar dikirim.
                for (const panelNumber of [1, 2, 3]) {
                    if (!this.validatePanel(panelNumber)) {
                        event.preventDefault();
                        return;
                    }
                }
                this.submitting = true;
            },

            // ------------------------- Bahan -------------------------
            addIngredient() {
                this.ingredients.push(withKey({ name: '', quantity: '', unit: '' }));
                this.$nextTick(() => this.$refs.ingredientList?.querySelector('li:last-child input')?.focus());
            },

            removeIngredient(index) {
                if (this.ingredients.length > 1) {
                    this.ingredients.splice(index, 1);
                }
            },

            // ------------------------- Langkah -------------------------
            addStep() {
                this.steps.push(withKey({ instruction: '', timer_minutes: '' }));
                this.$nextTick(() => this.$refs.stepList?.querySelector('li:last-child textarea')?.focus());
            },

            removeStep(index) {
                if (this.steps.length > 1) {
                    this.steps.splice(index, 1);
                }
            },

            /** Pindahkan baris ke atas (-1) atau ke bawah (+1). */
            move(list, index, direction) {
                const target = index + direction;
                if (target < 0 || target >= list.length) {
                    return;
                }
                const [item] = list.splice(index, 1);
                list.splice(target, 0, item);
            },

            // ------------------------- Foto -------------------------
            previewImage(event) {
                const file = event.target.files[0];
                this.imageError = '';

                if (!file) {
                    return;
                }

                if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                    this.imageError = 'Foto harus berformat JPG, PNG, atau WEBP.';
                    event.target.value = '';
                    return;
                }

                if (file.size > maxImageKb * 1024) {
                    this.imageError = 'Ukuran foto maksimal 2 MB.';
                    event.target.value = '';
                    return;
                }

                if (this.imagePreview?.startsWith('blob:')) {
                    URL.revokeObjectURL(this.imagePreview);
                }
                this.imagePreview = URL.createObjectURL(file);
                this.removeImage = false;
            },

            clearImage() {
                this.$refs.imageInput.value = '';
                this.imagePreview = null;
                this.imageError = '';
                this.removeImage = this.hadImage; // foto lama dihapus saat disimpan
            },

            // ------------------------- Pratinjau -------------------------
            difficultyLabel() {
                return this.difficulties[this.difficulty] ?? '—';
            },

            durationLabel() {
                const total = Number(this.cooking_time) || 0;
                const hours = Math.floor(total / 60);
                const minutes = total % 60;
                if (hours === 0) return `${minutes} menit`;
                return minutes === 0 ? `${hours} jam` : `${hours} jam ${minutes} menit`;
            },

            ingredientLabel(row) {
                const quantity = String(row.quantity ?? '').trim();
                const unit = String(row.unit ?? '').trim();
                return quantity === '' ? `${row.name} ${unit || 'secukupnya'}` : `${quantity} ${unit} ${row.name}`;
            },
        };
    });

    /**
     * Pengatur porsi di halaman detail resep.
     * takaran baru = takaran asli × (porsi dipilih ÷ porsi asli)
     * Bahan tanpa takaran ("garam secukupnya") tidak diubah.
     */
    Alpine.data('servingScaler', ({ base, ingredients }) => ({
        base,
        servings: base,
        ingredients,

        increase() {
            this.servings = Math.min(50, this.servings + 1);
        },

        decrease() {
            this.servings = Math.max(1, this.servings - 1);
        },

        reset() {
            this.servings = this.base;
        },

        /** Teks takaran bahan ke-index untuk porsi yang sedang dipilih. */
        amount(index) {
            const item = this.ingredients[index];

            if (!item || item.quantity === null) {
                return '';
            }

            // Porsi asli → pakai label dari server agar sama persis dengan resep aslinya.
            const number = this.servings === this.base
                ? item.label
                : formatQuantity((item.quantity * this.servings) / this.base);

            return item.unit ? `${number} ${item.unit}` : number;
        },
    }));

    /**
     * Mode Memasak: satu langkah per layar, timer per langkah, navigasi keyboard & geser (swipe).
     */
    Alpine.data('cookMode', ({ steps }) => ({
        steps,
        index: 0,          // langkah yang sedang tampil (0-based); steps.length = layar "Selesai"
        showIngredients: false,
        isFullscreen: false,

        // Timer
        remaining: 0,      // sisa detik
        running: false,
        endsAt: null,
        ticker: null,
        wakeLock: null,
        touchStartX: null,

        init() {
            this.resetTimer();
            this.keepScreenOn();
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    this.keepScreenOn();
                }
            });
            document.addEventListener('fullscreenchange', () => {
                this.isFullscreen = Boolean(document.fullscreenElement);
            });
        },

        get current() {
            return this.steps[this.index] ?? null;
        },

        get finished() {
            return this.index >= this.steps.length;
        },

        get progress() {
            return Math.round((Math.min(this.index + 1, this.steps.length) / this.steps.length) * 100);
        },

        get timeLabel() {
            const minutes = Math.floor(this.remaining / 60);
            const seconds = this.remaining % 60;
            return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
        },

        // ------------------------- Navigasi -------------------------
        next() {
            if (this.index < this.steps.length) {
                this.index++;
                this.resetTimer();
            }
        },

        prev() {
            if (this.index > 0) {
                this.index--;
                this.resetTimer();
            }
        },

        restart() {
            this.index = 0;
            this.resetTimer();
        },

        onKeydown(event) {
            if (['INPUT', 'TEXTAREA'].includes(event.target.tagName)) {
                return;
            }
            if (event.key === 'ArrowRight') {
                event.preventDefault();
                this.next();
            } else if (event.key === 'ArrowLeft') {
                event.preventDefault();
                this.prev();
            } else if (event.key === ' ' && this.current?.timer_minutes) {
                event.preventDefault();
                this.running ? this.pauseTimer() : this.startTimer();
            }
        },

        onTouchStart(event) {
            this.touchStartX = event.changedTouches[0].clientX;
        },

        onTouchEnd(event) {
            if (this.touchStartX === null) {
                return;
            }
            const distance = event.changedTouches[0].clientX - this.touchStartX;
            this.touchStartX = null;

            if (Math.abs(distance) > 60) {
                distance < 0 ? this.next() : this.prev();
            }
        },

        // ------------------------- Timer -------------------------
        resetTimer() {
            this.pauseTimer();
            this.remaining = (this.current?.timer_minutes ?? 0) * 60;
        },

        startTimer() {
            if (this.remaining <= 0) {
                this.remaining = (this.current?.timer_minutes ?? 0) * 60;
            }
            this.running = true;
            this.endsAt = Date.now() + this.remaining * 1000;

            // Hitung dari jam sistem (bukan sekadar -1 per detik) agar tetap akurat
            // walau tab sempat di latar belakang.
            this.ticker = setInterval(() => {
                this.remaining = Math.max(0, Math.ceil((this.endsAt - Date.now()) / 1000));
                if (this.remaining === 0) {
                    this.timerDone();
                }
            }, 250);
        },

        pauseTimer() {
            clearInterval(this.ticker);
            this.ticker = null;
            this.running = false;
        },

        addMinute() {
            this.remaining += 60;
            if (this.running) {
                this.endsAt += 60 * 1000;
            }
        },

        timerDone() {
            this.pauseTimer();
            this.beep();
            navigator.vibrate?.([300, 150, 300]);
            window.toast(`⏰ Timer langkah ${this.current?.number ?? ''} selesai!`, 'info');
        },

        /** Bunyi "tit-tit-tit" memakai Web Audio API (tanpa file suara). */
        beep() {
            try {
                const audio = new (window.AudioContext || window.webkitAudioContext)();
                [0, 0.35, 0.7].forEach((delay) => {
                    const oscillator = audio.createOscillator();
                    const gain = audio.createGain();
                    oscillator.frequency.value = 880;
                    gain.gain.setValueAtTime(0.25, audio.currentTime + delay);
                    gain.gain.exponentialRampToValueAtTime(0.001, audio.currentTime + delay + 0.25);
                    oscillator.connect(gain).connect(audio.destination);
                    oscillator.start(audio.currentTime + delay);
                    oscillator.stop(audio.currentTime + delay + 0.25);
                });
            } catch (error) {
                // Browser tidak mendukung audio — cukup toast & getar.
            }
        },

        // ------------------------- Layar -------------------------
        async toggleFullscreen() {
            try {
                if (document.fullscreenElement) {
                    await document.exitFullscreen();
                } else {
                    await document.documentElement.requestFullscreen();
                }
            } catch (error) {
                window.toast('Browser ini tidak mendukung layar penuh.', 'error');
            }
        },

        /** Minta layar tetap menyala selama memasak (Screen Wake Lock API, bila didukung). */
        async keepScreenOn() {
            try {
                this.wakeLock = await navigator.wakeLock?.request('screen');
            } catch (error) {
                this.wakeLock = null;
            }
        },
    }));
});
