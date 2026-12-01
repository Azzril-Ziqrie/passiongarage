{{-- /admin/login (dulu admin/login.php). --}}
@extends('layouts.admin', ['admin' => [
    'title'   => $setupMode ? 'Create password' : 'Sign in',
    'bare'    => true,
    'noindex' => true,
]])

@section('styles')
  <style>
    *{box-sizing:border-box}
    body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#fff;color:#111;font-family:Arial,Helvetica,sans-serif;padding:20px}
    .box{width:100%;max-width:360px;border:1px solid #d8d5ce;background:#faf9f5;padding:34px 30px}
    .logo{display:block;height:46px;margin:0 auto 22px}
    .eyebrow{font-size:12px;text-transform:uppercase;letter-spacing:.7px;text-align:center;margin-bottom:22px}
    label{display:block;font-size:11px;text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px;color:#333}
    input[type=password]{width:100%;height:46px;border:1px solid #d8d5ce;background:#fff;padding:0 14px;font-size:14px;outline:none}
    input[type=password]:focus{border-color:#111}
    button{width:100%;height:48px;margin-top:16px;border:1px solid #111;background:#111;color:#fff;text-transform:uppercase;font-size:12px;letter-spacing:.6px;cursor:pointer}
    button:hover{background:#000}
    .err{margin-bottom:16px;padding:12px 14px;background:#fff;border:1px solid #c0392b;color:#c0392b;font-size:13px}
    .hint{margin:0 0 18px;font-size:13px;line-height:1.5;color:#444}
    .field + .field{margin-top:14px}
    .warn{margin-top:16px;font-size:12px;color:#7a5b00;background:#fff8e1;border:1px solid #f0d98c;padding:10px 12px;line-height:1.5}
  </style>
@endsection

@section('content')
  <form class="box" method="POST" action="{{ url('admin/login') }}" autocomplete="off">
    <div class="brand"><span class="brand__name">{{ \App\Support\Brand::NAME }}</span></div>
    @if ($error !== '')<div class="err" role="alert">{{ $error }}</div>@endif
    @csrf
    <input type="hidden" name="next" value="{{ $next }}">
    @if ($setupMode)
      <p class="hint">No admin password has been set yet. Create one now to secure the dashboard.</p>
      <div class="field">
        <label for="new_password">New password</label>
        <input type="password" id="new_password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password" autofocus required>
      </div>
      <div class="field">
        <label for="confirm_password">Confirm password</label>
        <input type="password" id="confirm_password" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password" required>
      </div>
      <button type="submit">Create password</button>
    @else
      <label for="password">Password</label>
      <input type="password" id="password" name="password" autofocus required>
      <button type="submit">Sign in</button>
    @endif
    @if ($warnHttps)<div class="warn">This connection is not HTTPS. Open the admin over https:// so the password is encrypted.</div>@endif
  </form>
@endsection
