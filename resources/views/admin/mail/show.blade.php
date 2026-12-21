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
                    <div class="mail-message-head">
                        <a href="{{ route('admin.mail.inbox') }}" class="btn btn-sm btn-light mail-back"><i class="fa fa-arrow-left"></i></a>
                        <div class="mail-message-title">
                            <h4>{{ $message->subject ?: '(no subject)' }}</h4>
                            <p>
                                <strong>{{ $message->from_name ?: $message->from_email }}</strong>
                                <span class="text-muted">&lt;{{ $message->from_email }}&gt;</span><br>
                                To: {{ implode(', ', $message->toList()) }}
                                @if ($message->ccList())
                                    &middot; Cc: {{ implode(', ', $message->ccList()) }}
                                @endif
                                <br><span class="text-muted">{{ optional($message->sent_at ?: $message->received_at)->format('D, M j, Y H:i') }}</span>
                            </p>
                        </div>
                        <div class="mail-message-actions">
                            @if ($message->direction === 'inbound')
                                <a href="{{ route('admin.mail.compose', ['reply' => $message->id]) }}" class="btn btn-sm btn-primary"><i class="fa fa-reply"></i> Reply</a>
                            @endif
                            <form method="post" action="{{ route('admin.mail.star', $message->id) }}">
                                @csrf
                                <button class="btn btn-sm btn-light" title="Star"><i class="fa fa-star {{ $message->is_starred ? 'text-warning' : '' }}"></i></button>
                            </form>
                            @if ($message->folder === 'trash')
                                <form method="post" action="{{ route('admin.mail.restore', $message->id) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-light"><i class="fa fa-undo"></i> Restore</button>
                                </form>
                                <form method="post" action="{{ route('admin.mail.destroy', $message->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger" title="Delete permanently"><i class="fa fa-trash"></i></button>
                                </form>
                            @else
                                <form method="post" action="{{ route('admin.mail.trash.move', $message->id) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-light" title="Move to trash"><i class="fa fa-trash"></i></button>
                                </form>
                            @endif
                        </div>
                    </div>

                    @include('admin.mail._flash')

                    @if ($message->body_error)
                        <div class="alert alert-warning">
                            {{ $message->body_error }}
                            <form method="post" action="{{ route('admin.mail.refresh', $message->id) }}" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-warning">Reload from Resend</button>
                            </form>
                        </div>
                    @endif

                    <div class="mail-body">
                        @if ($message->html_body)
                            <iframe src="{{ route('admin.mail.html', $message->id) }}" sandbox="" referrerpolicy="no-referrer" title="Message body"></iframe>
                        @else
                            <pre class="mail-text">{{ $message->text_body ?: 'No body available.' }}</pre>
                        @endif
                    </div>

                    @if ($message->attachments->count())
                        <div class="mail-attachments">
                            <h6><i class="fa fa-paperclip"></i> Attachments</h6>
                            @foreach ($message->attachments as $attachment)
                                @if ($attachment->storage_path || $attachment->content)
                                    <a href="{{ route('admin.mail.attachment', [$message->id, $attachment->id]) }}" class="mail-attachment">
                                        <i class="fa fa-file"></i> {{ $attachment->filename }}
                                        <span class="text-muted">({{ number_format($attachment->size / 1024, 1) }} KB)</span>
                                    </a>
                                @else
                                    <span class="mail-attachment disabled">
                                        <i class="fa fa-file"></i> {{ $attachment->filename }}
                                        <span class="text-muted">{{ $attachment->error }}</span>
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    @if ($message->direction === 'inbound')
                    <div class="mail-reply">
                        <h6>Reply</h6>
                        <form method="post" action="{{ route('admin.mail.reply', $message->id) }}">
                            @csrf
                            <input type="hidden" name="in_reply_to" value="{{ $message->message_id }}">
                            <input type="hidden" name="references" value="{{ trim(($message->references ? $message->references . ' ' : '') . ($message->message_id ?? '')) }}">
                            <div class="form-group">
                                <input type="text" name="to" class="form-control" value="{{ $message->from_email }}" required>
                            </div>
                            <div class="form-group">
                                <input type="text" name="subject" class="form-control" value="{{ preg_match('/^re:/i', (string) $message->subject) ? $message->subject : 'Re: ' . $message->subject }}" required>
                            </div>
                            <div class="form-group">
                                <textarea name="body" class="form-control ckeditor" rows="6" required></textarea>
                            </div>
                            <button class="btn btn-primary"><i class="fa fa-paper-plane"></i> Send reply</button>
                        </form>
                    </div>
                    @endif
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
