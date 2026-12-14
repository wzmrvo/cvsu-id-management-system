<x-layouts.portal role="registrar" active="messages" title="{{ $thread->subject }}">
    <x-ui.page-header :title="$thread->subject" :subtitle="$thread->category->label().' · '.$thread->status->label()" :crumbs="[['Registrar workspace', route('registrar.overview')], ['Messages', route('registrar.messages.index')], ['Thread', null]]">
        <x-slot:actions>
            <x-ui.button variant="outline" size="sm" href="{{ route('registrar.messages.index') }}">← Back to Inbox</x-ui.button>
            <x-ui.delete-conversation-modal :action="route('registrar.messages.destroy', $thread)" />
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>
    @endif

    <div class="grid gap-6 {{ $thread->kind->value === 'announcement' ? 'max-w-3xl' : 'lg:grid-cols-3' }}">
        <div class="space-y-4 {{ $thread->kind->value === 'announcement' ? '' : 'lg:col-span-2' }}">
            @foreach ($thread->messages as $msg)
                <x-ui.card>
                    @if ($thread->kind->value === 'announcement')
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-cvsu-green">Cavite State University · Official Announcement</p>
                                <p class="text-sm font-bold text-cvsu-ink">{{ $thread->subject }}</p>
                            </div>
                            <span class="text-xs text-gray-500">{{ $msg->created_at?->format('M j, Y · g:i A') }}</span>
                        </div>
                    @else
                        <div class="flex items-center justify-between text-xs text-gray-500">
                            <span class="font-semibold text-cvsu-green-dark">{{ $msg->sender?->name ?? ucfirst($msg->sender_role) }} ({{ ucfirst($msg->sender_role) }})</span>
                            <span>{{ $msg->created_at?->format('M j, Y · g:i A') }}</span>
                        </div>
                    @endif
                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-gray-800">{{ $msg->body }}</p>
                    @if ($thread->kind->value === 'announcement')
                        <p class="mt-3 border-t border-gray-100 pt-2.5 text-[11px] font-medium text-cvsu-green">
                            ✓ Broadcast delivered to {{ $msg->recipients->count() }} recipient(s)
                        </p>
                    @elseif ($msg->sender_id === auth()->id())
                        @php $rec = $msg->recipients->where('user_id', '!=', auth()->id())->first(); @endphp
                        <p class="mt-2 text-[11px] {{ $msg->email_status->value === 'failed' ? 'text-amber-700 font-medium' : 'text-cvsu-green font-medium' }}">
                            @if ($msg->email_status->value === 'sent' || $rec?->emailed_at)
                                ✓ Delivered to portal &amp; {{ $rec?->recipient_email ?? 'CvSU email' }} ({{ ($rec?->emailed_at ?? $msg->created_at)?->format('M j, g:i A') }})
                            @elseif ($msg->email_status->value === 'failed')
                                Delivered in-app (Email delivery failed)
                            @elseif ($msg->email_status->value === 'queued')
                                ✓ Delivered in-app · Email queued to {{ $rec?->recipient_email ?? 'CvSU email' }}
                            @else
                                ✓ Delivered
                            @endif
                        </p>
                    @endif
                </x-ui.card>
            @endforeach

            @if ($thread->kind->value !== 'announcement')
                <x-ui.card title="Reply">
                    <form method="POST" action="{{ route('registrar.messages.reply', $thread) }}" class="space-y-3">
                        @csrf
                        <textarea name="body" rows="4" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ old('body') }}</textarea>
                        <p class="text-xs text-gray-500">Do not send passwords or ID photos here. <a href="{{ route('legal.privacy') }}" target="_blank" class="text-cvsu-green underline">Privacy Policy</a></p>
                        <x-ui.button type="submit" busy>Send reply</x-ui.button>
                    </form>
                </x-ui.card>
            @endif
        </div>

        @if ($thread->kind->value !== 'announcement')
            <div class="space-y-4">
                <x-ui.card title="Thread controls">
                    <form method="POST" action="{{ route('registrar.messages.status', $thread) }}" class="space-y-3 text-sm">
                        @csrf
                        <input type="hidden" name="action" value="assign">
                        <label class="block text-xs font-medium text-gray-700">Assigned to</label>
                        <select name="assigned_to" class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs">
                            <option value="">Unassigned</option>
                            @foreach ($staffMembers as $staff)
                                <option value="{{ $staff->id }}" @selected($thread->assigned_to === $staff->id)>{{ $staff->name }}</option>
                            @endforeach
                        </select>
                        <x-ui.button type="submit" size="sm" variant="outline" class="w-full justify-center">Update assignee</x-ui.button>
                    </form>

                    <form method="POST" action="{{ route('registrar.messages.status', $thread) }}" class="mt-3 border-t border-gray-100 pt-3">
                        @csrf
                        <input type="hidden" name="action" value="{{ $thread->status->value === 'closed' ? 'reopen' : 'close' }}">
                        <x-ui.button type="submit" size="sm" variant="outline" class="w-full justify-center">
                            {{ $thread->status->value === 'closed' ? 'Reopen thread' : 'Close thread' }}
                        </x-ui.button>
                    </form>
                </x-ui.card>
            </div>
        @endif
    </div>
</x-layouts.portal>
