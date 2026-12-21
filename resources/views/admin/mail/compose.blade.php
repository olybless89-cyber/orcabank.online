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
                            <h3 class="mail-title">{{ $reply ? 'Reply' : 'Compose' }}</h3>
                            <p class="mail-subtitle">Send with Resend</p>
                        </div>
                        <a href="{{ route('admin.mail.inbox') }}" class="btn btn-light btn-round">Cancel</a>
                    </div>

                    @include('admin.mail._flash')

                    <form method="post" action="{{ route('admin.mail.send') }}" enctype="multipart/form-data" class="mail-compose">
                        @csrf
                        <input type="hidden" name="in_reply_to" value="{{ $reply->message_id ?? '' }}">
                        <input type="hidden" name="references" value="{{ $reply ? trim(($reply->references ? $reply->references . ' ' : '') . ($reply->message_id ?? '')) : '' }}">

                        <div class="form-group">
                            <label>To</label>
                            <input type="text" name="to" class="form-control" value="{{ old('to', $reply ? $reply->from_email : '') }}" placeholder="name@example.com" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>Cc</label>
                                <input type="text" name="cc" class="form-control" value="{{ old('cc') }}" placeholder="optional">
                            </div>
                            <div class="form-group col-md-6">
                                <label>Bcc</label>
                                <input type="text" name="bcc" class="form-control" value="{{ old('bcc') }}" placeholder="optional">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Subject</label>
                            <input type="text" name="subject" class="form-control" value="{{ old('subject', $reply ? (preg_match('/^re:/i', (string) $reply->subject) ? $reply->subject : 'Re: ' . $reply->subject) : '') }}" required>
                        </div>

                        <div class="form-group">
                            <label>Message</label>
                            <textarea name="body" class="form-control ckeditor" rows="12">{{ old('body') }}</textarea>
                        </div>

                        <div class="form-group">
                            <label>Attachments</label>
                            <input type="file" name="attachments[]" class="form-control-file" multiple>
                            <small class="text-muted">Max 10 MB each, 25 MB total.</small>
                        </div>

                        <button class="btn btn-primary btn-round"><i class="fa fa-paper-plane"></i> Send</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    <script src="//cdn.ckeditor.com/4.16.2/standard/ckeditor.js"></script>
    <script>
        $(function () { $('.ckeditor').ckeditor(); });
    </script>
@endsection
