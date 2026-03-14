<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps({
    users: {
        type: Array,
        required: true,
    },
});

const page = usePage();
const authUserId = computed(() => page.props.auth.user.id);

const unreadCounts = ref(
    props.users.reduce((map, user) => {
        map.set(user.id, user.unread_count ?? 0);
        return map;
    }, new Map()),
);

const query = ref('');

const filteredUsers = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) return props.users;

    return props.users.filter((u) => {
        return (
            u.name.toLowerCase().includes(q) ||
            u.email.toLowerCase().includes(q)
        );
    });
});

const unreadFor = (userId) => unreadCounts.value.get(userId) ?? 0;

const handleIncoming = (event) => {
    const message = event.message;

    if (message.recipientId === authUserId.value) {
        const current = unreadCounts.value.get(message.senderId) ?? 0;
        const next = new Map(unreadCounts.value);
        next.set(message.senderId, current + 1);
        unreadCounts.value = next;
    }
};

onMounted(() => {
    if (!window.Echo) return;

    window.Echo.private(`messages.${authUserId.value}`).listen(
        '.MessageSent',
        handleIncoming,
    );
});

onUnmounted(() => {
    if (!window.Echo) return;

    window.Echo.leave(`messages.${authUserId.value}`);
});
</script>

<template>
    <Head title="Chat" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-100">
                Users
            </h2>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">
                <div class="overflow-hidden bg-slate-900 shadow-sm sm:rounded-lg">
                    <div class="border-b border-slate-800 px-6 py-4">
                        <input
                            v-model="query"
                            type="text"
                            placeholder="Search users..."
                            class="block w-full rounded-md border-slate-700 bg-slate-900 text-sm text-slate-100 shadow-sm focus:border-red-500 focus:ring-red-500"
                        />
                    </div>
                    <ul class="divide-y divide-slate-800">
                        <li
                            v-for="user in filteredUsers"
                            :key="user.id"
                            class="flex items-center justify-between px-6 py-4 hover:bg-slate-800/60"
                        >
                            <div class="flex items-center gap-3">
                                <div
                                    class="relative h-9 w-9 shrink-0 overflow-hidden rounded-full bg-slate-700"
                                >
                                    <img
                                        :src="user.avatar_url"
                                        alt=""
                                        class="h-9 w-9 object-cover"
                                        @error="
                                            $event.target.style.display = 'none';
                                            $event.target.nextElementSibling?.classList.remove('hidden');
                                        "
                                    />
                                    <div
                                        class="absolute inset-0 hidden flex items-center justify-center text-xs font-semibold text-slate-100"
                                    >
                                        {{ user.name?.slice(0, 2).toUpperCase() ?? '?' }}
                                    </div>
                                </div>
                                <div>
                                    <div class="font-medium text-slate-100">
                                        {{ user.name }}
                                    </div>
                                    <div class="text-sm text-slate-400">
                                        {{ user.email }}
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <span
                                    v-if="unreadFor(user.id) > 0"
                                    class="inline-flex min-w-[1.5rem] justify-center rounded-full bg-red-500 px-2 py-0.5 text-xs font-semibold text-white"
                                >
                                    {{ unreadFor(user.id) }}
                                </span>
                                <Link
                                    :href="route('conversations.show', user.id)"
                                    class="inline-flex items-center rounded-md bg-red-600 px-3 py-1.5 text-sm font-semibold text-white shadow-sm hover:bg-red-500"
                                >
                                    Open chat
                                </Link>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

