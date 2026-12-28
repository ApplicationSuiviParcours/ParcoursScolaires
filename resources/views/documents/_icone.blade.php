{{-- Pastille du type de document : W (Word), X (Excel), P (PowerPoint). --}}
@php
    [$lettre, $ton] = match ($extension) {
        'xlsx' => ['X', 'bg-[#e7f4ec] text-[#1d6f42] dark:bg-[#1d6f42]/20 dark:text-[#7fd1a3]'],
        'pptx' => ['P', 'bg-[#fbebe6] text-[#c43e1c] dark:bg-[#c43e1c]/20 dark:text-[#f2a28c]'],
        default => ['W', 'bg-[#e8eef9] text-[#2b579a] dark:bg-[#2b579a]/25 dark:text-[#9db8e8]'],
    };
@endphp
<span class="flex {{ $taille ?? 'h-10 w-10' }} shrink-0 items-center justify-center rounded-lg text-sm font-bold {{ $ton }}" aria-hidden="true">{{ $lettre }}</span>
