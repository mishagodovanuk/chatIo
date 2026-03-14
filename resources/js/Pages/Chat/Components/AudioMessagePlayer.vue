<script setup>
import { ref, reactive, onUnmounted } from 'vue';

const props = defineProps({
    url: { type: String, required: true },
    mimeType: { type: String, default: '' },
    originalName: { type: String, default: '' },
    isMine: { type: Boolean, default: true },
});

const audioEl = ref(null);
const state = reactive({ currentTime: 0, duration: 0, playing: false, volume: 1, seeking: false });

const formatTime = (s) => {
    const m = Math.floor(s / 60);
    const sec = Math.floor(s % 60);
    return `${m}:${sec.toString().padStart(2, '0')}`;
};

const toggle = () => {
    if (!audioEl.value) return;

    if (audioEl.value.paused) {
        audioEl.value.play();
        state.playing = true;
    } else {
        audioEl.value.pause();
        state.playing = false;
    }
};

const onTimeUpdate = () => {
    if (!state.seeking && audioEl.value) state.currentTime = audioEl.value.currentTime;
};

const onLoadedMetadata = () => {
    if (!audioEl.value) return;
    state.duration = Number.isFinite(audioEl.value.duration) ? audioEl.value.duration : 0;
    state.currentTime = audioEl.value.currentTime ?? 0;
    state.volume = audioEl.value.volume ?? 1;
};

const onEnded = () => {
    state.playing = false;
    state.currentTime = 0;
    state.seeking = false;
};

const seek = (value) => {
    const t = parseFloat(value);

    if (audioEl.value) {
        audioEl.value.currentTime = t;
        state.currentTime = t;
    }
};

const setVolume = (value) => {
    const v = parseFloat(value);

    if (audioEl.value) {
        audioEl.value.volume = v;
        state.volume = v;
    }
};

const toggleMute = () => {
    const newVol = state.volume > 0 ? 0 : 1;

    if (audioEl.value) audioEl.value.volume = newVol;

    state.volume = newVol;
};

onUnmounted(() => {
    if (audioEl.value) audioEl.value.pause();
});
</script>

<template>
    <div class="min-w-[220px] max-w-[280px]">
        <div
            class="flex items-center gap-2 rounded-xl py-1.5 px-2"
            :class="isMine ? 'bg-white/15' : 'bg-slate-600/50'"
        >
            <audio
                ref="audioEl"
                preload="metadata"
                class="hidden"
                @timeupdate="onTimeUpdate"
                @loadedmetadata="onLoadedMetadata"
                @ended="onEnded"
            >
                <source :src="url" :type="mimeType" />
            </audio>
            <button
                type="button"
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full transition hover:opacity-90"
                :class="isMine ? 'bg-white/25 text-white' : 'bg-slate-500/50 text-slate-100'"
                @click="toggle"
            >
                <svg v-if="!state.playing" class="h-4 w-4 ml-0.5" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M8 5v14l11-7z" />
                </svg>
                <svg v-else class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z" />
                </svg>
            </button>
            <div class="min-w-0 flex-1">
                <input
                    type="range"
                    min="0"
                    :max="Math.max(1, state.duration)"
                    :value="state.currentTime"
                    class="h-1.5 w-full cursor-pointer rounded-full bg-white/30 accent-white"
                    :class="isMine ? 'accent-white' : 'accent-slate-300'"
                    @mousedown="state.seeking = true"
                    @mouseup="state.seeking = false"
                    @change="state.seeking = false"
                    @input="seek($event.target.value)"
                />
            </div>
            <span class="shrink-0 text-[10px] font-medium tabular-nums opacity-90">
                {{ formatTime(state.currentTime) }} / {{ formatTime(state.duration) }}
            </span>
            <div class="flex items-center gap-1 shrink-0">
                <button
                    type="button"
                    class="rounded p-0.5 opacity-80 hover:opacity-100"
                    :title="state.volume > 0 ? 'Mute' : 'Unmute'"
                    @click="toggleMute"
                >
                    <svg v-if="state.volume > 0" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M3 9v6h4l5 5V4L7 9H3zm13.5 3c0-1.77-1.02-3.29-2.5-4.03v8.05c1.48-.73 2.5-2.25 2.5-4.02zM14 3.23v2.06c2.89.86 5 3.54 5 6.71s-2.11 5.85-5 6.71v2.06c4.01-.91 7-4.49 7-8.77s-2.99-7.86-7-8.77z" />
                    </svg>
                    <svg v-else class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M16.5 12c0-1.77-1.02-3.29-2.5-4.03v2.21l2.45 2.45c.03-.2.05-.41.05-.63zm2.5 0c0 .94-.2 1.82-.54 2.64l1.51 1.51C20.63 14.91 21 13.5 21 12c0-4.28-2.99-7.86-7-8.77v2.06c2.89.86 5 3.54 5 6.71zM4.27 3L3 4.27 7.73 9H3v6h4l5 5v-6.73l4.25 4.25c-.67.52-1.42.93-2.25 1.18v2.06c1.38-.31 2.63-.95 3.69-1.81L19.73 21 21 19.73l-9-9L4.27 3zM12 4L9.91 6.09 12 8.18V4z" />
                    </svg>
                </button>
                <input
                    type="range"
                    min="0"
                    max="1"
                    step="0.05"
                    :value="state.volume"
                    class="w-12 h-1 cursor-pointer accent-white"
                    :class="isMine ? 'accent-white' : 'accent-slate-300'"
                    title="Volume"
                    @input="setVolume($event.target.value)"
                />
            </div>
        </div>
        <div class="mt-1 truncate text-[10px] opacity-75">{{ originalName }}</div>
    </div>
</template>
