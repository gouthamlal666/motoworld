@props(['emails'])
@if ($emails->isNotEmpty())
    <div>
        <p class="label">E-mails sent</p>
        <ul class="divide-y divide-neutral-100 rounded-2xl border border-neutral-200 text-sm">
            @foreach ($emails as $mail)
                <li class="flex items-center gap-3 px-4 py-2.5">
                    <x-icon name="{{ $mail->status === 'sent' ? 'send' : 'warning' }}" @class(['size-4 shrink-0', 'text-emerald-600' => $mail->status === 'sent', 'text-brand-600' => $mail->status !== 'sent'])/>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium text-ink-900">{{ $mail->type_label }}</p>
                        <p class="truncate text-xs text-neutral-500" title="{{ $mail->error }}">{{ $mail->recipient }} · {{ $mail->created_at->format('j M Y, H:i') }}{{ $mail->sender ? ' · '.$mail->sender->name : '' }}</p>
                    </div>
                    <x-status-badge :status="$mail->status"/>
                </li>
            @endforeach
        </ul>
    </div>
@endif
