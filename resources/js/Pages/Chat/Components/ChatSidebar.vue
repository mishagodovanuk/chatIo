<script setup>
defineProps({
    users: { type: Array, required: true },
    currentUserId: { type: Number, required: true },
    selectedUserId: { type: Number, default: null },
    unreadFor: { type: Function, required: true },
});

const emit = defineEmits(['open']);
const model = defineModel({ type: String, default: '' });
</script>

<template>
    <aside class="flex w-64 flex-col overflow-hidden rounded-lg bg-slate-900 shadow-sm">
        <div class="border-b border-slate-800 px-4 py-3">
            <p class="mb-2 text-sm font-semibold text-slate-200">Chats</p>
            <input
                v-model="model"
                type="text"
                placeholder="Search..."
                class="block w-full rounded-md border-slate-700 bg-slate-900 text-xs text-slate-100 shadow-sm focus:border-blue-500 focus:ring-blue-500"
            />
        </div>
        <div class="flex-1 overflow-y-auto">
            <ul class="divide-y divide-slate-800">
                <li
                    v-for="u in users"
                    :key="u.id"
                    class="flex cursor-pointer items-center justify-between px-4 py-3 text-sm hover:bg-slate-800/70"
                    :class="{ 'bg-slate-800': u.id === selectedUserId }"
                    @click="emit('open', u.id)"
                >
                    <div class="flex items-center gap-3">
                        <div class="relative h-8 w-8 shrink-0 overflow-hidden rounded-full bg-slate-700">
                            <img
                                :src="u.avatar_url"
                                alt=""
                                class="h-8 w-8 object-cover"
                                @error="$event.target.style.display='none'; $event.target.nextElementSibling?.classList.remove('hidden')"
                            />
                            <div
                                class="absolute inset-0 hidden flex items-center justify-center text-xs font-semibold text-slate-100"
                            >
                                {{ u.name?.slice(0, 2).toUpperCase() ?? '?' }}
                            </div>
                        </div>
                        <div class="min-w-0">
                            <div class="truncate text-slate-100">{{ u.name }}</div>
                            <div class="truncate text-xs text-slate-400">{{ u.email }}</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 pointer-events-none">
                        <span
                            v-if="unreadFor(u.id) > 0"
                            class="inline-flex min-w-[1.5rem] justify-center rounded-full bg-blue-500 px-2 py-0.5 text-[10px] font-semibold text-white"
                        >
                            {{ unreadFor(u.id) }}
                        </span>
                        <button
                            type="button"
                            class="text-xs font-medium text-slate-400 hover:text-slate-100"
                            @click.stop="emit('open', u.id)"
                        >
                            Open
                        </button>
                    </div>
                </li>
            </ul>
        </div>
    </aside>
</template>
