<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue';

const props = defineProps({
    sampleShipments: {
        type: Array,
        default: () => [],
    },
});

const isOpen = ref(false);
const isDragging = ref(false);
const pos = ref({ x: 0, y: 0 });
let startPos = { x: 0, y: 0 };
let startPointer = { x: 0, y: 0 };
let hasMoved = false;

const messages = ref([
    {
        sender: 'ai',
        text: 'Halo! Saya **Fixie**, asisten AI logistik Delixie & CargoTrace. Tanyakan status kontainer, rute pengiriman, estimasi tiba (ETA), atau analisis risiko cuaca.',
        timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
    },
]);

const suggestions = ref([
    '⚡ Cek Kargo Terlambat',
    '📦 Ringkasan Operasional',
    '🌊 Analisis Risiko Cuaca',
]);

const userInput = ref('');
const isThinking = ref(false);
const chatScrollRef = ref(null);

const clampPos = (x, y) => {
    if (typeof window === 'undefined') return { x, y };
    const maxX = window.innerWidth - 64;
    const maxY = window.innerHeight - 64;
    return {
        x: Math.max(16, Math.min(x, maxX)),
        y: Math.max(16, Math.min(y, maxY)),
    };
};

const initPosition = () => {
    if (typeof window === 'undefined') return;
    try {
        const saved = localStorage.getItem('cargotrace_copilot_pos');
        if (saved) {
            const parsed = JSON.parse(saved);
            pos.value = clampPos(parsed.x, parsed.y);
            return;
        }
    } catch {
        // fallback
    }
    // Default: Bottom Right
    pos.value = clampPos(window.innerWidth - 76, window.innerHeight - 100);
};

const onPointerDown = (e) => {
    // Only drag with primary pointer button
    if (e.button !== 0) return;
    hasMoved = false;
    isDragging.value = true;
    startPointer = { x: e.clientX, y: e.clientY };
    startPos = { x: pos.value.x, y: pos.value.y };

    window.addEventListener('pointermove', onPointerMove);
    window.addEventListener('pointerup', onPointerUp, { once: true });
};

const onPointerMove = (e) => {
    if (!isDragging.value) return;
    const dx = e.clientX - startPointer.x;
    const dy = e.clientY - startPointer.y;
    if (Math.abs(dx) > 6 || Math.abs(dy) > 6) {
        hasMoved = true;
    }
    pos.value = clampPos(startPos.x + dx, startPos.y + dy);
};

const onPointerUp = () => {
    isDragging.value = false;
    window.removeEventListener('pointermove', onPointerMove);

    try {
        localStorage.setItem('cargotrace_copilot_pos', JSON.stringify(pos.value));
    } catch {
        // ignore
    }
};

const onClick = () => {
    // Only toggle if user clicked without dragging
    if (!hasMoved) {
        toggleChat();
    }
    hasMoved = false;
};

const toggleChat = () => {
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        scrollToBottom();
    }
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
            text: '⚠️ Terjadi gangguan koneksi ke layanan AI. Pastikan server aktif dan coba lagi.',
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
        .replace(/`(.*?)`/g, '<code class="bg-[#012B23]/10 text-[#012B23] px-1 py-0.2 rounded font-mono text-[10px]">$1</code>')
        .replace(/\n/g, '<br/>');
};

const handleResize = () => {
    pos.value = clampPos(pos.value.x, pos.value.y);
};

const popupPos = computed(() => {
    if (typeof window === 'undefined') return { left: '16px', top: '16px' };
    const popupWidth = Math.min(380, window.innerWidth - 32);
    const popupHeight = 480;

    // Place horizontally near button, ensuring it stays fully in viewport
    let left = pos.value.x - popupWidth + 56;
    if (left < 16) {
        left = 16;
    }
    if (left + popupWidth > window.innerWidth - 16) {
        left = window.innerWidth - popupWidth - 16;
    }

    // Place vertically above button if room, else below or clamped
    let top = pos.value.y - popupHeight - 12;
    if (top < 16) {
        top = Math.max(16, pos.value.y - popupHeight + 40);
    }
    if (top + popupHeight > window.innerHeight - 16) {
        top = window.innerHeight - popupHeight - 16;
    }

    return {
        left: `${Math.round(left)}px`,
        top: `${Math.round(top)}px`,
        width: `${popupWidth}px`,
    };
});

onMounted(() => {
    initPosition();
    if (props.sampleShipments && props.sampleShipments.length > 0) {
        suggestions.value = [
            `⚡ Lacak ${props.sampleShipments[0]}`,
            '📦 Fitur Utama Delixie',
            '🌊 Analisis Risiko Cuaca',
        ];
    }
    window.addEventListener('resize', handleResize);
});

onUnmounted(() => {
    window.removeEventListener('resize', handleResize);
});
</script>

<template>
    <div class="fixed z-50 select-none">
        <!-- Floating Draggable Icon Button -->
        <button
            type="button"
            :style="{ left: `${pos.x}px`, top: `${pos.y}px` }"
            @pointerdown="onPointerDown"
            @click="onClick"
            class="fixed w-13 h-13 rounded-full bg-[#BE2388] hover:bg-[#A61D75] text-white shadow-xl flex items-center justify-center cursor-grab active:cursor-grabbing transition-transform active:scale-95 group touch-none border-2 border-[#FAEFDB]"
            title="Klik untuk membuka Asisten AI Fixie, atau drag untuk memindahkan posisi"
            aria-label="Asisten AI Fixie"
        >
            <span class="absolute -top-1 -right-1 flex h-3.5 w-3.5">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-3.5 w-3.5 bg-emerald-500 border border-white"></span>
            </span>

            <!-- Fixie SVG Icon matching Landing Page Mascot -->
            <svg viewBox="0 0 24 24" class="w-6 h-6 fill-white transition-transform group-hover:scale-105" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 2a2 2 0 0 1 2 2c0 .74-.4 1.39-1 1.73V7h1a7 7 0 0 1 7 7h1a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v1a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-1H2a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h1a7 7 0 0 1 7-7h1V5.73c-.6-.34-1-.99-1-1.73a2 2 0 0 1 2-2M7.5 13A1.5 1.5 0 0 0 6 14.5 1.5 1.5 0 0 0 7.5 16 1.5 1.5 0 0 0 9 14.5 1.5 1.5 0 0 0 7.5 13m9 0a1.5 1.5 0 0 0-1.5 1.5 1.5 0 0 0 1.5 1.5 1.5 1.5 0 0 0 1.5-1.5 1.5 1.5 0 0 0-1.5-1.5M12 17c-1.5 0-2.8.7-3.5 1.8h7c-.7-1.1-2-1.8-3.5-1.8Z"/>
            </svg>
        </button>

        <!-- Floating Chat Popup Window -->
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
                :style="popupPos"
                class="fixed h-[480px] bg-[#FAEFDB] border border-[#012B23]/20 rounded-3xl shadow-2xl flex flex-col overflow-hidden text-[#012B23] z-50"
            >
                <!-- Chat Window Header -->
                <div class="px-4 py-3 bg-[#012B23] text-[#FAEFDB] flex items-center justify-between border-b border-[#012B23]/20">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-[#BE2388] text-white flex items-center justify-center text-sm shadow-2xs">
                            <svg viewBox="0 0 24 24" class="w-5 h-5 fill-white" xmlns="http://www.w3.org/2000/svg">
                                <path d="M12 2a2 2 0 0 1 2 2c0 .74-.4 1.39-1 1.73V7h1a7 7 0 0 1 7 7h1a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v1a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-1H2a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h1a7 7 0 0 1 7-7h1V5.73c-.6-.34-1-.99-1-1.73a2 2 0 0 1 2-2M7.5 13A1.5 1.5 0 0 0 6 14.5 1.5 1.5 0 0 0 7.5 16 1.5 1.5 0 0 0 9 14.5 1.5 1.5 0 0 0 7.5 13m9 0a1.5 1.5 0 0 0-1.5 1.5 1.5 0 0 0 1.5 1.5 1.5 1.5 0 0 0 1.5-1.5 1.5 1.5 0 0 0-1.5-1.5M12 17c-1.5 0-2.8.7-3.5 1.8h7c-.7-1.1-2-1.8-3.5-1.8Z"/>
                            </svg>
                        </div>
                        <div>
                            <div class="font-extrabold text-xs tracking-tight text-[#FAEFDB] flex items-center gap-1.5">
                                <span>Fixie &bull; Asisten AI Delixie</span>
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            </div>
                            <span class="text-[9px] font-mono text-[#FAEFDB]/70 block">Logistics Intelligence &bull; Active</span>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="isOpen = false"
                        class="w-7 h-7 rounded-lg hover:bg-white/10 text-[#FAEFDB]/80 hover:text-white flex items-center justify-center transition cursor-pointer"
                        title="Tutup Chat Fixie"
                    >
                        <i class="bi bi-x-lg text-xs"></i>
                    </button>
                </div>

                <!-- Chat Messages Scroll Container -->
                <div ref="chatScrollRef" class="flex-1 p-3.5 overflow-y-auto space-y-3 delixie-scrollbar text-xs">
                    <div
                        v-for="(msg, idx) in messages"
                        :key="idx"
                        :class="['flex flex-col', msg.sender === 'user' ? 'items-end' : 'items-start']"
                    >
                        <div
                            :class="[
                                'max-w-[85%] rounded-2xl p-3 shadow-2xs leading-relaxed text-[11px]',
                                msg.sender === 'user'
                                    ? 'bg-[#012B23] text-[#FAEFDB] rounded-tr-none'
                                    : 'bg-white text-[#012B23] border border-[#012B23]/10 rounded-tl-none'
                            ]"
                        >
                            <div v-html="formatMarkdown(msg.text)"></div>
                            <span
                                :class="[
                                    'text-[8px] font-mono block mt-1',
                                    msg.sender === 'user' ? 'text-[#FAEFDB]/60 text-right' : 'text-[#0A3D32]/50'
                                ]"
                            >
                                {{ msg.timestamp }}
                            </span>
                        </div>
                    </div>

                    <!-- Typing indicator -->
                    <div v-if="isThinking" class="flex items-center gap-1.5 bg-white border border-[#012B23]/10 px-3 py-2 rounded-2xl w-fit shadow-2xs">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#BE2388] animate-bounce"></span>
                        <span class="w-1.5 h-1.5 rounded-full bg-[#BE2388] animate-bounce [animation-delay:0.2s]"></span>
                        <span class="w-1.5 h-1.5 rounded-full bg-[#BE2388] animate-bounce [animation-delay:0.4s]"></span>
                        <span class="text-[10px] text-[#0A3D32] font-mono ml-1">Menganalisis kargo...</span>
                    </div>
                </div>

                <!-- Quick Suggestion Chips -->
                <div class="px-3 py-2 border-t border-[#012B23]/10 bg-white/50 flex items-center gap-1.5 overflow-x-auto delixie-scrollbar shrink-0">
                    <button
                        v-for="(sug, sIdx) in suggestions"
                        :key="sIdx"
                        type="button"
                        @click="sendQuery(sug)"
                        class="whitespace-nowrap px-2.5 py-1 rounded-full bg-white hover:bg-[#012B23] hover:text-[#FAEFDB] border border-[#012B23]/15 text-[10px] font-semibold text-[#012B23] transition cursor-pointer shadow-2xs shrink-0"
                    >
                        {{ sug }}
                    </button>
                </div>

                <!-- Input Field & Send Action -->
                <div class="p-2.5 bg-white border-t border-[#012B23]/10 flex items-center gap-2 shrink-0">
                    <input
                        v-model="userInput"
                        @keyup.enter="sendQuery()"
                        type="text"
                        placeholder="Tanya resi, cuaca, atau delay..."
                        class="flex-1 h-9 px-3 bg-[#FAEFDB]/60 border border-[#012B23]/15 rounded-xl text-xs text-[#012B23] placeholder-[#0A3D32]/50 focus:outline-none focus:ring-1 focus:ring-[#BE2388]"
                    />
                    <button
                        type="button"
                        @click="sendQuery()"
                        :disabled="!userInput.trim() || isThinking"
                        class="h-9 px-3 rounded-xl bg-[#012B23] hover:bg-[#0A3D32] text-[#FAEFDB] text-xs font-bold transition disabled:opacity-40 cursor-pointer shadow-xs inline-flex items-center justify-center"
                    >
                        <i class="bi bi-send-fill text-xs"></i>
                    </button>
                </div>
            </div>
        </transition>
    </div>
</template>
