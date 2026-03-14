<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ChatSidebar from './Components/ChatSidebar.vue';
import MessageBubble from './Components/MessageBubble.vue';
import MessageComposer from './Components/MessageComposer.vue';
import { EMOJIS } from '@/config/emojis';
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    user: { type: Object, required: true },
    users: { type: Array, required: true },
    messages: { type: Array, required: true },
});

const page = usePage();
const authUserId = computed(() => page.props.auth.user.id);

const messagesContainerRef = ref(null);
const floatingDate = ref(null);
const showFloatingDate = ref(false);
const lastScrollTop = ref(0);

const usersList = ref([...props.users]);
const unreadCounts = ref(
    usersList.value.reduce((map, u) => {
        map.set(u.id, u.unread_count ?? 0);
        return map;
    }, new Map()),
);
const sidebarQuery = ref('');

const filteredSidebarUsers = computed(() => {
    const q = sidebarQuery.value.trim().toLowerCase();

    if (!q) return usersList.value;

    return usersList.value.filter(
        (u) =>
            u.name.toLowerCase().includes(q) ||
            u.email.toLowerCase().includes(q),
    );
});

const PAGE_SIZE = 20;
const allMessages = ref([...props.messages]);
const items = ref(allMessages.value.slice(-PAGE_SIZE));

const replyingTo = ref(null);
const selectedFiles = ref([]);

const form = useForm({
    recipient_id: props.user.id,
    body: '',
    reply_to_id: null,
});

const unreadFor = (userId) => unreadCounts.value.get(userId) ?? 0;

const openConversation = (userId) => {
    if (userId === props.user.id) return;
    router.visit(route('conversations.show', userId));
};

const isSingleEmoji = (text) => {
    if (!text) return false;

    const trimmed = text.trim().replace(/\uFE0F/g, '');
    const chars = Array.from(trimmed);

    if (chars.length !== 1) return false;

    return /\p{Extended_Pictographic}/u.test(trimmed);
};

const setReplyingTo = (message) => {
    replyingTo.value = {
        id: message.id,
        body: message.body,
        sender_name: message.is_mine ? 'You' : props.user.name,
        is_mine: message.is_mine,
    };
    form.reply_to_id = message.id;
};

const cancelReply = () => {
    replyingTo.value = null;
    form.reply_to_id = null;
};

const IMAGE_EXTENSIONS = /\.(jpe?g|png|gif|webp)$/i;
const allowedMimePrefixes = ['image/', 'audio/', 'video/', 'application/', 'text/'];

const isAcceptedFile = (f) => {
    const type = (f.type || '').toLowerCase();

    if (type && allowedMimePrefixes.some((t) => type.startsWith(t))) return true;
    if (!type && f.name) return IMAGE_EXTENSIONS.test(f.name) || /\.(mp3|ogg|wav|weba|m4a|mp4|webm|pdf|docx?|xlsx?|txt|csv|zip|rar)$/i.test(f.name);

    return !!f.name;
};

const addFiles = (files) => {
    const list = Array.isArray(files) ? files : Array.from(files || []);
    const valid = list.filter(isAcceptedFile);
    selectedFiles.value = [...selectedFiles.value, ...valid].slice(0, 10);
};

const removeFile = (index) => {
    selectedFiles.value = selectedFiles.value.filter((_, i) => i !== index);
};

const submit = () => {
    const hasFiles = selectedFiles.value.length > 0;
    const hasBody = form.body.trim().length > 0;
    if (!hasBody && !hasFiles) return;

    if (hasFiles) {
        const formData = new FormData();
        const token = page.props.csrf_token;

        if (token) formData.append('_token', token);

        formData.append('recipient_id', String(form.recipient_id));
        formData.append('body', form.body.trim());

        if (form.reply_to_id != null) formData.append('reply_to_id', String(form.reply_to_id));

        selectedFiles.value.forEach((f) => formData.append('attachments[]', f));
        form.processing = true;
        router.post(route('messages.store'), formData, {
            preserveScroll: true,
            forceFormData: true,
            onFinish: () => { form.processing = false; },
            onSuccess: () => {
                form.reset('body');
                cancelReply();
                selectedFiles.value = [];
            },
        });
    } else {
        form.post(route('messages.store'), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('body');
                cancelReply();
            },
        });
    }
};

const handleIncoming = (event) => {
    const message = event.message;

    if (message.recipientId === authUserId.value) {
        const current = unreadCounts.value.get(message.senderId) ?? 0;
        const next = new Map(unreadCounts.value);
        next.set(message.senderId, current + 1);
        unreadCounts.value = next;
    }

    if (message.senderId !== props.user.id && message.recipientId !== props.user.id) return;

    const replyToId = message.replyToId ?? null;
    let replyTo = null;

    if (replyToId) {
        const parent = allMessages.value.find((m) => m.id === replyToId);
        replyTo = parent
            ? {
                id: parent.id,
                body: parent.body.length > 100 ? parent.body.slice(0, 100) : parent.body,
                sender_name: parent.is_mine ? 'You' : props.user.name,
                is_mine: parent.is_mine,
              }
            : { id: replyToId, body: '', sender_name: '', is_mine: false };
    }

    const newItem = {
        id: message.id,
        sender_id: message.senderId,
        recipient_id: message.recipientId,
        body: message.body,
        created_at: message.createdAt,
        read_at: null,
        is_mine: message.senderId === authUserId.value,
        reply_to_id: replyToId,
        reply_to: replyTo,
        attachments: message.attachments || [],
    };

    allMessages.value = [...allMessages.value, newItem];
    items.value = allMessages.value.slice(-PAGE_SIZE);
};

const handleMessagesRead = (event) => {
    const { messageIds } = event;
    if (!Array.isArray(messageIds) || messageIds.length === 0) return;
    items.value = items.value.map((m) =>
        messageIds.includes(m.id) ? { ...m, read_at: new Date().toISOString() } : m,
    );
};

const scrollToBottom = () => {
    const el = messagesContainerRef.value;
    if (el) el.scrollTop = el.scrollHeight;
};

const loadMoreIfNeeded = () => {
    const el = messagesContainerRef.value;
    if (!el) return;
    if (el.scrollTop <= 0 && items.value.length < allMessages.value.length) {
        const remaining = allMessages.value.length - items.value.length;
        const take = Math.min(PAGE_SIZE, remaining);
        const start = Math.max(allMessages.value.length - items.value.length - take, 0);
        const older = allMessages.value.slice(start, allMessages.value.length - items.value.length);
        items.value = [...older, ...items.value];
        nextTick(() => { el.scrollTop = el.scrollHeight / 4; });
    }
};

const updateFloatingDate = () => {
    const el = messagesContainerRef.value;
    if (!el) return;
    const messageEls = el.querySelectorAll('[data-message-index]');
    const containerTop = el.getBoundingClientRect().top;
    let current = null;
    for (const node of messageEls) {
        const rect = node.getBoundingClientRect();
        if (rect.top >= containerTop + 40) {
            current = node.getAttribute('data-date');
            break;
        }
    }
    floatingDate.value = current;
};

const handleScroll = () => {
    const el = messagesContainerRef.value;
    if (!el) return;
    loadMoreIfNeeded();
    const currentTop = el.scrollTop;
    const scrollingUp = currentTop < lastScrollTop.value;
    lastScrollTop.value = currentTop;
    const nearBottom = el.scrollTop + el.clientHeight >= el.scrollHeight - 10;
    updateFloatingDate();

    const dividers = el.querySelectorAll('.date-divider');
    const containerTop = el.getBoundingClientRect().top;
    const containerBottom = containerTop + el.clientHeight;
    let anyVisibleDivider = false;
    for (const d of dividers) {
        const r = d.getBoundingClientRect();
        if (r.top >= containerTop + 10 && r.bottom <= containerBottom - 10) {
            anyVisibleDivider = true;
            break;
        }
    }
    showFloatingDate.value = scrollingUp && !nearBottom && !anyVisibleDivider && !!floatingDate.value;
};

const showDateDivider = (index) => {
    if (index === 0) return true;
    const current = new Date(items.value[index].created_at);
    const prev = new Date(items.value[index - 1].created_at);
    return current.getFullYear() !== prev.getFullYear() ||
        current.getMonth() !== prev.getMonth() ||
        current.getDate() !== prev.getDate();
};

const formatDateLabel = (iso) =>
    new Date(iso).toLocaleDateString(undefined, { year: 'numeric', month: 'long', day: 'numeric' });

const replySnippet = (text, maxLen = 60) => {
    if (!text) return '';
    return text.length <= maxLen ? text : text.slice(0, maxLen) + '…';
};

onMounted(() => {
    if (window.Echo) {
        window.Echo.private(`messages.${authUserId.value}`)
            .listen('.MessageSent', handleIncoming)
            .listen('.MessagesRead', handleMessagesRead);
    }
    nextTick(scrollToBottom);
});

onUnmounted(() => {
    if (window.Echo) window.Echo.leave(`messages.${authUserId.value}`);
});

watch(() => items.value.length, async () => {
    await nextTick();
    scrollToBottom();
});

watch(
    () => props.users,
    (newUsers) => {
        usersList.value = [...(newUsers || [])];
        const nextMap = new Map();
        (newUsers || []).forEach((u) => nextMap.set(u.id, u.unread_count ?? 0));
        unreadCounts.value = nextMap;
    },
    { deep: true },
);
</script>

<template>
    <Head :title="`Chat with ${user.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-100">
                Chat with {{ user.name }}
            </h2>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-6xl sm:px-6 lg:px-8">
                <div class="flex h-[60vh] gap-4">
                    <ChatSidebar
                        v-model="sidebarQuery"
                        :users="filteredSidebarUsers"
                        :current-user-id="authUserId"
                        :selected-user-id="user.id"
                        :unread-for="unreadFor"
                        @open="openConversation"
                    />

                    <div class="relative flex flex-1 flex-col overflow-hidden rounded-lg bg-slate-900 shadow-sm">
                        <div
                            v-if="showFloatingDate && floatingDate"
                            class="pointer-events-none absolute top-2 left-1/2 z-20 -translate-x-1/2"
                        >
                            <span class="rounded-full bg-slate-800 px-3 py-0.5 text-xs font-medium text-slate-200">
                                {{ floatingDate }}
                            </span>
                        </div>

                        <div
                            ref="messagesContainerRef"
                            class="flex-1 space-y-2 overflow-y-auto p-4"
                            @scroll.passive="handleScroll"
                        >
                            <div
                                v-for="(message, index) in items"
                                :key="message.id"
                                :data-message-index="index"
                                :data-date="formatDateLabel(message.created_at)"
                            >
                                <div
                                    v-if="showDateDivider(index)"
                                    class="date-divider mb-2 flex justify-center"
                                >
                                    <span class="inline-block rounded-full bg-slate-800 px-3 py-0.5 text-xs font-medium text-slate-200">
                                        {{ formatDateLabel(message.created_at) }}
                                    </span>
                                </div>

                                <div
                                    class="flex"
                                    :class="message.is_mine ? 'justify-end' : 'justify-start'"
                                >
                                    <MessageBubble
                                        :message="message"
                                        :reply-snippet="replySnippet"
                                        :is-single-emoji="isSingleEmoji"
                                        @reply="setReplyingTo"
                                    />
                                </div>
                            </div>
                        </div>

                        <MessageComposer
                            :body="form.body"
                            :processing="form.processing"
                            :replying-to="replyingTo"
                            :selected-files="selectedFiles"
                            :emojis="EMOJIS"
                            :reply-snippet="replySnippet"
                            @update:body="(v) => (form.body = v)"
                            @submit="submit"
                            @cancel-reply="cancelReply"
                            @add-files="addFiles"
                            @remove-file="removeFile"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
