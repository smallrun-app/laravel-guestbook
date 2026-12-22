<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Guestbook</title>
    <link rel="stylesheet" href="/app.css">
</head>
<body>
<header>
    <h1>Guestbook</h1>
    @if ($visitor)
        <p class="muted">{{ $visitor->name }} · <a href="/.smallrun/logout">Sign out</a></p>
    @endif
</header>

<main>
    @if (session('status'))
        <p class="status" role="status">{{ session('status') }}</p>
    @endif

    @if ($visitor)
        <form class="card" method="post" action="/messages">
            @csrf
            <label for="body">Your message</label>
            <textarea id="body" name="body" rows="4" maxlength="{{ $maxLength }}" required
                @error('body') aria-invalid="true" aria-describedby="body-error" @enderror>{{ old('body') }}</textarea>
            @error('body')
                <p class="error" id="body-error" role="alert">{{ $message }}</p>
            @enderror
            <div class="row">
                <span class="muted">At most {{ $maxLength }} characters</span>
                <button>Sign the guestbook</button>
            </div>
        </form>
    @else
        <p class="card"><a href="/.smallrun/login?next=/">Sign in</a> to write a message.</p>
    @endif

    @forelse ($messages as $entry)
        <article class="card">
            <div class="row">
                <strong>{{ $entry->user_name }}</strong>
                <time class="muted" datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->diffForHumans() }}</time>
            </div>
            <p class="body">{{ $entry->body }}</p>
            @if ($entry->canBeDeletedBy($visitor))
                <form method="post" action="/messages/{{ $entry->id }}">
                    @csrf
                    @method('delete')
                    <button class="delete" aria-label="Delete the message of {{ $entry->user_name }}">Delete</button>
                </form>
            @endif
        </article>
    @empty
        <p class="muted">No messages here yet.</p>
    @endforelse

    @if ($messages->hasPages())
        <nav class="row" aria-label="Pages">
            @if ($messages->previousPageUrl())
                <a href="{{ $messages->previousPageUrl() }}" rel="prev">Newer</a>
            @endif
            @if ($messages->nextPageUrl())
                <a class="next" href="{{ $messages->nextPageUrl() }}" rel="next">Older</a>
            @endif
        </nav>
    @endif
</main>

@if ($visitor)
    <footer class="muted">Your user id: <code>{{ $visitor->id }}</code></footer>
@endif
</body>
</html>
