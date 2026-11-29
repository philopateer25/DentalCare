{{-- DOXamigo wordmark (brand kit): gradient ring + "DOX" + "amigo". Inline so DM Sans applies. --}}
<div class="dx-logo" aria-label="{{ __('DOXamigo') }}">
    <svg class="dx-logo-ring" viewBox="0 0 64 36" aria-hidden="true">
        <defs>
            <linearGradient id="dx-ring-grad" x1="0" y1="0" x2="1" y2="0">
                <stop offset="0" stop-color="#009e83"/>
                <stop offset="1" stop-color="#0039a6"/>
            </linearGradient>
        </defs>
        <path fill="url(#dx-ring-grad)" fill-rule="evenodd"
              d="M32 2C15.4 2 3 9.2 3 18s12.4 16 29 16c17.2 0 29-7.2 29-16S49.2 2 32 2Zm-3 5c11.6 0 20.5 4.9 20.5 11S40.6 29 29 29 7.5 24.1 7.5 18 17.4 7 29 7Z"/>
    </svg>
    <span class="dx-logo-text">
        <span class="dx-logo-text-main"><span class="dx-logo-dox">{{ __('DOX') }}</span><span class="dx-logo-amigo">{{ __('amigo') }}</span></span>
        <span class="dx-logo-sub">{{ __('Dental Cloud') }}</span>
    </span>
</div>
