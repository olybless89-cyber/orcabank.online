@extends('layouts.app')

@section('styles')
    @parent
    <link rel="stylesheet" href="{{ asset('dash/css/mail.css') }}">
@endsection

@section('content')
    @include('admin.topmenu')
    @include('admin.sidebar')

    <div class="main-panel">
        <div class="content">
            <div class="page-inner">
                <div class="mail-shell">
                    <div class="mail-header">
                        <div>
                            <h3 class="mail-title">Mail Settings</h3>
                            <p class="mail-subtitle">Resend sending and receiving</p>
                        </div>
                        <a href="{{ route('admin.mail.inbox') }}" class="btn btn-light btn-round">Back to Mail</a>
                    </div>

                    @include('admin.mail._flash')

                    <form method="post" action="{{ route('admin.mail.settings.update') }}" class="mail-settings">
                        @csrf
                        @method('PUT')

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>From name</label>
                                <input name="from_name" class="form-control" value="{{ old('from_name', $settings->from_name ?: 'OrcaBank') }}" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label>From email</label>
                                <input type="email" name="from_email" class="form-control" value="{{ old('from_email', $settings->from_email ?: 'admin@orcabank.online') }}" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>Reply-to (optional)</label>
                                <input type="email" name="reply_to" class="form-control" value="{{ old('reply_to', $settings->reply_to) }}">
                            </div>
                            <div class="form-group col-md-6">
                                <label>Inbound domain</label>
                                <input name="inbound_domain" class="form-control" value="{{ old('inbound_domain', $settings->inbound_domain ?: 'orcabank.online') }}">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Resend API key</label>
                            <input type="password" name="resend_api_key" class="form-control" placeholder="{{ $settings->resend_api_key ? 'Configured - leave blank to keep it' : 're_...' }}" autocomplete="off">
                        </div>

                        <div class="form-group">
                            <label>Webhook signing secret</label>
                            <input type="password" name="webhook_secret" class="form-control" placeholder="{{ $settings->webhook_secret ? 'Configured - leave blank to keep it' : 'whsec_...' }}" autocomplete="off">
                        </div>

                        <div class="form-group">
                            <label>Signature</label>
                            <textarea name="signature" class="form-control" rows="4">{{ old('signature', $settings->signature) }}</textarea>
                        </div>

                        <div class="form-check">
                            <input type="hidden" name="enabled" value="0">
                            <input type="checkbox" name="enabled" value="1" class="form-check-input" id="mail-enabled" {{ $settings->enabled !== false ? 'checked' : '' }}>
                            <label class="form-check-label" for="mail-enabled">Enable mail</label>
                        </div>

                        <div class="mt-3">
                            <button class="btn btn-primary btn-round"><i class="fa fa-save"></i> Save</button>
                            <button type="button" class="btn btn-secondary btn-round" id="mail-test">Test Resend key</button>
                        </div>
                        <div id="mail-test-result" class="small mt-2"></div>
                    </form>

                    <hr>

                    <div class="mail-help">
                        <h5>Resend setup</h5>
                        <ol>
                            <li>Add <strong>orcabank.online</strong> in Resend &rarr; Domains and add the SPF/DKIM records at your DNS provider.</li>
                            <li>Enable <strong>Receiving</strong> on the domain and add the MX record Resend shows (use <code>@</code> if you have no other mail on orcabank.online).</li>
                            <li>Create a webhook for <code>email.received</code> at <code>{{ url('/api/webhooks/resend/inbound') }}</code> and paste its signing secret above.</li>
                            <li>Create an API key with sending access and paste it above.</li>
                        </ol>
                        <p class="text-muted">Webhook URL: <code>{{ url('/api/webhooks/resend/inbound') }}</code></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    <script>
        document.getElementById('mail-test').addEventListener('click', function () {
            var box = document.getElementById('mail-test-result');
            var key = document.querySelector('input[name="resend_api_key"]').value;
            box.textContent = 'Testing...';
            fetch('{{ route('admin.mail.settings.test') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ resend_api_key: key })
            })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d.ok) {
                    var names = (d.domains && d.domains.data) ? d.domains.data.map(function (x) { return x.name; }).join(', ') : 'none';
                    box.textContent = 'Resend key works. Domains: ' + names;
                } else {
                    box.textContent = 'Error: ' + d.error;
                }
            })
            .catch(function (e) { box.textContent = 'Error: ' + e.message; });
        });
    </script>
@endsection
