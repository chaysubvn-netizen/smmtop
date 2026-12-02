<script>
    window.clientLayoutConfig = window.clientLayoutConfig || {};
    window.clientLayoutConfig.i18n = @json($i18n);
    document.documentElement.lang = @json($i18n['currentLocale']);
</script>
<script src="{{ asset('js/client-layout/page-translator.js') }}?v={{ filemtime(public_path('js/client-layout/page-translator.js')) }}"></script>
