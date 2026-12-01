{{-- Intelligent FAQ chatbot widget (Guests and Patients) --}}
<div id="chatbot" class="dc-chat">
    <button id="chat-toggle" class="btn dc-chat-btn" title="Ask our assistant" aria-label="Open chat"><i class="bi bi-chat-dots-fill"></i></button>
    <div id="chat-panel" class="card d-none">
        <div class="card-header d-flex justify-content-between align-items-center dc-chat-head">
            <div class="d-flex align-items-center gap-2">
                <span class="bot-av"><i class="bi bi-robot"></i></span>
                <div class="lh-sm"><div class="fw-bold">DermaCare assistant</div><div class="online">Online · replies instantly</div></div>
            </div>
            <button class="btn btn-sm text-white" id="chat-close" aria-label="Close chat"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="card-body" id="chat-body">
            <div class="chat-msg bot">Hi! 👋 I can answer common questions about our clinic, services, fees and skin care.
                I can't diagnose skin problems, but I can help you find the right dermatologist.</div>
        </div>
        <div class="px-3 pb-2 pt-2 d-flex flex-wrap gap-1" id="chat-suggest">
            <button class="btn btn-outline-secondary btn-sm chat-chip">What are your opening hours?</button>
            <button class="btn btn-outline-secondary btn-sm chat-chip">How much is a consultation?</button>
            <button class="btn btn-outline-secondary btn-sm chat-chip">How do I book an appointment?</button>
            <a class="btn btn-soft btn-sm rounded-pill" style="font-size:.76rem" href="{{ route('find-doctor') }}"><i class="bi bi-stars"></i> Which doctor should I see?</a>
        </div>
        <form id="chat-form" class="card-footer d-flex gap-2 p-2">
            <input class="form-control form-control-sm" id="chat-input" maxlength="500" placeholder="Type your question…" autocomplete="off">
            <button class="btn btn-primary btn-sm px-3" aria-label="Send"><i class="bi bi-send-fill"></i></button>
        </form>
    </div>
</div>
@push('scripts')
<script>
window.DC_CHAT = { ask: "{{ route('chat.ask') }}", rate: "{{ url('/chat') }}" };
</script>
@endpush
