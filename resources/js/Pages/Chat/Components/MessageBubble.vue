<script setup>
import AudioMessagePlayer from './AudioMessagePlayer.vue';

defineProps({
    message: { type: Object, required: true },
    replySnippet: { type: Function, required: true },
    isSingleEmoji: { type: Function, required: true },
});

const emit = defineEmits(['reply']);
</script>

<template>
    <div
        class="max-w-xs rounded-lg px-3 py-2 text-sm shadow-sm"
        :class="
            message.is_mine
                ? 'bg-[#3390EC] text-white'
                : 'bg-slate-700 text-slate-100'
        "
    >
        <div
            v-if="message.reply_to"
            class="mb-2 border-l-2 pl-2 text-xs opacity-90"
            :class="
                message.is_mine ? 'border-blue-200/70' : 'border-slate-400'
            "
        >
            <div class="font-medium">{{ message.reply_to.sender_name }}</div>
            <div class="truncate text-[11px] opacity-80">
                {{ replySnippet(message.reply_to.body, 80) }}
            </div>
        </div>
        <div
            v-if="message.attachments?.length"
            class="mb-2 space-y-2"
        >
            <template v-for="att in message.attachments" :key="att.id">
                <div v-if="att.type === 'image'" class="overflow-hidden rounded-md">
                    <a :href="att.url" target="_blank" rel="noopener noreferrer" class="block">
                        <img
                            :src="att.url"
                            :alt="att.original_name"
                            class="max-h-64 max-w-full object-contain"
                            loading="lazy"
                        />
                    </a>
                </div>
                <AudioMessagePlayer
                    v-else-if="att.type === 'audio'"
                    :url="att.url"
                    :mime-type="att.mime_type"
                    :original-name="att.original_name"
                    :is-mine="message.is_mine"
                />
                <div v-else-if="att.type === 'video'" class="min-w-[200px] max-w-full">
                    <video controls preload="metadata" class="max-h-64 w-full rounded">
                        <source :src="att.url" :type="att.mime_type" />
                        Your browser does not support video.
                    </video>
                    <div class="mt-0.5 truncate text-[10px] opacity-70">{{ att.original_name }}</div>
                </div>
                <div
                    v-else
                    class="flex items-center gap-2 rounded border border-slate-600 bg-slate-800/60 px-2 py-1.5"
                >
                    <span class="text-lg">📄</span>
                    <a
                        :href="att.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        download
                        class="truncate text-sm underline hover:no-underline"
                    >
                        {{ att.original_name }}
                    </a>
                </div>
            </template>
        </div>
        <div class="flex items-start justify-between gap-2">
            <button
                type="button"
                class="shrink-0 rounded p-0.5 opacity-60 hover:opacity-100"
                title="Reply"
                @click.stop="emit('reply', message)"
            >
                <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M10 9V5l-7 7 7 7v-4.1c5 0 8.5 1.6 11 5.1-1.5-1.4-3-1.9-4.5-2v2.2c0 1.2-.4 2.2-1.1 3.1L10 9z" />
                </svg>
            </button>
            <p
                class="min-w-0 flex-1"
                :class="{ 'text-4xl leading-none': isSingleEmoji(message.body) }"
            >
                {{ message.body }}
            </p>
        </div>
        <div class="mt-1 flex items-center justify-end gap-1 text-[10px] opacity-70">
            <span>{{ new Date(message.created_at).toLocaleTimeString() }}</span>
            <span v-if="message.is_mine">
                <span v-if="!message.read_at" class="text-slate-400">✓✓</span>
                <span v-else class="text-sky-300">✓✓</span>
            </span>
        </div>
    </div>
</template>
