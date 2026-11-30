<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} — {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" integrity="sha384-CK2SzKma4jA5H/MXDUU7i1TqZlCFaD4T01vtyDFvPlD97JQyS+IsSh1nI2EFbpyk" crossorigin="anonymous">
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
