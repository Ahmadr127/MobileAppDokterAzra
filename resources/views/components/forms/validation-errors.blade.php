@if($errors->any())
    <div {{ $attributes->merge(['class' => 'p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1']) }}>
        <div class="font-bold">Periksa kembali isian formulir:</div>
        <ul class="list-disc list-inside space-y-0.5">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
