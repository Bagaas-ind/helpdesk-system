<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height:100vh">
    <div class="text-center p-4" style="max-width:480px">
        <div class="display-1 fw-bold text-primary">{{ $code }}</div>
        <h1 class="h4 text-navy">{{ __('messages.errors.page.'.$code.'.title') }}</h1>
        <p class="text-muted-2">{{ __('messages.errors.page.'.$code.'.text') }}</p>
        @if (isset($exception) && $exception->getMessage() && in_array($code, [403, 410]))
            <p class="small text-muted-2">{{ $exception->getMessage() }}</p>
        @endif
        <a href="{{ url('/') }}" class="btn btn-primary"><i class="bi bi-house me-1"></i>{{ __('messages.errors.page.home') }}</a>
    </div>
</body>
</html>
