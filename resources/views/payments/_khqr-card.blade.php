{{-- KHQR payment card in the usual Bakong layout: red header, who is paid, the amount, then the code. --}}
<style>
    .khqr-card { width: min(88vw, 52vh, 360px); border-radius: 1.25rem; background: #fff; box-shadow: 0 10px 30px rgba(0,0,0,.15); overflow: hidden; text-align: left; }
    .khqr-head { position: relative; background: #e1232e; height: 3.25rem; display: flex; align-items: center; justify-content: center; }
    .khqr-head::after { content: ""; position: absolute; right: 0; bottom: -1.2rem; border-left: 1.2rem solid transparent; border-top: 1.2rem solid #e1232e; }
    .khqr-logo { color: #fff; font-weight: 800; letter-spacing: .12em; font-size: 1.15rem; }
    .khqr-info { padding: 1.1rem 1.5rem .75rem; border-bottom: 1px dashed #d1d5db; }
    .khqr-name { font-size: .85rem; color: #374151; }
    .khqr-amount { font-size: 1.6rem; font-weight: 700; color: #111827; line-height: 1.2; }
    .khqr-amount small { font-size: .85rem; font-weight: 500; color: #6b7280; margin-left: .25rem; }
    .khqr-code { padding: .9rem 1.25rem 1.25rem; }
    .khqr-code img { display: block; width: 100%; height: auto; aspect-ratio: 1; }
</style>

<div class="khqr-card">
    <div class="khqr-head"><span class="khqr-logo">KHQR</span></div>
    <div class="khqr-info">
        <p class="khqr-name">{{ config('bakong.merchant_name') }}</p>
        <p class="khqr-amount">
            {{ number_format((float) \App\Support\Money::round((string) $deposit->amount, 2), 2) }}<small>{{ $deposit->currency }}</small>
        </p>
    </div>
    <div class="khqr-code">
        <img id="qr-img" alt="{{ __('Bakong KHQR payment code') }}" />
    </div>
</div>
