{{-- /admin/campaign-email (dulu admin/campaign-email.php). Tanpa topbar; CSS halaman setelah admin-theme.css seperti versi lama. --}}
@extends('layouts.admin', ['admin' => [
    'title' => 'Email Campaign',
    'bare'  => true,
]])

@section('head')
  <style>
    body { font-family: Arial, Helvetica, sans-serif; margin: 0; color: #111; }
    main { max-width: 720px; margin: 0 auto; padding: 32px 20px; }
    label { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .6px; margin: 18px 0 8px; }
    input[type=text], textarea { width: 100%; padding: 12px 14px; border: 1px solid #d8d5ce; background: #faf9f5; font: inherit; box-sizing: border-box; }
    textarea { min-height: 220px; }
    button { height: 48px; padding: 0 22px; margin-top: 20px; border: 1px solid #111; background: #111; color: #fff; text-transform: uppercase; font-size: 12px; cursor: pointer; }
    button:disabled { opacity: .5; cursor: default; }
    .hint { font-size: 12px; color: #666; margin-top: 6px; }
    #status { margin-top: 18px; font-size: 13px; line-height: 1.7; }
  </style>
@endsection

@section('content')
<main>
  <p><a href="{{ url('admin/dashboard') }}">← Back to Dashboard</a></p>
  <h1>Email Campaign</h1>
  <p class="hint">
    Sent to <strong>{{ $recipientCount }}</strong> unique customer emails from past orders
    (unsubscribed addresses are skipped automatically).
  </p>

  <form id="campaignForm">
    @csrf
    <label for="subject">Subject</label>
    <input type="text" id="subject" name="subject" maxlength="150" required>
    <label for="message">Message</label>
    <textarea id="message" name="message" required></textarea>
    <div class="hint">Use <code>@{{name}}</code> for the customer's name. An unsubscribe link is added automatically.</div>
    <button type="submit" id="sendBtn">Send campaign</button>
  </form>
  <div id="status"></div>
</main>
@endsection

@section('scripts')
<script>
  const form = document.getElementById('campaignForm');
  const btn = document.getElementById('sendBtn');
  const status = document.getElementById('status');

  async function sendBatch(offset) {
    const body = new FormData(form);
    body.append('offset', offset);
    const res = await fetch(@json(url('admin/campaign-email')), { method: 'POST', body });
    return res.json();
  }

  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    if (!confirm('Send this campaign to all customers now?')) return;

    btn.disabled = true;
    let offset = 0, sent = 0;
    const failed = [];

    try {
      while (true) {
        const r = await sendBatch(offset);
        if (r.error) { status.textContent = 'Error: ' + r.error; break; }
        sent += r.sent;
        failed.push(...r.failed);
        offset = r.next;
        status.textContent = 'Sent ' + sent + ' / ' + r.total + (failed.length ? ' (failed: ' + failed.length + ')' : '');
        if (r.done) {
          status.textContent += ' — finished.' + (failed.length ? ' Failed: ' + failed.join(', ') : '');
          break;
        }
      }
    } catch (err) {
      status.textContent = 'Stopped at ' + offset + ': ' + err.message;
    }
    btn.disabled = false;
  });
</script>
@endsection
