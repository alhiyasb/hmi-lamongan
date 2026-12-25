@props([
    'title' => 'HMI Cabang Lamongan',
    'description' => 'Portal resmi informasi, berita, agenda, dan dokumen Himpunan Mahasiswa Islam Cabang Lamongan.',
])

<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $description }}">
    <title>{{ $title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="min-h-screen bg-white text-hmi-ink antialiased flex flex-col">
    <x-public.navbar />

    <main class="flex-1">
        {{ $slot }}
        <div class="leading-tight">
    <p class="text-sm font-bold tracking-tight text-white">HMI Cabang</p>
    <p class="text-xs font-medium text-emerald-200">Lamongan</p>
</div>
    </main>

    <x-public.footer />
</body>
</html>