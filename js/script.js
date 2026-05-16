// SkyBook AI - Main JavaScript

document.addEventListener('DOMContentLoaded', function () {

    // ============================================================
    // DARK MODE TOGGLE
    // ============================================================
    const darkModeBtn = document.getElementById('darkModeToggle');
    const body = document.body;

    // Load saved preference
    if (localStorage.getItem('darkMode') === 'true') {
        body.classList.add('dark-mode');
        if (darkModeBtn) darkModeBtn.textContent = '☀️';
    }

    if (darkModeBtn) {
        darkModeBtn.addEventListener('click', function () {
            body.classList.toggle('dark-mode');
            const isDark = body.classList.contains('dark-mode');
            localStorage.setItem('darkMode', isDark);
            this.textContent = isDark ? '☀️' : '🌙';
        });
    }

    // ============================================================
    // TRIP TYPE TOGGLE
    // ============================================================
    const tripTypeRadios = document.querySelectorAll('input[name="trip_type"]');
    const returnDateGroup = document.getElementById('returnDateGroup');

    tripTypeRadios.forEach(radio => {
        radio.addEventListener('change', function () {
            if (returnDateGroup) {
                returnDateGroup.style.display = this.value === 'round_trip' ? 'block' : 'none';
            }
        });
    });

    // ============================================================
    // FLIGHT SEARCH FORM
    // ============================================================
    const searchForm = document.getElementById('flightSearchForm');
    if (searchForm) {
        searchForm.addEventListener('submit', function (e) {
            const origin = document.getElementById('origin')?.value.trim();
            const destination = document.getElementById('destination')?.value.trim();
            const date = document.getElementById('departure_date')?.value;

            if (!origin || !destination) {
                e.preventDefault();
                showAlert('Please enter both origin and destination.', 'error');
                return;
            }

            if (origin.toLowerCase() === destination.toLowerCase()) {
                e.preventDefault();
                showAlert('Origin and destination cannot be the same.', 'error');
                return;
            }

            // Date is optional — backend will find nearest available flights
            showLoading(this.querySelector('.btn-search, .btn-search-sm'));
        });
    }

    // ============================================================
    // COUPON CODE VALIDATION
    // ============================================================
    const couponBtn = document.getElementById('applyCoupon');
    if (couponBtn) {
        couponBtn.addEventListener('click', function () {
            const code = document.getElementById('couponCode')?.value.trim();
            const amount = parseFloat(document.getElementById('baseAmount')?.value || 0);

            if (!code) {
                showAlert('Please enter a coupon code.', 'warning');
                return;
            }

            this.textContent = 'Checking...';
            this.disabled = true;

            fetch('includes/validate_coupon.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ code, amount })
            })
                .then(r => r.json())
                .then(data => {
                    if (data.valid) {
                        showAlert(data.message, 'success');
                        document.getElementById('discountAmount').textContent = '₹' + parseFloat(data.discount).toFixed(2);
                        document.getElementById('discountInput').value = data.discount;
                        updateTotal();
                    } else {
                        showAlert(data.message, 'error');
                    }
                })
                .catch(() => showAlert('Error validating coupon.', 'error'))
                .finally(() => {
                    this.textContent = 'Apply';
                    this.disabled = false;
                });
        });
    }

    // ============================================================
    // PAYMENT METHOD SELECTION
    // ============================================================
    const paymentMethods = document.querySelectorAll('.payment-method-card');
    paymentMethods.forEach(card => {
        card.addEventListener('click', function () {
            paymentMethods.forEach(c => c.classList.remove('selected'));
            this.classList.add('selected');
            const method = this.dataset.method;
            document.getElementById('selectedPaymentMethod').value = method;

            // Show relevant form
            document.querySelectorAll('.payment-form-section').forEach(s => s.style.display = 'none');
            const section = document.getElementById('form_' + method);
            if (section) section.style.display = 'block';
        });
    });

    // ============================================================
    // NOTIFICATION DROPDOWN
    // ============================================================
    const notifBtn = document.getElementById('notificationBtn');
    const notifDropdown = document.getElementById('notificationDropdown');

    if (notifBtn && notifDropdown) {
        notifBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            notifDropdown.classList.toggle('show');
        });

        document.addEventListener('click', function () {
            notifDropdown.classList.remove('show');
        });
    }

    // ============================================================
    // SIDEBAR TOGGLE (MOBILE)
    // ============================================================
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');

    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
            sidebar.classList.toggle('collapsed');
        });
    }

    // ============================================================
    // AUTO-DISMISS ALERTS
    // ============================================================
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-20px)';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });

    // ============================================================
    // SMOOTH SCROLL
    // ============================================================
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    // ============================================================
    // ANIMATED COUNTERS
    // ============================================================
    const counters = document.querySelectorAll('.counter');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCounter(entry.target);
                observer.unobserve(entry.target);
            }
        });
    });

    counters.forEach(counter => observer.observe(counter));

    // ============================================================
    // CHATBOT
    // ============================================================
    const chatbotToggle = document.getElementById('chatbotToggle');
    const chatbotWindow = document.getElementById('chatbotWindow');
    const chatbotClose = document.getElementById('chatbotClose');
    const chatInput = document.getElementById('chatInput');
    const chatSend = document.getElementById('chatSend');
    const chatMessages = document.getElementById('chatMessages');

    if (chatbotToggle && chatbotWindow) {
        chatbotToggle.addEventListener('click', () => {
            chatbotWindow.classList.toggle('open');
        });

        chatbotClose?.addEventListener('click', () => {
            chatbotWindow.classList.remove('open');
        });

        chatSend?.addEventListener('click', sendChatMessage);
        chatInput?.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') sendChatMessage();
        });
    }

    function sendChatMessage() {
        const msg = chatInput.value.trim();
        if (!msg) return;

        appendChatMessage(msg, 'user');
        chatInput.value = '';

        setTimeout(() => {
            const response = getAIResponse(msg);
            appendChatMessage(response, 'bot');
        }, 800);
    }

    function appendChatMessage(text, sender) {
        const div = document.createElement('div');
        div.className = `chat-message ${sender}`;
        div.innerHTML = `<div class="chat-bubble">${text}</div>`;
        chatMessages.appendChild(div);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function getAIResponse(msg) {
        const lower = msg.toLowerCase();
        if (lower.includes('book') || lower.includes('flight')) {
            return '✈️ I can help you book a flight! Use the search form above to find available flights. Need help with anything specific?';
        } else if (lower.includes('cancel')) {
            return '❌ To cancel a booking, go to your Dashboard → My Bookings → Select booking → Cancel. Refunds are processed within 5-7 business days.';
        } else if (lower.includes('baggage') || lower.includes('luggage')) {
            return '🧳 Our baggage options: 15kg (₹800), 25kg (₹1500), 32kg (₹2200). You can add baggage during booking.';
        } else if (lower.includes('meal') || lower.includes('food')) {
            return '🍽️ We offer Vegetarian, Non-Vegetarian, Vegan, and Jain meal options. Select your preference during booking.';
        } else if (lower.includes('check') || lower.includes('status')) {
            return '📋 You can check your booking status in Dashboard → My Bookings. Your e-ticket will be emailed after confirmation.';
        } else if (lower.includes('seat')) {
            return '💺 You can select your preferred seat during booking. Window seats, aisle seats, and premium seats are available!';
        } else if (lower.includes('price') || lower.includes('cost') || lower.includes('fare')) {
            return '💰 Prices vary by route and class. Economy starts from ₹3,200, Business from ₹9,000, and First Class from ₹18,000.';
        } else if (lower.includes('hello') || lower.includes('hi') || lower.includes('hey')) {
            return '👋 Hello! I\'m SkyBot, your AI travel assistant. How can I help you today? Ask me about flights, bookings, baggage, or anything travel-related!';
        } else if (lower.includes('coupon') || lower.includes('discount') || lower.includes('offer')) {
            return '🎁 Current offers: SUMMER20 (20% off), FIRST500 (₹500 off first booking), INTL15 (15% off international). Apply at checkout!';
        } else {
            return '🤖 I\'m here to help with your travel needs! You can ask me about flights, bookings, baggage, meals, seat selection, or offers. What would you like to know?';
        }
    }

    // ============================================================
    // LIVE FLIGHT STATUS SIMULATION
    // ============================================================
    const flightStatusElements = document.querySelectorAll('.live-status');
    if (flightStatusElements.length > 0) {
        setInterval(() => {
            flightStatusElements.forEach(el => {
                const statuses = ['On Time', 'Boarding', 'Delayed', 'Departed'];
                const colors = ['#28a745', '#ffc107', '#dc3545', '#17a2b8'];
                const idx = Math.floor(Math.random() * statuses.length);
                el.textContent = statuses[idx];
                el.style.color = colors[idx];
            });
        }, 10000);
    }

    // ============================================================
    // PRINT TICKET
    // ============================================================
    const printBtn = document.getElementById('printTicket');
    if (printBtn) {
        printBtn.addEventListener('click', () => window.print());
    }

    // ============================================================
    // FORM VALIDATION
    // ============================================================
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(form => {
        form.addEventListener('submit', function (e) {
            const required = this.querySelectorAll('[required]');
            let valid = true;
            required.forEach(field => {
                if (!field.value.trim()) {
                    field.style.borderColor = '#dc3545';
                    valid = false;
                } else {
                    field.style.borderColor = '#28a745';
                }
            });
            if (!valid) {
                e.preventDefault();
                showAlert('Please fill in all required fields.', 'error');
            }
        });
    });

    // ============================================================
    // HELPER FUNCTIONS
    // ============================================================
    function showAlert(message, type) {
        const existing = document.querySelector('.js-alert');
        if (existing) existing.remove();

        const alert = document.createElement('div');
        alert.className = `alert alert-${type} js-alert`;
        alert.innerHTML = `<span>${message}</span>`;
        alert.style.cssText = 'position:fixed;top:80px;right:20px;z-index:9999;min-width:300px;animation:slideInDown 0.3s ease;';
        document.body.appendChild(alert);

        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 4000);
    }

    function showLoading(btn) {
        if (btn) {
            btn.innerHTML = '<span class="spinner-inline"></span> Searching...';
            btn.disabled = true;
        }
    }

    function animateCounter(el) {
        const target = parseInt(el.dataset.target || el.textContent);
        const duration = 2000;
        const step = target / (duration / 16);
        let current = 0;

        const timer = setInterval(() => {
            current += step;
            if (current >= target) {
                el.textContent = target.toLocaleString();
                clearInterval(timer);
            } else {
                el.textContent = Math.floor(current).toLocaleString();
            }
        }, 16);
    }

    function updateTotal() {
        const base = parseFloat(document.getElementById('baseAmount')?.value || 0);
        const tax = parseFloat(document.getElementById('taxAmount')?.value || 0);
        const discount = parseFloat(document.getElementById('discountInput')?.value || 0);
        const total = base + tax - discount;
        const totalEl = document.getElementById('totalAmount');
        if (totalEl) totalEl.textContent = '₹' + total.toFixed(2);
        const totalInput = document.getElementById('totalAmountInput');
        if (totalInput) totalInput.value = total.toFixed(2);
    }

    // Expose globally
    window.showAlert = showAlert;
    window.updateTotal = updateTotal;
});
