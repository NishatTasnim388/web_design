{{--
    Layout for the error pages (404, 403, 419, 429, 500, 503): a big code, a short message and two buttons.
    Laravel uses resources/views/errors/{code}.blade.php by itself, so no route or controller is needed.
    An error page uses it with  @extends('errors.layout')  and gives $code, $title and $message.
    Works on a phone and a computer (centered, buttons stack on a phone).
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <x-head />
</head>
<body class="flex min-h-screen flex-col bg-canvas font-sans text-gray-700 antialiased">
    <header class="px-4 py-5 sm:px-8">
        <x-logo />
    </header>

    <main class="flex flex-1 items-center justify-center px-4 pb-16">
        <div class="card w-full max-w-lg p-8 text-center sm:p-12">
            <p class="bg-gradient-to-br from-brand-600 to-sky-500 bg-clip-text text-7xl font-extrabold text-transparent sm:text-8xl">@yield('code')</p>
            <h1 class="mt-4 text-xl font-bold text-gray-900 sm:text-2xl">@yield('heading')</h1>
            <p class="mt-2 text-gray-500">@yield('message')</p>

            <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:justify-center">
                <a href="{{ url('/') }}" class="btn btn-primary">Go to the home page</a>
                <button type="button" onclick="history.back()" class="btn btn-outline">Go back</button>
            </div>
        </div>
    </main>
</body>
</html>
