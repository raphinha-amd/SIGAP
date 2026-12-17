<div x-data="{
    photos: @js($photos),
    activeIndex: 0,

    previous() {
        this.activeIndex = this.activeIndex === 0 ?
            this.photos.length - 1 :
            this.activeIndex - 1;
    },

    next() {
        this.activeIndex = (this.activeIndex + 1) % this.photos.length;
    }
}" class="w-full" x-on:keydown.left.window="previous()" x-on:keydown.right.window="next()">
    {{-- Carousel Container --}}
    <div
        style="
            position: relative;
            width: 100%;
            height: min(65vh, 520px);
            min-height: 250px;
            overflow: hidden;
            background: #111827;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        ">
        {{-- Satu Foto Aktif --}}
        <img x-bind:src="photos[activeIndex].url" x-bind:alt="'Foto tindak lanjut ' + (activeIndex + 1)"
            style="
                width: 100%;
                height: 100%;
                object-fit: contain;
                display: block;
            ">

        {{-- Tombol Sebelumnya --}}
        <template x-if="photos.length > 1">
            <button type="button" x-on:click="previous()" aria-label="Foto sebelumnya"
                style="
                    position: absolute;
                    left: 14px;
                    top: 50%;
                    transform: translateY(-50%);
                    width: 42px;
                    height: 42px;
                    border: none;
                    border-radius: 50%;
                    background: rgba(255,255,255,.9);
                    color: #111827;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    cursor: pointer;
                    box-shadow: 0 2px 8px rgba(0,0,0,.2);
                ">
                <x-filament::icon icon="heroicon-m-chevron-left" style="width: 22px; height: 22px;" />
            </button>
        </template>

        {{-- Tombol Berikutnya --}}
        <template x-if="photos.length > 1">
            <button type="button" x-on:click="next()" aria-label="Foto berikutnya"
                style="
                    position: absolute;
                    right: 14px;
                    top: 50%;
                    transform: translateY(-50%);
                    width: 42px;
                    height: 42px;
                    border: none;
                    border-radius: 50%;
                    background: rgba(255,255,255,.9);
                    color: #111827;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    cursor: pointer;
                    box-shadow: 0 2px 8px rgba(0,0,0,.2);
                ">
                <x-filament::icon icon="heroicon-m-chevron-right" style="width: 22px; height: 22px;" />
            </button>
        </template>
    </div>

    {{-- Indikator Foto --}}
    <div
        style="
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 14px;
        ">
        <span class="text-sm font-medium text-gray-600 dark:text-gray-300">
            Foto
            <span x-text="activeIndex + 1"></span>
            dari
            <span x-text="photos.length"></span>
        </span>

        <span class="text-xs text-gray-400">
            Dokumentasi Tindak Lanjut
        </span>
    </div>
</div>
