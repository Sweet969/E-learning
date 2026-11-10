@props([
    'id' => 'confirmModal',
    'title' => 'Konfirmasi Tindakan',
    'message' => 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
    'confirmText' => 'Ya, Lanjutkan',
    'confirmClass' => 'btn-danger',
    'formAction' => '#',
    'formMethod' => 'POST',
])

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="{{ $id }}Label">{{ $title }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ $formAction }}" method="POST" id="{{ $id }}Form">
                @csrf
                @if (strtoupper($formMethod) !== 'POST' && strtoupper($formMethod) !== 'GET')
                    @method($formMethod)
                @endif
                <div class="modal-body">
                    {{ $slot->isNotEmpty() ? $slot : $message }}
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn {{ $confirmClass }} btn-sm">{{ $confirmText }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
