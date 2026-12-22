<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <!-- Тема применяется до отрисовки — без вспышки белого -->
    <script>
        (function () {
            document.documentElement.setAttribute(
                'data-bs-theme',
                localStorage.getItem('theme') ?? 'light'
            );
        })();
    </script>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/x-icon" href="{{asset('images/fb.png')}}"/>

    <title>
        @isset($title)
            {{ $title }} |
        @endisset
        {{ config('app.name') }}
    </title>
    @if(!empty($metaDescription))
        <meta name="description" content="{{ $metaDescription }}">
    @endif

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet"/>

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{--    <link href="{{ asset('css/styles.css') }}" rel="stylesheet">--}}
</head>
<body class="font-sans antialiased">
<div class="min-h-screen bg-gray-100">

    @include('layouts.navigation')
    <!-- Page Heading -->
    @if (isset($header))
        <header class="bg-white shadow">
            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                {{ $header }}
            </div>
        </header>
    @endif
    <!-- Page Content -->

    <main>
        @if(!empty(session('error')))
            <div class="alert alert-danger mt-3">
                {!! session('error') !!}
            </div>
        @endif
        @if (!empty($message))
            <div class="alert alert-success">
                {{$message}}
            </div>
        @endif
        @yield('content')
    </main>
    <x-cookie-banner/>
</div>
<section>
    <footer style="padding: 35px; color: white" class="footer bg-black small text-center">
        <div class="container px-4 px-lg-5">{{config('app.name')}} &copy; {{date('Y')}}</div>
    </footer>
</section>
@stack('styles')
@stack('scripts')
</body>
</html>
