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
                            <h3 class="mail-title">Mail</h3>
                            <p class="mail-subtitle">{{ $unread }} unread</p>
                        </div>
                        <div class="mail-header-actions">
                            @include('admin.mail._install')
                            <a href="{{ route('admin.mail.compose') }}" class="btn btn-primary btn-round mail-compose-btn">
                                <i class="fa fa-pen"></i> Compose
                            </a>
                        </div>
                    </div>

                    <p id="mail-install-hint" class="mail-install-hint" hidden></p>

                    @include('admin.mail._flash')

                    <div class="mail-tabs">
                        <a class="{{ $folder === 'inbox' ? 'active' : '' }}" href="{{ route('admin.mail.inbox') }}">Inbox</a>
                        <a class="{{ $folder === 'sent' ? 'active' : '' }}" href="{{ route('admin.mail.sent') }}">Sent</a>
                        <a class="{{ $folder === 'starred' ? 'active' : '' }}" href="{{ route('admin.mail.starred') }}">Starred</a>
                        <a class="{{ $folder === 'trash' ? 'active' : '' }}" href="{{ route('admin.mail.trash') }}">Trash</a>
                        <a class="mail-settings-link" href="{{ route('admin.mail.settings') }}"><i class="fa fa-cog"></i> Settings</a>
                    </div>

                    <form method="get" action="{{ url()->current() }}" class="mail-search">
                        <input type="text" name="q" value="{{ $q }}" placeholder="Search mail..." class="form-control">
                        <button class="btn btn-secondary" type="submit"><i class="fa fa-search"></i></button>
                    </form>

                    <div class="mail-list">
                        @forelse ($messages as $message)
                            <a href="{{ route('admin.mail.show', $message->id) }}" class="mail-row {{ $message->is_read ? '' : 'unread' }}">
                                <span class="mail-dot"></span>
                                <span class="mail-from">
                                    {{ $message->direction === 'outbound' ? 'To: ' . implode(', ', $message->toList()) : ($message->from_name ?: $message->from_email) }}
                                </span>
                                <span class="mail-main">
                                    <span class="mail-subject">{{ $message->subject ?: '(no subject)' }}</span>
                                    <span class="mail-snippet">{{ $message->snippet(90) }}</span>
                                </span>
                                @if ($message->has_attachments)
                                    <i class="fa fa-paperclip mail-clip"></i>
                                @endif
                                @if ($message->is_starred)
                                    <i class="fa fa-star mail-star"></i>
                                @endif
                                @if ($message->direction === 'outbound')
                                    <span class="mail-status {{ $message->status }}">{{ $message->status }}</span>
                                @endif
                                <span class="mail-date">{{ optional($message->sent_at ?: $message->received_at)->format('M j, H:i') }}</span>
                            </a>
                        @empty
                            <div class="mail-empty">
                                <i class="fa fa-inbox"></i>
                                <p>No messages in {{ $folder }}.</p>
                            </div>
                        @endforelse
                    </div>

                    <div class="mail-pagination">{{ $messages->links('pagination::bootstrap-4') }}</div>
                </div>
            </div>
        </div>
    </div>

    <a href="{{ route('admin.mail.compose') }}" class="mail-fab" aria-label="Compose"><i class="fa fa-pen"></i></a>
@endsection
