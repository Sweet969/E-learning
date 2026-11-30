<footer class="footer footer-transparent d-print-none py-3">
    <div class="container-xl">
        <div class="row text-center align-items-center flex-row-reverse">
            <div class="col-lg-auto ms-lg-auto d-flex align-items-center justify-content-center gap-2 flex-wrap">
                <span class="text-secondary small">{{ config('branding.subtitle') }}</span>
                @include('layouts._db-mode-indicator')
            </div>
            <div class="col-12 col-lg-auto mt-2 mt-lg-0">
                <div class="d-inline-flex align-items-center gap-2 text-secondary small">
                    <img src="{{ asset(config('branding.logo')) }}" alt="Logo {{ config('branding.name') }}" class="mhy-logo-seal" style="width: 18px; height: 18px;">
                    <span>{{ config('branding.footer') }}</span>
                </div>
            </div>
        </div>
    </div>
</footer>
