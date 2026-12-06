{{-- Shown only when BAKONG_FAKE is on outside production: lets you test a payment without real money. --}}
<button type="button" id="simulate-pay"
        class="rounded-md border border-dashed border-amber-500 bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-800">
    {{ __('Test mode: simulate this payment') }}
</button>
<script>
    document.getElementById('simulate-pay').addEventListener('click', function () {
        this.disabled = true;
        fetch(@js($url), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
        });
    });
</script>
