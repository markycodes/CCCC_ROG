@if (! request()->routeIs('dashboard'))
    <button class="welcome-manta manta-floating-launcher" type="button" data-open-modal="manta-assistant-sheet" aria-label="Talk with Manta" aria-controls="manta-assistant-sheet" aria-haspopup="dialog">
        <div class="manta" aria-hidden="true">
            <div class="left"><img src="{{ asset('assets/img/manta_hand.png') }}" class="hand" alt=""></div>
            <img src="{{ asset('assets/img/manta_hand.png') }}" class="hand" alt="">
            <img src="{{ asset('assets/img/manta_body.png') }}" class="body" alt="">
        </div>
        <span class="manta-assistant-label">Ask Manta</span>
    </button>
@endif

<dialog class="app-modal bottom-sheet manta-assistant-sheet" id="manta-assistant-sheet" aria-labelledby="manta-assistant-title">
    <div class="modal-header">
        <div>
            <span class="eyebrow">MANTA CHAT</span>
            <h2 id="manta-assistant-title">Chat with Manta</h2>
            <p class="muted">I can chat, share practical tips, and help with information available to your {{ auth()->user()->roleLabel(auth()->user()->activeRole()) }} account.</p>
        </div>
        <button type="button" class="modal-close" data-close-modal aria-label="Close assistant">×</button>
    </div>
    <div class="manta-assistant-body">
        <div class="manta-chat-messages" data-manta-messages aria-live="polite">
            <div class="manta-message is-assistant">
                <span class="manta-message-avatar" aria-hidden="true"><img src="{{ asset('assets/img/manta_body.png') }}" alt=""></span>
                <div><strong>Manta</strong><p>Hi {{ explode(' ', auth()->user()->name)[0] }}! Ask me about your work, say hello, ask for a planning tip, or just start a conversation.</p></div>
            </div>
        </div>
        <div class="manta-chat-suggestions" data-manta-suggestions>
            <button type="button" data-manta-question="What can you help me with?">What can you do?</button>
            <button type="button" data-manta-question="Give me an overview of my work">My overview</button>
            <button type="button" data-manta-question="Tell me a joke">Tell me a joke</button>
            <button type="button" data-manta-question="Give me a planning tip">Planning tip</button>
        </div>
        <form class="manta-chat-form" data-manta-form data-manta-confirm-url="{{ route('manta.confirm') }}" data-manta-cancel-url="{{ route('manta.cancel') }}" action="{{ route('manta.ask') }}" method="POST">
            @csrf
            <input type="text" name="question" maxlength="500" placeholder="Ask Manta or start a chat..." autocomplete="off" required>
            <button type="button" data-manta-send aria-label="Send message">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h15M13 6l6 6-6 6"/></svg>
            </button>
        </form>
    </div>
</dialog>
