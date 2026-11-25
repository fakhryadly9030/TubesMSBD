<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('messages.chatbot_page_title') }}</title>
    @include('layouts.og', ['ogTitle' => __('messages.chatbot_page_title'), 'ogDescription' => 'AeroSearch ASEAN: data bandara semantik.'])
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/icon.svg') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }

        @keyframes blink {
            0%, 85%, 100% { transform: scaleY(1); transform-origin: center; }
            90% { transform: scaleY(0.1); transform-origin: center; }
        }
        .animate-blink {
            animation: blink 3.5s infinite;
        }
        body::before {
    content: "";
    position: fixed;
    inset: 0;
    z-index: -1;
    pointer-events: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='80' height='80' viewBox='0 0 80 80'%3E%3Cg fill='none' stroke='%237FA8D6' stroke-width='1.4'%3E%3Cellipse cx='40' cy='20' rx='9' ry='18'/%3E%3Cellipse cx='40' cy='60' rx='9' ry='18'/%3E%3Cellipse cx='20' cy='40' rx='18' ry='9'/%3E%3Cellipse cx='60' cy='40' rx='18' ry='9'/%3E%3C/g%3E%3Cg fill='%23E0A93B'%3E%3Ccircle cx='40' cy='40' r='3'/%3E%3Ccircle cx='0' cy='0' r='2'/%3E%3Ccircle cx='80' cy='0' r='2'/%3E%3Ccircle cx='0' cy='80' r='2'/%3E%3Ccircle cx='80' cy='80' r='2'/%3E%3C/g%3E%3C/svg%3E");
    background-size: 80px 80px;
    opacity: 0.35;
    /* pola jelas di atas, memudar ke bawah supaya teks tetap nyaman dibaca */
    -webkit-mask-image: linear-gradient(to bottom, #000 0%, rgba(0,0,0,.25) 100%);
    mask-image: linear-gradient(to bottom, #000 0%, rgba(0,0,0,.25) 100%);
}
    </style>
</head>
<body class="bg-gradient-to-b from-[#FFF7D6] via-[#FFF2B2]/60 to-[#A8C6E7]/40 min-h-screen flex flex-col text-slate-800">

    <!-- Navbar -->
    @include('layouts.navbar')

    <!-- Main Chat Area -->
    <main class="w-full max-w-4xl mx-auto px-4 py-12 flex-grow flex flex-col">
        <div class="text-center mb-8">
            <h1 class="text-4xl md:text-5xl font-bold text-[#7FA8D6] mb-2 drop-shadow-sm">
                {{ __('messages.chatbot_heading') }}
            </h1>
            <p class="text-slate-600 text-sm md:text-base">
                {{ __('messages.chatbot_sub') }}
            </p>
        </div>

        <!-- Chat Container -->
        <div class="w-full bg-white/70 backdrop-blur-md rounded-3xl border-4 border-white shadow-xl flex flex-col flex-grow p-6 justify-between min-h-[450px]">

            <!-- Daftar Pesan / Percakapan -->
            <div id="chat-container" class="space-y-4 overflow-y-auto pr-2 flex-grow max-h-[400px]">
                <!-- Pesan sambutan awal bot -->
            </div>

            <!-- Sugesti Cepat Pertanyaan -->
            <div class="flex flex-wrap gap-2 mt-3 pt-2 text-xs items-center">
                <span class="text-slate-500 font-medium">{{ __('messages.chatbot_example_label') }}</span>
                <button type="button" class="suggestion-chip bg-[#FFE08A]/70 hover:bg-[#FFE08A] border border-[#E0A93B]/60 text-slate-700 px-3 py-1 rounded-full transition-all duration-200 shadow-sm hover:scale-105 active:scale-95" data-prompt="{{ __('messages.chatbot_prompt_flight') }}">
                    {{ __('messages.chatbot_chip_flight') }}
                </button>
                <button type="button" class="suggestion-chip bg-[#FFE08A]/70 hover:bg-[#FFE08A] border border-[#E0A93B]/60 text-slate-700 px-3 py-1 rounded-full transition-all duration-200 shadow-sm hover:scale-105 active:scale-95" data-prompt="{{ __('messages.chatbot_prompt_route') }}">
                    {{ __('messages.chatbot_chip_route') }}
                </button>
                <button type="button" class="suggestion-chip bg-white/90 hover:bg-[#FFE08A] border border-[#A8C6E7]/70 text-slate-700 px-3 py-1 rounded-full transition-all duration-200 shadow-sm hover:scale-105 active:scale-95" data-prompt="{{ __('messages.chatbot_prompt_medan') }}">
                    {{ __('messages.chatbot_chip_medan') }}
                </button>
                <button type="button" class="suggestion-chip bg-white/90 hover:bg-[#FFE08A] border border-[#A8C6E7]/70 text-slate-700 px-3 py-1 rounded-full transition-all duration-200 shadow-sm hover:scale-105 active:scale-95" data-prompt="{{ __('messages.chatbot_prompt_kno') }}">
                    {{ __('messages.chatbot_chip_kno') }}
                </button>
                <button type="button" class="suggestion-chip bg-white/90 hover:bg-[#FFE08A] border border-[#A8C6E7]/70 text-slate-700 px-3 py-1 rounded-full transition-all duration-200 shadow-sm hover:scale-105 active:scale-95" data-prompt="{{ __('messages.chatbot_prompt_deli') }}">
                    {{ __('messages.chatbot_chip_deli') }}
                </button>
                <button type="button" class="suggestion-chip bg-white/90 hover:bg-[#FFE08A] border border-[#A8C6E7]/70 text-slate-700 px-3 py-1 rounded-full transition-all duration-200 shadow-sm hover:scale-105 active:scale-95" data-prompt="{{ __('messages.chatbot_prompt_total') }}">
                    {{ __('messages.chatbot_chip_total') }}
                </button>
            </div>

            <!-- Form Input Pesan -->
            <form id="chat-form" class="mt-6 pt-4 border-t border-slate-200/60 flex gap-3">
                @csrf
                <input
                    type="text"
                    id="user-input"
                    name="message"
                    placeholder="{{ __('messages.chatbot_input_placeholder') }}"
                    class="flex-1 px-6 py-3.5 rounded-full border-2 border-white/80 bg-white/90 backdrop-blur-sm focus:outline-none focus:border-[#7FA8D6] focus:ring-4 focus:ring-[#A8C6E7]/50 text-sm shadow-inner transition-all duration-300"
                    autocomplete="off"
                    required
                >
                <button type="submit"
                        class="bg-[#FFE08A] hover:bg-[#FFF2B2] text-slate-700 font-bold px-8 py-3.5 rounded-full transition-all duration-300 hover:scale-105 hover:shadow-lg active:scale-95 flex items-center gap-2">
                    <span>{{ __('messages.chatbot_btn_send') }}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </button>
            </form>
        </div>
    </main>

    <!-- Footer -->
    @include('layouts.footer')

    <!-- Script Interaktif + Efek Mengetik (Typing Effect) -->
    <script>

    document.addEventListener("DOMContentLoaded", function () {

        const chatContainer = document.getElementById('chat-container');
        const chatForm = document.getElementById('chat-form');
        const userInput = document.getElementById('user-input');

        if (!chatContainer || !chatForm || !userInput) {
            console.error('Chatbot elements not found!');
            return;
        }

        const chatbotUrl = @json(route('chatbot.send'));

        const csrfToken = chatForm.querySelector(
            'input[name="_token"]'
        )?.value;

        const submitButton = chatForm.querySelector(
            'button[type="submit"]'
        );

        if (!csrfToken || !submitButton) {
            console.error('CSRF token or submit button not found!');
            return;
        }

        // SVG AeroBot
        const aeroBotSvg = `
            <svg viewBox="0 0 64 64" class="w-10 h-10 drop-shadow-md"
                fill="none" xmlns="http://www.w3.org/2000/svg">

                <path d="M32 12V6" stroke="#7FA8D6"
                    stroke-width="4" stroke-linecap="round"/>

                <circle cx="32" cy="4" r="3"
                        fill="#FFE08A" stroke="#7FA8D6" stroke-width="2"/>

                <rect x="8" y="26" width="6" height="12" rx="3"
                    fill="#CBD5E1" stroke="#7FA8D6" stroke-width="2"/>

                <rect x="50" y="26" width="6" height="12" rx="3"
                    fill="#CBD5E1" stroke="#7FA8D6" stroke-width="2"/>

                <rect x="12" y="14" width="40" height="30" rx="12"
                    fill="#F8FAFC" stroke="#7FA8D6" stroke-width="3"/>

                <rect x="17" y="19" width="30" height="20" rx="8"
                    fill="#1E293B"/>

                <g class="animate-blink">
                    <ellipse cx="26" cy="27" rx="4" ry="4" fill="#38BDF8"/>
                    <circle cx="25" cy="26" r="1.5" fill="white"/>
                    <ellipse cx="38" cy="27" rx="4" ry="4" fill="#38BDF8"/>
                    <circle cx="37" cy="26" r="1.5" fill="white"/>
                </g>

                <path d="M30 33C30 33 31.5 34.5 32 34.5C32.5 34.5 34 33 34 33"
                    stroke="#38BDF8" stroke-width="2"
                    stroke-linecap="round"/>
            </svg>
        `;

        // Kartu penerbangan, tombol tautan, dan saran pertanyaan lanjutan dari chatbot.
        // Semua teks dari server dipasang dengan textContent (aman dari HTML).
        function renderExtras(column, extras) {
            if (!extras) return;

            const holder = document.createElement('div');
            holder.className = 'mt-2 space-y-2 max-w-lg';

            (extras.flights || []).forEach((flight) => {
                const card = document.createElement('a');
                card.href = flight.url;
                card.className = 'flex items-center gap-3 bg-white rounded-2xl border border-[#A8C6E7]/70 p-3 hover:shadow-md hover:border-[#7FA8D6] transition text-sm';

                if (flight.logo) {
                    const logo = document.createElement('img');
                    logo.src = flight.logo;
                    logo.alt = '';
                    logo.className = 'h-8 w-12 object-contain shrink-0';
                    logo.onerror = () => logo.remove();
                    card.appendChild(logo);
                }

                const body = document.createElement('div');
                body.className = 'flex-1 min-w-0';
                const title = document.createElement('p');
                title.className = 'font-semibold text-slate-700 truncate';
                title.textContent = flight.title;
                const route = document.createElement('p');
                route.className = 'text-slate-600';
                route.textContent = flight.route;
                const date = document.createElement('p');
                date.className = 'text-xs text-slate-500';
                date.textContent = flight.date;
                body.append(title, route, date);

                const side = document.createElement('div');
                side.className = 'text-right shrink-0';
                if (flight.tag) {
                    const tag = document.createElement('span');
                    tag.className = 'inline-block text-[10px] font-bold uppercase bg-[#FFE08A] text-slate-700 px-2 py-0.5 rounded-full mb-1';
                    tag.textContent = flight.tag;
                    side.appendChild(tag);
                }
                const price = document.createElement('p');
                price.className = 'font-bold text-[#E0A93B]';
                price.textContent = flight.price;
                const action = document.createElement('p');
                action.className = 'text-xs font-semibold text-[#7FA8D6]';
                action.textContent = @json(app()->getLocale() === 'en' ? 'Book →' : 'Pesan →');
                side.append(price, action);

                card.append(body, side);
                holder.appendChild(card);
            });

            if ((extras.links || []).length) {
                const row = document.createElement('div');
                row.className = 'flex flex-wrap gap-2';
                extras.links.forEach((link) => {
                    const button = document.createElement('a');
                    button.href = link.url;
                    button.className = 'bg-[#7FA8D6] hover:bg-[#6c96c6] text-white text-xs font-bold px-4 py-2 rounded-full transition';
                    button.textContent = link.label;
                    row.appendChild(button);
                });
                holder.appendChild(row);
            }

            if ((extras.suggestions || []).length) {
                const row = document.createElement('div');
                row.className = 'flex flex-wrap gap-2';
                extras.suggestions.forEach((text) => {
                    const chip = document.createElement('button');
                    chip.type = 'button';
                    chip.className = 'bg-white/90 hover:bg-[#FFE08A] border border-[#A8C6E7]/70 text-slate-700 text-xs px-3 py-1 rounded-full transition';
                    chip.textContent = text;
                    chip.addEventListener('click', () => {
                        userInput.value = text;
                        chatForm.dispatchEvent(new Event('submit'));
                    });
                    row.appendChild(chip);
                });
                holder.appendChild(row);
            }

            if (holder.childElementCount) {
                column.appendChild(holder);
                chatContainer.scrollTop = chatContainer.scrollHeight;
            }
        }

        // Menampilkan pesan bot
        function appendBotMessage(text, extras = null) {

            const wrapper = document.createElement('div');
            wrapper.className = 'flex items-start gap-3';

            const avatar = document.createElement('div');
            avatar.className = 'shrink-0';
            avatar.innerHTML = aeroBotSvg;

            const column = document.createElement('div');
            column.className = 'min-w-0';

            const bubble = document.createElement('div');
            bubble.className =
                'bg-white/90 border border-[#A8C6E7]/50 text-slate-700 p-4 rounded-2xl max-w-lg text-sm leading-relaxed shadow-sm whitespace-pre-wrap';

            const message = document.createElement('span');
            const cursor = document.createElement('span');

            cursor.textContent = '|';
            cursor.className = 'animate-pulse font-bold text-[#7FA8D6]';

            bubble.append(message, cursor);
            column.appendChild(bubble);
            wrapper.append(avatar, column);

            chatContainer.appendChild(wrapper);

            chatContainer.scrollTop = chatContainer.scrollHeight;

            let index = 0;

            function typeWriter() {

                if (index < text.length) {

                    message.textContent += text.charAt(index);
                    index++;

                    chatContainer.scrollTop = chatContainer.scrollHeight;

                    setTimeout(typeWriter, text.length > 400 ? 4 : 15);

                } else {
                    cursor.remove();
                    renderExtras(column, extras);
                }
            }

            typeWriter();

            return wrapper;
        }

        // Menampilkan pesan user
        function appendUserMessage(text) {

            const wrapper = document.createElement('div');

            wrapper.className =
                'flex items-start justify-end gap-3';

            const bubble = document.createElement('div');

            bubble.className =
                'bg-[#7FA8D6] text-white p-4 rounded-2xl max-w-lg text-sm leading-relaxed shadow-sm';

            const message = document.createElement('span');

            message.textContent = text;

            bubble.appendChild(message);

            const avatar = document.createElement('div');

            avatar.className =
                'h-10 w-10 shrink-0 rounded-full bg-[#FFE08A] text-slate-700 flex items-center justify-center font-bold shadow-sm';

            avatar.textContent = 'U';

            wrapper.append(bubble, avatar);

            chatContainer.appendChild(wrapper);

            chatContainer.scrollTop = chatContainer.scrollHeight;
        }

        // Pesan sambutan
        appendBotMessage(
            @json(__('messages.chatbot_welcome_msg'))
        );

        // Event listener tombol contoh pertanyaan
        document.querySelectorAll('.suggestion-chip').forEach(button => {
            button.addEventListener('click', function () {
                const prompt = this.getAttribute('data-prompt');
                if (prompt) {
                    userInput.value = prompt;
                    chatForm.dispatchEvent(new Event('submit'));
                }
            });
        });

        // Mengirim pertanyaan ke Laravel
        chatForm.addEventListener('submit', async function (e) {

            e.preventDefault();

            const text = userInput.value.trim();

            if (!text) return;

            appendUserMessage(text);

            userInput.value = '';

            submitButton.disabled = true;

            submitButton.classList.add(
                'opacity-50',
                'cursor-not-allowed'
            );

            const loadingMessage = appendBotMessage(
                @json(__('messages.chatbot_loading_msg'))
            );

            try {

                console.log('Sending question:', text);

                const response = await fetch(chatbotUrl, {

                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },

                    body: JSON.stringify({
                        message: text,
                        locale: @json(app()->getLocale())
                    })

                });

                const data = await response.json();

                console.log('Laravel response:', response.status, data);

                if (!response.ok) {

                    const errorMessage =
                        data.message ||
                        Object.values(data.errors || {}).flat().join(' ') ||
                        @json(__('messages.chatbot_server_error'));

                    throw new Error(errorMessage);
                }

                if (!data.reply) {
                    throw new Error(@json(__('messages.chatbot_no_reply_error')));
                }

                loadingMessage.remove();

                appendBotMessage(data.reply, data);

            } catch (error) {

                console.error('Chatbot error:', error);

                loadingMessage.remove();

                appendBotMessage(
                    @json(__('messages.chatbot_sorry_error')) + error.message
                );

            } finally {

                submitButton.disabled = false;

                submitButton.classList.remove(
                    'opacity-50',
                    'cursor-not-allowed'
                );

                userInput.focus();
            }

        });

    });

    </script>
</body>
</html>