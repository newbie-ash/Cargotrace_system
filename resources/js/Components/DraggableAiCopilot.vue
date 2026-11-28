<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue';

const props = defineProps({
    sampleShipments: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['triggerTrack']);

const isOpen = ref(false);
const quickSearchCode = ref('');

const messages = ref([
    {
        sender: 'ai',
        text: 'Halo! Saya **Fixie**, asisten AI logistik Delixie & CargoTrace. Tanyakan status kontainer, estimasi tiba (ETA), atau analisis risiko rute pengiriman.',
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

const handleQuickTrack = (code) => {
    const trackingCode = (code || quickSearchCode.value).trim();
    if (!trackingCode) return;
    emit('triggerTrack', trackingCode);
    sendQuery(`Lacak kargo ${trackingCode}`);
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
        .replace(/`(.*?)`/g, '<code class="bg-[#354B60] text-[#F0F5F7] border border-[#B8D0DE]/18 px-1 py-0.5 rounded font-mono text-[10px]">$1</code>')
        .replace(/\n/g, '<br/>');
};

const handleKeydown = (e) => {
    if (e.key === 'Escape' && isOpen.value) {
        closeChat();
    }
};

onMounted(() => {
    if (props.sampleShipments && props.sampleShipments.length > 0) {
        suggestions.value = [
            `⚡ Lacak ${props.sampleShipments[0]}`,
            '📦 Fitur Utama Delixie',
            '🌊 Analisis Risiko Cuaca',
        ];
    }
    window.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <div class="fixed bottom-6 right-6 z-50 select-none">
        <!-- Static Floating Button (Clean Apple Pill / Circle - Bottom Right) -->
        <button
            type="button"
            @click="toggleChat"
            class="w-13 h-13 rounded-full bg-[#F43F5E] hover:bg-[#E11D48] text-[#F0F5F7] shadow-lg flex items-center justify-center transition-all duration-200 hover:scale-105 active:scale-95 group cursor-pointer border border-white/20"
            title="Asisten AI Fixie"
            aria-label="Asisten AI Fixie"
            :class="{ 'ring-2 ring-[#B8D0DE]': isOpen }"
        >
            <span class="absolute -top-1 -right-1 flex h-3.5 w-3.5">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-3.5 w-3.5 bg-emerald-500 border border-white"></span>
            </span>

            <i v-if="isOpen" class="bi bi-chevron-down text-lg text-white" aria-hidden="true"></i>
            <svg v-else viewBox="0 0 24 24" class="w-6 h-6 fill-white transition-transform group-hover:scale-105" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 2a2 2 0 0 1 2 2c0 .74-.4 1.39-1 1.73V7h1a7 7 0 0 1 7 7h1a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v1a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-1H2a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h1a7 7 0 0 1 7-7h1V5.73c-.6-.34-1-.99-1-1.73a2 2 0 0 1 2-2M7.5 13A1.5 1.5 0 0 0 6 14.5 1.5 1.5 0 0 0 7.5 16 1.5 1.5 0 0 0 9 14.5 1.5 1.5 0 0 0 7.5 13m9 0a1.5 1.5 0 0 0-1.5 1.5 1.5 1.5 0 0 0 1.5 1.5 1.5 1.5 0 0 0 1.5-1.5 1.5 1.5 0 0 0-1.5-1.5M12 17c-1.5 0-2.8.7-3.5 1.8h7c-.7-1.1-2-1.8-3.5-1.8Z"/>
            </svg>
        </button>

        <!-- Static Bottom-Right Chat Window -->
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
                class="absolute bottom-16 right-0 w-88 sm:w-96 max-w-[calc(100vw-2.5rem)] h-[480px] max-h-[calc(100vh-6rem)] bg-[#354B60] border border-[#B8D0DE]/20 rounded-2xl shadow-2xl flex flex-col overflow-hidden text-[#F0F5F7] z-50"
            >
                <!-- Chat Window Header -->
                <div class="px-4 py-3 bg-[#101820] text-[#F0F5F7] flex items-center justify-between border-b border-[#B8D0DE]/18">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-[#F43F5E] text-white flex items-center justify-center text-sm shadow-xs">
                            <svg viewBox="0 0 24 24" class="w-5 h-5 fill-white" xmlns="http://www.w3.org/2000/svg">
                                <path d="M12 2a2 2 0 0 1 2 2c0 .74-.4 1.39-1 1.73V7h1a7 7 0 0 1 7 7h1a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v1a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-1H2a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h1a7 7 0 0 1 7-7h1V5.73c-.6-.34-1-.99-1-1.73a2 2 0 0 1 2-2M7.5 13A1.5 1.5 0 0 0 6 14.5 1.5 1.5 0 0 0 7.5 16 1.5 1.5 0 0 0 9 14.5 1.5 1.5 0 0 0 7.5 13m9 0a1.5 1.5 0 0 0-1.5 1.5 1.5 1.5 0 0 0 1.5 1.5 1.5 1.5 0 0 0 1.5-1.5 1.5 1.5 0 0 0-1.5-1.5M12 17c-1.5 0-2.8.7-3.5 1.8h7c-.7-1.1-2-1.8-3.5-1.8Z"/>
                            </svg>
                        </div>
                        <div>
                            <div class="font-bold text-xs tracking-tight text-white flex items-center gap-1.5">
                                <span>Fixie &bull; Asisten AI Delixie</span>
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            </div>
                            <span class="text-[9px] font-mono text-[#B8D0DE] block">Logistics Intelligence &bull; Standby</span>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="closeChat"
                        class="w-7 h-7 rounded-lg hover:bg-[#354B60]/50 text-[#B8D0DE] hover:text-white flex items-center justify-center transition cursor-pointer"
                        title="Tutup Chat Fixie"
                    >
                        <i class="bi bi-x-lg text-xs"></i>
                    </button>
                </div>

                <!-- Chat Messages Scroll Container -->
                <div ref="chatScrollRef" class="flex-1 p-3.5 overflow-y-auto space-y-3 delixie-scrollbar text-xs bg-[#101820]">
                    <div
                        v-for="(msg, idx) in messages"
                        :key="idx"
                        :class="['flex flex-col', msg.sender === 'user' ? 'items-end' : 'items-start']"
                    >
                        <div
                            :class="[
                                'max-w-[85%] rounded-2xl p-3 shadow-2xs leading-relaxed text-[11px]',
                                msg.sender === 'user'
                                    ? 'bg-[#F43F5E] text-white rounded-tr-none'
                                    : 'bg-[#354B60] text-[#F0F5F7] border border-[#B8D0DE]/18/80 rounded-tl-none'
                            ]"
                        >
                            <div v-html="formatMarkdown(msg.text)"></div>
                            <span
                                :class="[
                                    'text-[8px] font-mono block mt-1',
                                    msg.sender === 'user' ? 'text-white/70 text-right' : 'text-[#B8D0DE]/70'
                                ]"
                            >
                                {{ msg.timestamp }}
                            </span>
                        </div>
                    </div>

                    <!-- Typing indicator -->
                    <div v-if="isThinking" class="flex items-center gap-1.5 bg-[#354B60] border border-[#B8D0DE]/18 px-3 py-2 rounded-2xl w-fit shadow-2xs">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#F43F5E] animate-bounce"></span>
                        <span class="w-1.5 h-1.5 rounded-full bg-[#F43F5E] animate-bounce [animation-delay:0.2s]"></span>
                        <span class="w-1.5 h-1.5 rounded-full bg-[#F43F5E] animate-bounce [animation-delay:0.4s]"></span>
                        <span class="text-[10px] text-[#B8D0DE] font-mono ml-1">Menganalisis data...</span>
                    </div>
                </div>

                <!-- Quick Suggestion Chips -->
                <div class="px-3 py-2 border-t border-[#B8D0DE]/18/80 bg-white flex items-center gap-1.5 overflow-x-auto delixie-scrollbar shrink-0">
                    <button
                        v-for="(sug, sIdx) in suggestions"
                        :key="sIdx"
                        type="button"
                        @click="sendQuery(sug)"
                        class="whitespace-nowrap px-2.5 py-1 rounded-full bg-[#101820] hover:bg-[#101820] hover:text-white border border-[#B8D0DE]/18 text-[10px] font-medium text-[#F0F5F7] transition cursor-pointer shadow-2xs shrink-0"
                    >
                        {{ sug }}
                    </button>
                </div>

                <!-- Input Field & Send Action -->
                <div class="p-2.5 bg-white border-t border-[#B8D0DE]/18/80 flex items-center gap-2 shrink-0">
                    <input
                        v-model="userInput"
                        @keyup.enter="sendQuery()"
                        type="text"
                        placeholder="Tanya resi, rute, atau delay..."
                        class="flex-1 h-9 px-3 bg-[#101820] border border-[#B8D0DE]/18 rounded-xl text-xs text-[#F0F5F7] placeholder-[#B8D0DE]/50 focus:outline-none focus:ring-1 focus:ring-[#B8D0DE]"
                    />
                    <button
                        type="button"
                        @click="sendQuery()"
                        :disabled="!userInput.trim() || isThinking"
                        class="h-9 px-3 rounded-xl bg-[#F43F5E] hover:bg-[#E11D48] text-white text-xs font-semibold transition disabled:opacity-40 cursor-pointer shadow-xs inline-flex items-center justify-center"
                    >
                        <i class="bi bi-send-fill text-xs"></i>
                    </button>
                </div>
            </div>
        </transition>
    </div>
</template>