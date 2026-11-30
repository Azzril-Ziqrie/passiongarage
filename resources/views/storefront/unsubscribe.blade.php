{{-- Halaman berhenti berlangganan email kampanye (dulu unsubscribe.php). Variabel: $valid, $email. --}}
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Unsubscribe — {{ Brand::NAME }}</title>
  <link rel="stylesheet" href="{{ asset('assets/css/fonts.css') }}">
</head>
<body style="font-family:'Helvetica Now Text','Helvetica Neue',Helvetica,Arial,sans-serif;max-width:480px;margin:80px auto;padding:0 20px;">
  @if ($valid)
    <h1>You are unsubscribed</h1>
    <p>{{ $email }} will no longer receive marketing emails from {{ Brand::NAME }}.</p>
  @else
    <h1>Invalid link</h1>
    <p>This unsubscribe link is not valid.</p>
  @endif
</body>
</html>
