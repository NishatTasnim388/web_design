{{-- Layout for Login and Register: a white box in the middle of a grey page, no menu. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | {{ config('company.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-gray-50 px-4 py-8 text-gray-800">

    <div class="w-full max-w-md rounded-lg bg-white p-8 shadow">
        @yield('content')
    </div>

</body>
</html>
