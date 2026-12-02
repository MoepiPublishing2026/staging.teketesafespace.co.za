@props(['action' => 'report_submit', 'onVerified' => null, 'label' => 'Human verification', 'align' => 'center', 'flush' => false, 'size' => null, 'theme' => null])
@php
    $frameClass = match (true) {
        $flush && $align === 'left' => 'mt-0 w-full text-left',
        $flush => 'mt-0 w-full text-center',
        $align === 'left' && $label => 'mt-7 w-full text-left',
        $align === 'left' => 'mt-4 w-full text-left',
        (bool) $label => 'mt-7 w-full text-center',
        default => 'mt-4 w-full text-center',
    };
@endphp
<div class="{{ $frameClass }}" wire:key="report-turnstile" x-data="reportTurnstile($wire, $el)"
     data-sitekey="{{ config('turnstile.site_key') }}" data-action="{{ $action }}"
     @if ($onVerified) data-on-verified="{{ $onVerified }}" @endif
     @if ($size) data-size="{{ $size }}" @endif
     @if ($theme) data-theme="{{ $theme }}" @endif
     @report-verification-reset.window="reset()" @resize.window.debounce.200ms="resize()">
    @if ($label)
        <p class="text-sm mb-2">{{ $label }}</p>
    @endif
    @if (config('turnstile.site_key'))
        <div wire:ignore class="{{ $align === 'left' ? 'flex justify-start' : 'flex justify-center' }}" data-turnstile-host></div>
        <p x-cloak x-show="failed" role="status" aria-live="polite" class="text-sm text-red-700">
            Verification could not load. Your entries are preserved.
        </p>
        <button type="button" x-cloak x-show="failed" @click="retry()" class="underline text-sm">Retry verification</button>
        <noscript><p>JavaScript is required for verification. Your report has not been submitted.</p></noscript>
    @else
        <p role="status" class="text-sm text-red-700">Verification is temporarily unavailable.</p>
    @endif
    @error('turnstileToken')
        <p role="alert" class="text-sm text-red-700 mt-2">{{ $message }}</p>
    @enderror
</div>