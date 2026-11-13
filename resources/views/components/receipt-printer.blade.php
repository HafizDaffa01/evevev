@props([])

<div
    x-data="{
        open: false,
        receipt: null,
        present(receipt) {
            this.receipt = receipt;
            this.open = true;
            this.$nextTick(() => this.$refs.close?.focus());
        },
        close() {
            this.open = false;
        },
    }"
    x-on:receipt-printed.window="present($event.detail.receipt)"
    x-on:keydown.escape.window="open && close()"
    x-show="open"
    x-cloak
    x-transition.opacity
    x-trap.noscroll="open"
    data-receipt-printer
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="receipt-printer-title"
>
    <div class="absolute inset-0 bg-zinc-950/60 backdrop-blur-sm" x-on:click="close()"></div>

    <div class="relative max-h-[90vh] w-full max-w-xs overflow-y-auto">
        <div class="rounded-2xl bg-zinc-900 p-4 shadow-2xl ring-1 ring-white/10">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-semibold uppercase tracking-[0.2em] text-zinc-400">SPKLU</span>
                <span class="size-2 animate-pulse rounded-full bg-emerald-400 motion-reduce:animate-none"></span>
            </div>
            <div class="mt-3 h-2 rounded-full bg-zinc-950 ring-1 ring-white/10"></div>
        </div>

        <div class="receipt-paper mx-auto -mt-1 w-[88%] rounded-b-md border border-zinc-200 bg-white">
            <template x-if="receipt">
                <div class="px-4 pb-5 pt-3 text-zinc-900">
                    <p id="receipt-printer-title" class="text-center text-xs font-bold uppercase tracking-widest" x-text="receipt.title"></p>
                    <p class="mt-1 text-center font-mono text-[10px] text-zinc-500" x-text="receipt.reference"></p>

                    <div class="mt-3 space-y-1 border-t border-dashed border-zinc-300 pt-3">
                        <template x-for="(line, index) in receipt.lines" :key="index">
                            <div class="receipt-line flex justify-between gap-3 text-[11px]" :style="`--i: ${index}`">
                                <span class="text-zinc-500" x-text="line.label"></span>
                                <span class="text-right font-medium" x-text="line.value"></span>
                            </div>
                        </template>
                    </div>

                    <div class="mt-3 flex items-center justify-between border-t border-dashed border-zinc-300 pt-3">
                        <span class="text-[11px] font-semibold uppercase">Total</span>
                        <span class="text-sm font-bold tabular-nums" x-text="receipt.total"></span>
                    </div>

                    <div class="mt-3 flex justify-center">
                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-[10px] font-bold uppercase tracking-widest text-emerald-700" x-text="receipt.status"></span>
                    </div>

                    <p class="mt-3 text-center text-[9px] text-zinc-400" x-text="receipt.footer"></p>
                </div>
            </template>
        </div>

        <button
            type="button"
            x-ref="close"
            x-on:click="close()"
            class="mt-3 w-full rounded-xl bg-white/10 px-4 py-2 text-sm font-semibold text-white ring-1 ring-white/20 transition hover:bg-white/20"
        >
            Tutup
        </button>
    </div>
</div>
