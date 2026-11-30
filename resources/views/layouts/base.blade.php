<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Hadira')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    {{-- Tiap file diberi versi (waktu ubah) supaya browser tidak memakai CSS lama dari cache --}}
    @foreach (['tokens', 'base', 'layout', 'components', 'pages', 'login', 'responsive'] as $berkasCss)
        <link rel="stylesheet" href="{{ asset('css/'.$berkasCss.'.css') }}?v={{ @filemtime(public_path('css/'.$berkasCss.'.css')) }}">
    @endforeach
</head>
<body>
    @yield('body')
</body>
</html>
