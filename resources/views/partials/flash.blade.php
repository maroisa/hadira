@if (session('success'))
    <div class="alert alert-success" role="status">
        <x-icon name="check" :size="20" />
        <div>{{ session('success') }}</div>
    </div>
@endif

@if (session('warning'))
    <div class="alert alert-warning" role="status">
        <x-icon name="pin" :size="20" />
        <div>{{ session('warning') }}</div>
    </div>
@endif

@if (session('info'))
    <div class="alert alert-info" role="status">
        <x-icon name="info" :size="20" />
        <div>{{ session('info') }}</div>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-error" role="alert">
        <x-icon name="alert" :size="20" />
        <div>
            <strong>Terdapat kesalahan pada isian Anda:</strong>
            <ul>
                @foreach ($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
