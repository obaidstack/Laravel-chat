<div class="w-full overflow-hidden">
    <div class="border-b flex flex-col overflow-hidden min-h-0 grow h-full">
        {{-- Header --}}
        <header class="w-full sticky inset-x-0 flex pb-[5px] pt-[5px] top-0 z-10 bg-white border-b">
            <div class="flex w-full items-center px-2 lg:px-4 gap-2 md:gap-5">
                <a href="#" class="shrink-0 lg:hidden">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="size-6">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M6.75 15.75 3 12m0 0 3.75-3.75M3 12h18" />
                    </svg>
                </a>
                {{-- avatar --}}
                <div class="shrink-0">
                    <x-avatar class="h-9 w-9 lg:w-11 lg:h-11" />
                </div>
                <h6 class="font-bold truncate">{{ $selectedConversation?->getReceiver()->email }}</h6>
            </div>
        </header>

        {{-- Body --}}
        <main
            x-ref="messages"
            x-data="{
                loadingOlder: false,
                scrollToBottom() {
                    this.$nextTick(() => {
                        const el = this.$refs.messages;
                        if (el) {
                            el.scrollTop = el.scrollHeight;
                        }
                    });
                }
            }"
            x-init="
                window.Echo.private('conversation.{{ $selectedConversation->id }}')
                    .listen('.message.sent', event => $wire.receiveMessage(event.message));

                window.Echo.private('App.Models.User.{{ auth()->id() }}')
                    .listen('.message.acknowledged', event => $wire.acknowledgeMessage(event.message));

                scrollToBottom()
            "
            @scroll.passive="if ($refs.messages.scrollTop <= 120 && !loadingOlder && {{ $hasMoreMessages ? 'true' : 'false' }}) {
                loadingOlder = true;
                const previousHeight = $refs.messages.scrollHeight;
                $wire.loadOlderMessages().then(() => {
                    $nextTick(() => {
                        $refs.messages.scrollTop = $refs.messages.scrollHeight - previousHeight;
                        loadingOlder = false;
                    });
                });
            }"
            @message-sent.window="scrollToBottom()"
            class="flex flex-col gap-3 p-2.5 overflow-y-auto flex-grow min-h-0 overscroll-contain overflow-x-hidden w-full my-auto">

            <div x-show="loadingOlder" x-cloak
                class="sticky top-0 z-10 self-center rounded-full bg-white px-3 py-1 text-xs text-gray-500 shadow">
                Loading older messages...
            </div>

            @if($loadedMessages)

            @php
                $prevMsg = null;
            @endphp

            @foreach ($loadedMessages as $key => $msg)

            {{-- previous message tracking --}}
            @if ($key > 0)

                @php
                    $prevMsg = $loadedMessages->get($key - 1);
                @endphp

            @endif

            <div @class([
                'max-w-[85%] md:max-w-[78%] flex w-auto gap-2 relative mt-2',
                'ml-auto' => $msg->sender_id === auth()->id()
            ])>
                {{-- avatar --}}
                <div @class([
                    'shrink-0',
                    'invisible' => $prevMsg?->sender_id === $msg->sender_id,
                    'hidden' => $msg->sender_id === auth()->id()
                ])>
                    <x-avatar />
                </div>

                {{-- message body --}}
                <div @class([
                    'flex flex-wrap text-[15px] rounded-xl p-2.5 flex flex-col text-black',
                    'rounded-bl-none border border-gray-200/40 bg-gray-300' => !($msg->sender_id === auth()->id()),
                    'rounded-br-none bg-blue-500/80 text-white' => $msg->sender_id === auth()->id(),
                ])>
                    <p class="whitespace-normal truncate text-sm md:text-base tracking-wide lg:tracking-normal">
                        {{ $msg->body }}
                    </p>

                    @if($msg->attachment)
                        @php($attachmentUrl = asset('storage/' . ltrim($msg->attachment, '/')))
                        @if(str_starts_with((string) $msg->attachment, 'attachments/') && in_array(strtolower(pathinfo($msg->attachment, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp']))
                            <img src="{{ $attachmentUrl }}" alt="Attachment"
                                class="mt-2 max-h-64 max-w-full rounded-lg object-contain" />
                        @else
                            <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener"
                                class="mt-2 break-all text-sm underline">
                                Open attachment
                            </a>
                        @endif
                    @endif

                    <div class="ml-auto mt-1 flex items-center gap-2">
                        <p @class([
                            'text-xs',
                            'text-gray-500' => !($msg->sender_id === auth()->id()),
                            'text-white' => $msg->sender_id === auth()->id(),
                        ])>{{ $msg->created_at->format('g:i A') }}</p>
                        {{-- message status, only show if belongs to auth --}}
                        @if($msg->sender_id === auth()->id())
                            <div>
                                {{-- double ticks --}}
                                @if ($msg->isRead())

                                    <span @class(['text-gray-200'])>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor"
                                            class="bi bi-check2-all" viewBox="0 0 16 16">
                                            <path
                                                d="M12.354 4.354a.5.5 0 0 0-.708-.708L5 10.293 1.854 7.146a.5.5 0 1 0-.708.708l3.5 3.5a.5.5 0 0 0 .708 0zm-4.208 7-.896-.897.707-.707.543.543 6.646-6.647a.5.5 0 0 1 .708.708l-7 7a.5.5 0 0 1-.708 0" />
                                            <path d="m5.354 7.146.896.897-.707.707-.897-.896a.5.5 0 1 1 .708-.708" />
                                        </svg>
                                    </span>
                                @else
                                    {{-- single ticks --}}
                                    <span @class(['text-gray-200'])>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor"
                                            class="bi bi-check2" viewBox="0 0 16 16">
                                            <path
                                                d="M13.854 3.646a.5.5 0 0 1 0 .708l-7 7a.5.5 0 0 1-.708 0l-3.5-3.5a.5.5 0 1 1 .708-.708L6.5 10.293l6.646-6.647a.5.5 0 0 1 .708 0" />
                                        </svg>
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            @endforeach
            @endif
        </main>

        {{-- send message --}}
        <footer class="shrink-0 z-10 bg-white inset-x-0">

            <div class="p-2 border-t">
                <form x-data="{
                        body: $wire.entangle('body').live,
                        preview: null,
                        fileName: '',
                        handleFile(event) {
                            const file = event.target.files && event.target.files[0];

                            if (this.preview) {
                                URL.revokeObjectURL(this.preview);
                            }

                            if (file && file.type.startsWith('image/')) {
                                this.preview = URL.createObjectURL(file);
                            } else {
                                this.preview = null;
                            }

                            this.fileName = file ? file.name : '';
                        },
                        clearPreview() {
                            if (this.preview) {
                                URL.revokeObjectURL(this.preview);
                            }

                            this.preview = null;
                            this.fileName = '';
                            const input = document.getElementById('fileInput');

                            if (input) {
                                input.value = '';
                            }

                            this.$wire.set('att_file', null);
                        }
                    }" @submit.prevent="$wire.send().then(() => {
                        clearPreview();
                    })" method="POST" autocapitalize="off">
                    @csrf

                    {{-- attachment preview --}}
                    <template x-if="preview">
                        <div class="flex justify-center">
                            <div class="relative mt-1 mb-1 inline-block">
                                <button type="button" @click="clearPreview()" aria-label="Remove selected attachment"
                                    class="absolute -top-2 -right-2 flex h-6 w-6 items-center justify-center rounded-full bg-red-500 text-xs font-bold text-white shadow-md">
                                    X
                                </button>
                                <img :src="preview" alt="Selected attachment preview"
                                    class="max-h-20 rounded-lg border border-gray-200 object-contain" />
                            </div>
                        </div>
                    </template>

                    <template x-if="!preview && fileName">
                        <div class="mb-2 flex justify-center">
                            <div
                                class="relative inline-flex max-w-full items-center gap-2 rounded-lg border border-gray-200 bg-gray-100 px-2 py-1 text-xs text-gray-600">
                                <span class="truncate" x-text="fileName"></span>
                                <button type="button" @click="clearPreview()" aria-label="Remove selected attachment"
                                    class="flex h-5 w-5 items-center justify-center rounded-full bg-red-500 text-[10px] font-bold text-white">
                                    X
                                </button>
                            </div>
                        </div>
                    </template>
                    {{-- end of attachment preview --}}

                    <input type="hidden" autocomplete="false" style="display:none">

                    <div class="grid sm:grid-cols-12">
                        <input x-model="body" type="text" autocomplete="off" autofocus
                            placeholder="write your message here" maxlength="1700"
                            class="col-span-9 bg-gray-100 border-0 outline-0 focus:border-0 focus:ring-0 hover:ring-0 rounded-lg  focus:outline-none" />

                        {{-- file/image upload --}}

                        <label
                            class="col-span-1 h-full flex items-center justify-center rounded cursor-pointer border border-gray-300">
                            <input type="file" class="hidden" wire:model="att_file" x-on:change="handleFile($event)"
                                id="fileInput" />
                            @error('att_file') <span class="text-red-500">{{ $message }}</span> @enderror
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                stroke="currentColor" class="size-6">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                            </svg>

                        </label>

                        {{-- end of file/image upload --}}

                    <button x-bind:disabled="!(body && body.trim()) && !fileName" class="col-span-2" type='submit'>Send</button>

                    </div>



                </form>
                @error('body')
                    <p>{{ $message }}</p>
                @enderror
            </div>
        </footer>
    </div>
</div>