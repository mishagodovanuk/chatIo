<script setup>
import { ref, nextTick, onMounted, onUnmounted } from 'vue';

const IMAGE_EXTENSIONS = /\.(jpe?g|png|gif|webp)$/i;

const props = defineProps({
    body: { type: String, default: '' },
    processing: { type: Boolean, default: false },
    replyingTo: { type: Object, default: null },
    selectedFiles: { type: Array, default: () => [] },
    emojis: { type: Array, default: () => [] },
    replySnippet: { type: Function, default: (t, len) => (t && t.length > len ? t.slice(0, len) + '…' : t || '') },
});

const emit = defineEmits(['update:body', 'submit', 'cancel-reply', 'add-files', 'remove-file']);

const fileInputRef = ref(null);
const showEmojiPicker = ref(false);
const emojiPickerRef = ref(null);
const isDragging = ref(false);

const isImageFile = (f) => {
    const type = (f.type || '').toLowerCase();

    if (type.startsWith('image/')) return true;

    return f.name && IMAGE_EXTENSIONS.test(f.name);
};

const previewUrl = (file) => (isImageFile(file) ? URL.createObjectURL(file) : '');

const triggerFileInput = () => fileInputRef.value?.click();

const onFileChange = (e) => {
    const list = Array.from(e.target?.files || []);
    if (list.length) emit('add-files', list);
    if (fileInputRef.value) fileInputRef.value.value = '';
};

const onDrop = (e) => {
    isDragging.value = false;
    const files = e.dataTransfer?.files;

    if (!files?.length) return;

    emit('add-files', Array.from(files));
};

const handleDocumentClick = (e) => {
    if (!showEmojiPicker.value) return;
    if (emojiPickerRef.value?.contains(e.target)) return;

    showEmojiPicker.value = false;
};

onMounted(() => document.addEventListener('click', handleDocumentClick));
onUnmounted(() => document.removeEventListener('click', handleDocumentClick));
</script>

<template>
    <form
        class="relative border-t border-slate-800 p-4"
        :class="{ 'ring-2 ring-blue-500/50 ring-inset rounded-lg': isDragging }"
        @submit.prevent="emit('submit')"
        @dragover.prevent="isDragging = true"
        @dragleave.prevent="isDragging = false"
        @drop.prevent="onDrop"
    >
        <div
            v-if="isDragging"
            class="absolute inset-0 z-10 flex items-center justify-center rounded-lg bg-slate-900/90 text-sm font-medium text-slate-200"
        >
            Drop files here
        </div>
        <div
            v-if="replyingTo"
            class="mb-2 flex items-center justify-between gap-2 rounded-lg border border-slate-700 bg-slate-800/80 px-3 py-2 text-sm"
        >
            <div class="min-w-0 flex-1">
                <div class="font-medium text-slate-200">Replying to {{ replyingTo.sender_name }}</div>
                <div class="truncate text-xs text-slate-400">{{ replySnippet(replyingTo.body, 50) }}</div>
            </div>
            <button
                type="button"
                class="shrink-0 rounded p-1 text-slate-400 hover:bg-slate-700 hover:text-slate-200"
                title="Cancel reply"
                @click="emit('cancel-reply')"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div v-if="selectedFiles.length" class="mb-2 flex flex-wrap gap-2">
            <div
                v-for="(file, idx) in selectedFiles"
                :key="idx"
                class="relative flex items-center gap-2 rounded-lg border border-slate-600 bg-slate-800/80 p-2"
            >
                <img
                    v-if="isImageFile(file)"
                    :src="previewUrl(file)"
                    alt=""
                    class="h-12 w-12 rounded object-cover"
                />
                <span
                    v-else
                    class="flex h-12 w-12 items-center justify-center rounded bg-slate-700 text-lg"
                >
                    {{ (file.type || '').startsWith('audio/') ? '🎵' : (file.type || '').startsWith('video/') ? '🎬' : '📄' }}
                </span>
                <span class="max-w-[120px] truncate text-xs text-slate-300">{{ file.name }}</span>
                <button
                    type="button"
                    class="rounded p-0.5 text-slate-400 hover:bg-slate-600 hover:text-slate-200"
                    title="Remove"
                    @click="emit('remove-file', idx)"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <div class="relative flex-1">
                <div class="flex items-center gap-2">
                    <input
                        ref="fileInputRef"
                        type="file"
                        accept="image/*,audio/*,video/*,.pdf,.doc,.docx,.xls,.xlsx,.txt,.csv,.zip,.rar,application/pdf"
                        multiple
                        class="hidden"
                        @change="onFileChange"
                    />
                    <button
                        type="button"
                        class="rounded-md px-2 py-1 text-slate-200 hover:bg-slate-800"
                        title="Attach files"
                        @click="triggerFileInput"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                        </svg>
                    </button>
                    <button
                        type="button"
                        class="rounded-md px-2 py-1 text-xl text-slate-200 hover:bg-slate-800"
                        @click="showEmojiPicker = !showEmojiPicker"
                    >
                        😊
                    </button>
                    <input
                        :value="body"
                        type="text"
                        placeholder="Type a message or attach files..."
                        class="block w-full rounded-md border-slate-700 bg-slate-900 text-sm text-slate-100 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        @input="emit('update:body', $event.target.value)"
                    />
                </div>
                <div
                    v-if="showEmojiPicker"
                    ref="emojiPickerRef"
                    class="absolute bottom-full left-0 mb-2 max-h-64 w-64 overflow-y-auto rounded-md border border-slate-700 bg-slate-900 p-2 shadow-lg"
                >
                    <div class="grid grid-cols-8 gap-1 text-xl">
                        <button
                            v-for="emoji in emojis"
                            :key="emoji"
                            type="button"
                            class="rounded hover:bg-slate-800"
                            @click="emit('update:body', body + emoji)"
                        >
                            {{ emoji }}
                        </button>
                    </div>
                </div>
            </div>
            <button
                type="submit"
                class="inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 disabled:opacity-50"
                :disabled="processing || (!body.trim() && !selectedFiles.length)"
            >
                Send
            </button>
        </div>
    </form>
</template>
