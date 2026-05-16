// SkyBook AI - Interactive Seat Map (Fixed Version)

class SeatMap {
    constructor(containerId, seats, maxSelectable = 1) {
        this.container = document.getElementById(containerId);
        this.seats = seats;
        this.maxSelectable = maxSelectable;
        this.selectedSeats = [];
        this.availableSeats = [];
        this.bookedSeats = [];
        this.init();
    }

    init() {
        if (!this.container) return;
        this.categorizeSeats();
        this.render();
        this.bindEvents();
        this.updateCounts();
    }

    categorizeSeats() {
        this.availableSeats = this.seats.filter(seat => !seat.is_booked);
        this.bookedSeats = this.seats.filter(seat => seat.is_booked);
        console.log(`Total seats: ${this.seats.length}, Available: ${this.availableSeats.length}, Booked: ${this.bookedSeats.length}`);
    }

    render() {
        this.container.innerHTML = '';

        // Legend with live counts
        const legend = document.createElement('div');
        legend.className = 'seat-legend';
        legend.innerHTML = `
            <div class="legend-item">
                <span class="seat-demo available"></span> 
                Available (<span id="legendAvailable">${this.availableSeats.length}</span>)
            </div>
            <div class="legend-item">
                <span class="seat-demo booked"></span> 
                Booked (<span id="legendBooked">${this.bookedSeats.length}</span>)
            </div>
            <div class="legend-item">
                <span class="seat-demo selected"></span> 
                Selected (<span id="legendSelected">0</span>)
            </div>
            <div class="legend-item">
                <span class="seat-demo premium"></span> 
                Premium (+₹500-2000)
            </div>
        `;
        this.container.appendChild(legend);

        // Aircraft nose
        const nose = document.createElement('div');
        nose.className = 'aircraft-nose';
        nose.innerHTML = '✈️ COCKPIT';
        this.container.appendChild(nose);

        // Group seats by row
        const rows = {};
        this.seats.forEach(seat => {
            const row = seat.seat_number.replace(/[A-Z]/g, '');
            if (!rows[row]) rows[row] = [];
            rows[row].push(seat);
        });

        // Class sections
        let currentClass = null;

        Object.keys(rows).sort((a, b) => parseInt(a) - parseInt(b)).forEach(rowNum => {
            const rowSeats = rows[rowNum].sort((a, b) => {
                const cols = ['A', 'B', 'C', 'D', 'E', 'F'];
                return cols.indexOf(a.seat_number.replace(/\d/g, '')) - cols.indexOf(b.seat_number.replace(/\d/g, ''));
            });

            // Class divider
            const seatClass = rowSeats[0]?.seat_class;
            if (seatClass !== currentClass) {
                currentClass = seatClass;
                const divider = document.createElement('div');
                divider.className = 'class-divider';
                const labels = { 
                    first: '👑 First Class (Rows 1-2)', 
                    business: '💼 Business Class (Rows 3-7)', 
                    economy: '✈️ Economy Class (Rows 8+)' 
                };
                divider.textContent = labels[seatClass] || seatClass;
                this.container.appendChild(divider);
            }

            // Row
            const rowEl = document.createElement('div');
            rowEl.className = 'seat-row';

            // Row number (left)
            const rowLabelLeft = document.createElement('span');
            rowLabelLeft.className = 'row-label';
            rowLabelLeft.textContent = rowNum;
            rowEl.appendChild(rowLabelLeft);

            // Left seats (A, B, C)
            const leftGroup = document.createElement('div');
            leftGroup.className = 'seat-group';

            // Aisle
            const aisle = document.createElement('div');
            aisle.className = 'aisle';

            // Right seats (D, E, F)
            const rightGroup = document.createElement('div');
            rightGroup.className = 'seat-group';

            // Row number (right)
            const rowLabelRight = document.createElement('span');
            rowLabelRight.className = 'row-label';
            rowLabelRight.textContent = rowNum;
            rowEl.appendChild(rowLabelRight);

            rowSeats.forEach(seat => {
                const seatEl = this.createSeatElement(seat);
                const col = seat.seat_number.replace(/\d/g, '');
                if (['A', 'B', 'C'].includes(col)) {
                    leftGroup.appendChild(seatEl);
                } else {
                    rightGroup.appendChild(seatEl);
                }
            });

            rowEl.appendChild(leftGroup);
            rowEl.appendChild(aisle);
            rowEl.appendChild(rightGroup);
            this.container.appendChild(rowEl);
        });

        // Aircraft tail
        const tail = document.createElement('div');
        tail.className = 'aircraft-tail';
        tail.innerHTML = '🔚 TAIL';
        this.container.appendChild(tail);
    }

    createSeatElement(seat) {
        const el = document.createElement('div');
        el.className = 'seat';
        el.dataset.seatId = seat.id;
        el.dataset.seatNumber = seat.seat_number;
        el.dataset.seatClass = seat.seat_class;
        el.dataset.seatType = seat.seat_type;
        el.dataset.extraPrice = seat.extra_price || 0;
        el.dataset.isPremium = seat.is_premium ? '1' : '0';
        
        // Tooltip with detailed info
        const extraInfo = seat.is_premium ? ` (Premium +₹${seat.extra_price})` : '';
        el.title = `Seat ${seat.seat_number}\n${seat.seat_class.toUpperCase()} class\n${seat.seat_type} seat${extraInfo}`;

        // Set initial state
        if (seat.is_booked) {
            el.classList.add('booked');
            el.innerHTML = `<span style="font-size:0.6rem;">✗</span>`;
        } else if (seat.is_premium) {
            el.classList.add('premium');
            el.textContent = seat.seat_number;
        } else {
            el.classList.add('available');
            el.textContent = seat.seat_number;
        }

        return el;
    }

    bindEvents() {
        this.container.addEventListener('click', (e) => {
            const seat = e.target.closest('.seat');
            if (!seat) return;
            
            // Prevent selection of booked seats
            if (seat.classList.contains('booked')) {
                this.showTooltip('❌ This seat is already booked', seat);
                return;
            }

            if (seat.classList.contains('selected')) {
                this.deselectSeat(seat);
            } else {
                if (this.selectedSeats.length >= this.maxSelectable) {
                    this.showTooltip(`⚠️ You can only select ${this.maxSelectable} seat(s)`, seat);
                    return;
                }
                this.selectSeat(seat);
            }

            this.updateSummary();
            this.updateCounts();
        });
    }

    selectSeat(seat) {
        // Visual update with animation
        seat.classList.remove('available', 'premium');
        seat.classList.add('selected');
        seat.style.animation = 'selectPulse 0.6s ease';
        
        // Add to selected array
        this.selectedSeats.push({
            id: seat.dataset.seatId,
            number: seat.dataset.seatNumber,
            class: seat.dataset.seatClass,
            type: seat.dataset.seatType,
            extraPrice: parseFloat(seat.dataset.extraPrice),
            isPremium: seat.dataset.isPremium === '1'
        });

        // Success feedback with sound effect (if available)
        this.showTooltip(`✅ Selected seat ${seat.dataset.seatNumber}`, seat);
        
        // Play selection sound (optional)
        this.playSelectionSound();
        
        // Clear animation after completion
        setTimeout(() => {
            seat.style.animation = '';
        }, 600);
    }

    deselectSeat(seat) {
        // Visual update
        seat.classList.remove('selected');
        const isPremium = seat.dataset.isPremium === '1';
        seat.classList.add(isPremium ? 'premium' : 'available');
        
        // Remove from selected array
        this.selectedSeats = this.selectedSeats.filter(s => s.id !== seat.dataset.seatId);

        // Feedback
        this.showTooltip(`❌ Deselected seat ${seat.dataset.seatNumber}`, seat);
    }

    // Method to remove seat by ID (for remove buttons)
    removeSeat(seatId) {
        const seatEl = document.querySelector(`[data-seat-id="${seatId}"]`);
        if (seatEl && seatEl.classList.contains('selected')) {
            this.deselectSeat(seatEl);
            this.updateSummary();
            this.updateCounts();
        }
    }

    updateSummary() {
        const summaryEl = document.getElementById('seatSummary');
        const selectedInput = document.getElementById('selectedSeats');
        const extraPriceEl = document.getElementById('extraSeatPrice');

        if (this.selectedSeats.length === 0) {
            if (summaryEl) {
                summaryEl.innerHTML = '<p style="color:#aaa;font-size:.85rem;text-align:center;padding:1rem;">🪑 No seats selected yet</p>';
            }
            if (selectedInput) selectedInput.value = '';
            if (extraPriceEl) extraPriceEl.textContent = '₹0.00';
            this.updateTotal();
            return;
        }

        const extraTotal = this.selectedSeats.reduce((sum, s) => sum + s.extraPrice, 0);

        if (summaryEl) {
            summaryEl.innerHTML = `
                <div class="selected-seats-list">
                    ${this.selectedSeats.map(s => `
                        <div class="selected-seat-item">
                            <span class="seat-badge">${s.number}</span>
                            <span style="font-size:0.8rem;color:#666;">${s.type}</span>
                            ${s.extraPrice > 0 ? `<span class="extra-price">+₹${s.extraPrice}</span>` : ''}
                            <button type="button" onclick="seatMap.removeSeat('${s.id}')" style="background:none;border:none;color:#dc3545;cursor:pointer;font-size:0.8rem;margin-left:0.5rem;" title="Remove seat">✕</button>
                        </div>
                    `).join('')}
                </div>
                <div style="margin-top:0.8rem;padding:0.8rem;background:#e8f5e8;border-radius:8px;border-left:4px solid #28a745;">
                    <div style="font-size:0.85rem;color:#155724;">
                        ✅ <strong>${this.selectedSeats.length}</strong> of <strong>${this.maxSelectable}</strong> seats selected
                        ${this.selectedSeats.length === this.maxSelectable ? ' - Ready to proceed!' : ''}
                    </div>
                </div>
            `;
        }

        if (selectedInput) selectedInput.value = this.selectedSeats.map(s => s.id).join(',');
        if (extraPriceEl) extraPriceEl.textContent = '₹' + extraTotal.toFixed(2);

        this.updateTotal();
    }

    updateTotal() {
        const totalEl = document.getElementById('grandTotal');
        if (!totalEl) return;

        const base = parseFloat(document.getElementById('baseAmount')?.value || 0);
        const tax = parseFloat(document.getElementById('taxAmount')?.value || 0);
        const extraSeats = this.selectedSeats.reduce((sum, s) => sum + s.extraPrice, 0);
        const baggage = parseFloat(document.getElementById('baggagePrice')?.textContent.replace('₹','') || 0);
        const discount = parseFloat(document.getElementById('discountInput')?.value || 0);
        
        const total = base + tax + extraSeats + baggage - discount;
        totalEl.textContent = '₹' + total.toFixed(2);
    }

    updateCounts() {
        // Update main counter
        const availableCountEl = document.getElementById('availableCount');
        const selectedCountEl = document.getElementById('selectedCount');
        
        if (availableCountEl) availableCountEl.textContent = this.availableSeats.length;
        if (selectedCountEl) selectedCountEl.textContent = this.selectedSeats.length;

        // Update legend counters
        const legendAvailable = document.getElementById('legendAvailable');
        const legendBooked = document.getElementById('legendBooked');
        const legendSelected = document.getElementById('legendSelected');
        
        if (legendAvailable) legendAvailable.textContent = this.availableSeats.length - this.selectedSeats.length;
        if (legendBooked) legendBooked.textContent = this.bookedSeats.length;
        if (legendSelected) legendSelected.textContent = this.selectedSeats.length;

        // Update progress indicator
        const progress = (this.selectedSeats.length / this.maxSelectable) * 100;
        const progressEl = document.getElementById('selectionProgress');
        if (progressEl) progressEl.style.width = progress + '%';

        // Update seat counter in header
        const seatCountsEl = document.getElementById('seatCounts');
        if (seatCountsEl) {
            const remaining = this.availableSeats.length - this.selectedSeats.length;
            seatCountsEl.innerHTML = `
                <span id="availableCount">${remaining}</span> available • 
                <span id="selectedCount">${this.selectedSeats.length}</span>/${this.maxSelectable} selected
                ${this.selectedSeats.length === this.maxSelectable ? ' • <span style="color:#28a745;font-weight:600;">✓ Complete</span>' : ''}
            `;
        }
    }

    showTooltip(message, element) {
        // Remove existing tooltip
        const existing = document.querySelector('.seat-tooltip');
        if (existing) existing.remove();

        const tooltip = document.createElement('div');
        tooltip.className = 'seat-tooltip';
        tooltip.textContent = message;

        const rect = element.getBoundingClientRect();
        tooltip.style.cssText = `
            position: fixed;
            top: ${rect.top - 45}px;
            left: ${rect.left + rect.width/2}px;
            transform: translateX(-50%);
            background: rgba(0,0,0,0.9);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.85rem;
            z-index: 9999;
            pointer-events: none;
            white-space: nowrap;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            animation: fadeInUp 0.3s ease;
        `;
        
        // Add CSS animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fadeInUp {
                from { opacity: 0; transform: translateX(-50%) translateY(10px); }
                to { opacity: 1; transform: translateX(-50%) translateY(0); }
            }
        `;
        if (!document.querySelector('style[data-tooltip-animation]')) {
            style.setAttribute('data-tooltip-animation', 'true');
            document.head.appendChild(style);
        }
        
        document.body.appendChild(tooltip);
        
        // Auto-remove after 2 seconds
        setTimeout(() => {
            if (tooltip.parentNode) {
                tooltip.style.animation = 'fadeInUp 0.3s ease reverse';
                setTimeout(() => tooltip.remove(), 300);
            }
        }, 2000);
    }

    // Optional sound effect for seat selection
    playSelectionSound() {
        try {
            // Create a simple beep sound using Web Audio API
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
            gainNode.gain.setValueAtTime(0.1, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.1);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.1);
        } catch (e) {
            // Ignore if audio context is not available
        }
    }

    getSelectedSeats() {
        return this.selectedSeats;
    }

    // Method to get seat statistics
    getStats() {
        return {
            total: this.seats.length,
            available: this.availableSeats.length,
            booked: this.bookedSeats.length,
            selected: this.selectedSeats.length,
            remaining: this.maxSelectable - this.selectedSeats.length
        };
    }
}

// ============================================================
// AI SEAT RECOMMENDATION
// ============================================================
function initAIRecommendation() {
    const recommendBtn = document.getElementById('aiRecommendBtn');
    if (!recommendBtn) return;

    recommendBtn.addEventListener('click', function () {
        const flightId = document.getElementById('flightId')?.value;
        const seatClass = document.getElementById('seatClass')?.value;
        const prefWindow = document.getElementById('prefWindow')?.checked;
        const prefAisle = document.getElementById('prefAisle')?.checked;

        this.innerHTML = '🤖 Analyzing...';
        this.disabled = true;

        fetch('includes/ai_recommend.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                flight_id: flightId,
                class: seatClass,
                window: prefWindow,
                aisle: prefAisle
            })
        })
            .then(r => r.json())
            .then(data => {
                const panel = document.getElementById('aiRecommendations');
                if (panel && data.recommendations) {
                    panel.innerHTML = `
                        <h4>🤖 AI Recommended Seats</h4>
                        <div class="ai-seats">
                            ${data.recommendations.map(r => `
                                <div class="ai-seat-card" onclick="highlightSeat('${r.seat.seat_number}')">
                                    <div class="ai-seat-number">${r.seat.seat_number}</div>
                                    <div class="ai-seat-type">${r.seat.seat_type}</div>
                                    <div class="ai-score">Score: ${r.score}/5</div>
                                    ${r.seat.is_premium ? '<div class="ai-premium">⭐ Premium</div>' : ''}
                                </div>
                            `).join('')}
                        </div>
                        <p class="ai-note">💡 Click a recommendation to highlight it on the map</p>
                    `;
                    panel.style.display = 'block';
                }
            })
            .catch(() => {
                const panel = document.getElementById('aiRecommendations');
                if (panel) {
                    panel.innerHTML = '<p>Unable to get recommendations. Please select manually.</p>';
                    panel.style.display = 'block';
                }
            })
            .finally(() => {
                this.innerHTML = '🤖 Get AI Recommendation';
                this.disabled = false;
            });
    });
}

function highlightSeat(seatNumber) {
    const seats = document.querySelectorAll('.seat');
    seats.forEach(seat => {
        if (seat.dataset.seatNumber === seatNumber) {
            seat.style.animation = 'pulse 1s ease 3';
            seat.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
}

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', function () {
    initAIRecommendation();
});
