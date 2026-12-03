@if (session('success'))
    <div role="status" class="rounded-xl border border-line bg-[#e6f4ec] px-4 py-3 text-[13px] text-good">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div role="alert" class="rounded-xl border border-line bg-[#fff2f2] px-4 py-3 text-[13px] text-bad">{{ $errors->first() }}</div>
@endif
