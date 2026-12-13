{{--
    The <head> part shared by every layout: page title, font, CSS and JavaScript.
    Use inside <head>:  <x-head />
--}}
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
<title>@yield('title') | {{ config('company.name') }}</title>

{{-- Fonts: Plus Jakarta Sans (text) and Playfair Display (big headings, class "font-display"). Without internet the computer's own font is used instead. --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">

{{-- Loads Tailwind CSS and our small JavaScript (built by Vite) --}}
@vite(['resources/css/app.css', 'resources/js/app.js'])
