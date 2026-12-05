<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue';

const isOpen = ref(false);

const messages = ref([
    {
        sender: 'ai',
        text: 'Halo! Saya **Fixie**, asisten AI logistik Delixie & CargoTrace. Tanyakan status kontainer, estimasi tiba (ETA), atau analisis risiko rute pengiriman.',
        timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
    },
]);

const suggestions = ref(['Cara cek resi', 'Ringkasan pengiriman']);

const userInput = ref('');
const isThinking = ref(false);
const chatScrollRef = ref(null);

// Drag State (Pointer Events for Touch & Mouse)
const position = ref({ x: 0, y: 0 });
const isPositionInitialized = ref(false);
const isDragging = ref(false);
let startPointerX = 0;
let startPointerY = 0;
let initialPosX = 0;
let initialPosY = 0;
let dragDistance = 0;
let isPointerActive = false;

const maxButtonY = (margin = 12) => {
    const nav = document.getElementById('mobile-bottom-nav');
    const bottomEdge = window.innerWidth < 1024 && nav
        ? nav.getBoundingClientRect().top - 12
        : window.innerHeight - margin;
    return Math.max(margin, bottomEdge - 52);
};

const initPosition = () => {
    if (typeof window === 'undefined') return;
    const btnSize = 52;
    const margin = 16;
    // Keep the assistant above mobile navigation and device safe areas.
    const defaultX = Math.max(margin, window.innerWidth - btnSize - margin);
    const defaultY = Math.min(window.innerHeight - btnSize - 76, maxButtonY(margin));
    position.value = { x: defaultX, y: defaultY };
    isPositionInitialized.value = true;
};

const handleWindowResize = () => {
    if (typeof window === 'undefined') return;
    const btnSize = 52;
    const margin = 12;
    const maxX = window.innerWidth - btnSize - margin;
    const maxY = maxButtonY(margin);
    position.value.x = Math.min(Math.max(margin, position.value.x), maxX);
    position.value.y = Math.min(Math.max(margin, position.value.y), maxY);
};

const onPointerDown = (e) => {
    // Only respond to main button (left click) or touch
    if (e.button !== 0 && e.pointerType === 'mouse') return;

    isPointerActive = true;
    dragDistance = 0;
    startPointerX = e.clientX;
    startPointerY = e.clientY;
    initialPosX = position.value.x;
    initialPosY = position.value.y;

    window.addEventListener('pointermove', onPointerMove, { passive: false });
    window.addEventListener('pointerup', onPointerUp);
    window.addEventListener('pointercancel', onPointerUp);

    if (e.currentTarget?.setPointerCapture) {
        try {
            e.currentTarget.setPointerCapture(e.pointerId);
        } catch {}
    }
};

const onPointerMove = (e) => {
    if (!isPointerActive) return;

    const dx = e.clientX - startPointerX;
    const dy = e.clientY - startPointerY;
    dragDistance = Math.hypot(dx, dy);

    // Passed threshold (> 6px) -> genuine drag movement
    if (dragDistance > 6) {
        isDragging.value = true;
        const btnSize = 52;
        const margin = 12;
        const maxX = window.innerWidth - btnSize - margin;
        const maxY = maxButtonY(margin);

        position.value.x = Math.min(Math.max(margin, initialPosX + dx), maxX);
        position.value.y = Math.min(Math.max(margin, initialPosY + dy), maxY);
    }
};

const onPointerUp = (e) => {
    if (!isPointerActive) return;
    isPointerActive = false;

    window.removeEventListener('pointermove', onPointerMove);
    window.removeEventListener('pointerup', onPointerUp);
    window.removeEventListener('pointercancel', onPointerUp);

    if (e.currentTarget?.releasePointerCapture) {
        try {
            e.currentTarget.releasePointerCapture(e.pointerId);
        } catch {}
    }

    // Only toggle chat if it was a tap/click (drag distance <= 6px)
    if (dragDistance <= 6) {
        toggleChat();
    }

    setTimeout(() => {
        isDragging.value = false;
    }, 50);
};

const chatWindowStyle = computed(() => {
    if (typeof window === 'undefined') return {};

    // Mobile viewport (< 640px): fixed modal bottom sheet
    if (window.innerWidth < 640) {
        const mobileNav = document.getElementById('mobile-bottom-nav');
        const bottomOffset = mobileNav ? window.innerHeight - mobileNav.getBoundingClientRect().top + 12 : 16;
        return {
            position: 'fixed',
            left: '12px',
            right: '12px',
            bottom: `${bottomOffset}px`,
            maxWidth: 'calc(100vw - 24px)',
            height: '490px',
            maxHeight: `calc(100dvh - ${bottomOffset + 16}px - env(safe-area-inset-top))`,
            zIndex: 60,
        };
    }

    // Desktop/Tablet: smart relative positioning anchored near draggable button
    const chatWidth = 360;
    const chatHeight = 490;
    let left = position.value.x - chatWidth + 56;
    let top = position.value.y - chatHeight - 12;

    if (left < 16) left = 16;
    if (left + chatWidth > window.innerWidth - 16) left = window.innerWidth - chatWidth - 16;
    if (top < 16) {
        top = position.value.y + 60; // place below button if too close to top
    }
    if (top + chatHeight > window.innerHeight - 16) {
        top = window.innerHeight - chatHeight - 16;
    }

    return {
        position: 'fixed',
        left: `${left}px`,
        top: `${top}px`,
        width: `${chatWidth}px`,
        height: `${chatHeight}px`,
        zIndex: 60,
    };
});

const toggleChat = () => {
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        scrollToBottom();
    }
};

const closeChat = () => {
    isOpen.value = false;
};

const scrollToBottom = () => {
    nextTick(() => {
        if (chatScrollRef.value) {
            chatScrollRef.value.scrollTop = chatScrollRef.value.scrollHeight;
        }
    });
};

const sendQuery = async (queryText = null) => {
    const q = (queryText || userInput.value).trim();
    if (!q || isThinking.value) return;

    messages.value.push({
        sender: 'user',
        text: q,
        timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
    });

    userInput.value = '';
    isThinking.value = true;
    scrollToBottom();

    try {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const res = await fetch('/copilot/query', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ query: q }),
        });

        if (!res.ok) throw new Error('Query error');
        const data = await res.json();

        messages.value.push({
            sender: 'ai',
            text: data.reply || 'Maaf, sistem tidak dapat memproses jawaban saat ini.',
            timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
        });

        if (data.suggestions && data.suggestions.length) {
            suggestions.value = data.suggestions;
        }
    } catch {
        messages.value.push({
            sender: 'ai',
            text: 'Koneksi gagal. Coba lagi.',
            timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
        });
    } finally {
        isThinking.value = false;
        scrollToBottom();
    }
};

const escapeHtml = (unsafe) => {
    if (typeof unsafe !== 'string') return '';
    return unsafe
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
};

const formatMarkdown = (txt) => {
    if (!txt) return '';
    return escapeHtml(txt)
        .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
        .replace(/\*(.*?)\*/g, '<em>$1</em>')
        .replace(/`(.*?)`/g, '<code class="bg-[#354B60] workspace:bg-workspace-subtle text-[#F0F5F7] workspace:text-workspace-ink border border-[#B8D0DE]/18 workspace:border-workspace-line px-1 py-0.5 rounded font-mono text-[10px]">$1</code>')
        .replace(/\n/g, '<br/>');
};

const handleKeydown = (e) => {
    if (e.key === 'Escape' && isOpen.value) {
        closeChat();
    }
};

onMounted(() => {
    initPosition();
    window.addEventListener('resize', handleWindowResize);
    window.addEventListener('keydown', handleKeydown);

});

onUnmounted(() => {
    window.removeEventListener('resize', handleWindowResize);
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <div v-if="isPositionInitialized" class="select-none">
        <!-- Draggable Floating Action Button (Smartphone Touch & Desktop Mouse) -->
        <div
            class="fixed z-50 select-none [touch-action:none]"
            :style="{
                left: `${position.x}px`,
                top: `${position.y}px`,
                transition: isDragging ? 'none' : 'transform 0.15s ease',
            }"
        >
            <button
                type="button"
                @pointerdown="onPointerDown"
                @pointermove="onPointerMove"
                @pointerup="onPointerUp"
                @pointercancel="onPointerUp"
                class="w-13 h-13 rounded-xl bg-[#182634] workspace:bg-workspace-panel hover:bg-[#354B60] workspace:hover:bg-workspace-subtle text-[#F0F5F7] workspace:text-workspace-ink shadow-2xl flex items-center justify-center transition-transform hover:scale-105 active:scale-95 group cursor-grab active:cursor-grabbing border border-white/25 workspace:border-workspace-line [touch-action:none] select-none"
                title="Asisten AI Fixie (Bisa digeser)"
                aria-label="Asisten AI Fixie"
                :class="{ 'ring-2 ring-[#B8D0DE] workspace:ring-workspace-action': isOpen }"
            >

                <i v-if="isOpen" class="bi bi-chevron-down text-lg text-white workspace:text-workspace-ink pointer-events-none" aria-hidden="true"></i>
                <svg v-else viewBox="0 0 24 24" class="w-6 h-6 fill-white workspace:fill-workspace-ink transition-transform group-hover:scale-105 pointer-events-none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2a2 2 0 0 1 2 2c0 .74-.4 1.39-1 1.73V7h1a7 7 0 0 1 7 7h1a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v1a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-1H2a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h1a7 7 0 0 1 7-7h1V5.73c-.6-.34-1-.99-1-1.73a2 2 0 0 1 2-2M7.5 13A1.5 1.5 0 0 0 6 14.5 1.5 1.5 0 0 0 7.5 16 1.5 1.5 0 0 0 9 14.5 1.5 1.5 0 0 0 7.5 13m9 0a1.5 1.5 0 0 0-1.5 1.5 1.5 1.5 0 0 0 1.5 1.5 1.5 1.5 0 0 0 1.5-1.5 1.5 1.5 0 0 0-1.5-1.5M12 17c-1.5 0-2.8.7-3.5 1.8h7c-.7-1.1-2-1.8-3.5-1.8Z"/>
                </svg>
            </button>
        </div>

        <!-- Smart Chat Window -->
        <transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 scale-95 translate-y-3"
            enter-to-class="opacity-100 scale-100 translate-y-0"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100 scale-100 translate-y-0"
            leave-to-class="opacity-0 scale-95 translate-y-3"
        >
            <div
                v-if="isOpen"
                :style="chatWindowStyle"
                class="bg-[#101820] workspace:bg-workspace-panel border border-[#B8D0DE]/20 workspace:border-workspace-line rounded-2xl shadow-2xl flex flex-col overflow-hidden text-[#F0F5F7] workspace:text-workspace-ink"
            >
                <!-- Chat Window Header -->
                <div class="px-4 py-3 bg-[#101820] workspace:bg-workspace-panel text-[#F0F5F7] workspace:text-workspace-ink flex items-center justify-between border-b border-[#B8D0DE]/18 workspace:border-workspace-line shrink-0">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-[#F43F5E] workspace:bg-workspace-action text-white workspace:text-workspace-paper flex items-center justify-center text-sm shadow-xs">
                            <svg viewBox="0 0 24 24" class="w-5 h-5 fill-white workspace:fill-workspace-ink" xmlns="http://www.w3.org/2000/svg">
                                <path d="M12 2a2 2 0 0 1 2 2c0 .74-.4 1.39-1 1.73V7h1a7 7 0 0 1 7 7h1a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v1a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-1H2a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h1a7 7 0 0 1 7-7h1V5.73c-.6-.34-1-.99-1-1.73a2 2 0 0 1 2-2M7.5 13A1.5 1.5 0 0 0 6 14.5 1.5 1.5 0 0 0 7.5 16 1.5 1.5 0 0 0 9 14.5 1.5 1.5 0 0 0 7.5 13m9 0a1.5 1.5 0 0 0-1.5 1.5 1.5 1.5 0 0 0 1.5 1.5 1.5 1.5 0 0 0 1.5-1.5 1.5 1.5 0 0 0-1.5-1.5M12 17c-1.5 0-2.8.7-3.5 1.8h7c-.7-1.1-2-1.8-3.5-1.8Z"/>
                            </svg>
                        </div>
                        <div>
                            <div class="font-bold text-xs tracking-tight text-white workspace:text-workspace-ink flex items-center gap-1.5">
                                <span>Asisten Fixie</span>
                            </div>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="closeChat"
                        class="size-11 rounded-lg hover:bg-[#354B60]/50 workspace:hover:bg-workspace-subtle text-[#B8D0DE] workspace:text-workspace-muted hover:text-white workspace:hover:text-workspace-ink flex items-center justify-center transition cursor-pointer"
                        title="Tutup Chat Fixie"
                    >
                        <i class="bi bi-x-lg text-xs"></i>
                    </button>
                </div>

                <!-- Chat Messages Scroll Container -->
                <div ref="chatScrollRef" class="flex-1 p-3.5 overflow-y-auto space-y-3 delixie-scrollbar text-xs bg-[#101820]/90 workspace:bg-workspace-panel">
                    <div
                        v-for="(msg, idx) in messages"
                        :key="idx"
                        :class="['flex flex-col', msg.sender === 'user' ? 'items-end' : 'items-start']"
                    >
                        <div
                            :class="[
                                'max-w-[85%] rounded-2xl p-3 shadow-2xs leading-relaxed text-[11px]',
                                msg.sender === 'user'
                                    ? 'bg-[#F43F5E] workspace:bg-workspace-action text-white workspace:text-workspace-paper rounded-tr-none'
                                    : 'bg-[#354B60] workspace:bg-workspace-subtle text-[#F0F5F7] workspace:text-workspace-ink border border-[#B8D0DE]/18 workspace:border-workspace-line rounded-tl-none'
                            ]"
                        >
                            <div v-html="formatMarkdown(msg.text)"></div>
                            <span
                                :class="[
                                    'text-[8px] font-mono block mt-1',
                                    msg.sender === 'user' ? 'text-white/70 workspace:text-workspace-ink text-right' : 'text-[#B8D0DE]/70 workspace:text-workspace-muted'
                                ]"
                            >
                                {{ msg.timestamp }}
                            </span>
                        </div>
                    </div>

                    <!-- Typing indicator -->
                    <div v-if="isThinking" class="flex items-center gap-1.5 bg-[#354B60] workspace:bg-workspace-subtle border border-[#B8D0DE]/18 workspace:border-workspace-line px-3 py-2 rounded-2xl w-fit shadow-2xs">
                        <span class="text-[10px] text-[#B8D0DE] workspace:text-workspace-muted font-mono ml-1">Menunggu jawaban…</span>
                    </div>
                </div>

                <!-- Quick Suggestion Chips -->
                <div class="px-3 py-2 border-t border-[#B8D0DE]/18 workspace:border-workspace-line bg-[#101820] workspace:bg-workspace-panel flex items-center gap-1.5 overflow-x-auto delixie-scrollbar shrink-0">
                    <button
                        v-for="(sug, sIdx) in suggestions"
                        :key="sIdx"
                        type="button"
                        @click="sendQuery(sug)"
                        class="min-h-11 whitespace-nowrap px-3 rounded-lg bg-[#354B60]/60 workspace:bg-workspace-subtle hover:bg-[#354B60] workspace:hover:bg-workspace-subtle hover:text-white workspace:hover:text-workspace-ink border border-[#B8D0DE]/18 workspace:border-workspace-line text-[10px] font-medium text-[#F0F5F7] workspace:text-workspace-ink transition cursor-pointer shadow-2xs shrink-0"
                    >
                        {{ sug }}
                    </button>
                </div>

                <!-- Input Field & Send Action -->
                <div class="p-2.5 bg-[#101820] workspace:bg-workspace-panel border-t border-[#B8D0DE]/18 workspace:border-workspace-line flex items-center gap-2 shrink-0">
                    <input
                        v-model="userInput"
                        @keyup.enter="sendQuery()"
                        type="text"
                        placeholder="Tanya resi, rute, atau delay..."
                        class="flex-1 h-9 px-3 bg-[#182430] workspace:bg-workspace-panel border border-[#B8D0DE]/18 workspace:border-workspace-line rounded-xl text-xs text-[#F0F5F7] workspace:text-workspace-ink placeholder-[#B8D0DE]/50 workspace:placeholder-workspace-muted focus:outline-none focus:ring-1 focus:ring-[#F43F5E] workspace:focus:ring-workspace-action"
                    />
                    <button
                        type="button"
                        @click="sendQuery()"
                        :disabled="!userInput.trim() || isThinking"
                        class="h-9 px-3 rounded-xl bg-[#F43F5E] workspace:bg-workspace-action hover:bg-[#E11D48] workspace:hover:bg-workspace-action-hover text-white workspace:text-workspace-paper text-xs font-semibold transition disabled:opacity-40 cursor-pointer shadow-xs inline-flex items-center justify-center"
                    >
                        <i class="bi bi-send-fill text-xs"></i>
                    </button>
                </div>
            </div>
        </transition>
    </div>
</template>
