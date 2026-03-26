// QO-DSS Main JavaScript

const QODSS = {
    baseUrl: '/thesis_prototype_2/',
    refreshInterval: 5000,
    
    init() {
        this.setupEventListeners();
        this.initializeTooltips();
    },
    
    setupEventListeners() {
        document.querySelectorAll('[data-modal-toggle]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const modalId = e.currentTarget.dataset.modalToggle;
                this.toggleModal(modalId);
            });
        });
        
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) {
                    overlay.classList.remove('active');
                }
            });
        });
        
        document.querySelectorAll('.modal-close').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.currentTarget.closest('.modal-overlay').classList.remove('active');
            });
        });
    },
    
    toggleModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.toggle('active');
        }
    },
    
    openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
        }
    },
    
    closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('active');
        }
    },
    
    initializeTooltips() {
        // Placeholder for tooltip initialization
    },
    
    async fetchData(url, options = {}) {
        try {
            const response = await fetch(this.baseUrl + url, {
                headers: {
                    'Content-Type': 'application/json',
                    ...options.headers
                },
                ...options
            });
            return await response.json();
        } catch (error) {
            console.error('Fetch error:', error);
            return { success: false, error: error.message };
        }
    },
    
    async postData(url, data) {
        return this.fetchData(url, {
            method: 'POST',
            body: JSON.stringify(data)
        });
    },
    
    showNotification(message, type = 'info') {
        const container = document.getElementById('notification-container') || this.createNotificationContainer();
        
        const notification = document.createElement('div');
        notification.className = `alert alert-${type}`;
        notification.innerHTML = `
            <span>${message}</span>
            <button onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;margin-left:auto;">&times;</button>
        `;
        
        container.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 5000);
    },
    
    createNotificationContainer() {
        const container = document.createElement('div');
        container.id = 'notification-container';
        container.style.cssText = 'position:fixed;top:80px;right:20px;z-index:1001;width:350px;';
        document.body.appendChild(container);
        return container;
    },
    
    formatTime(seconds) {
        if (seconds < 60) return seconds + ' sec';
        if (seconds < 3600) return Math.round(seconds / 60) + ' min';
        return (seconds / 3600).toFixed(1) + ' hr';
    },
    
    formatDateTime(dateString) {
        const date = new Date(dateString);
        return date.toLocaleString();
    },
    
    playNotificationSound() {
        const audio = new Audio(this.baseUrl + 'assets/audio/notification.mp3');
        audio.play().catch(() => {});
    },
    
    confirmAction(message) {
        return confirm(message);
    }
};

// Queue Management Module
const QueueModule = {
    currentTicket: null,
    refreshTimer: null,
    
    init() {
        this.bindEvents();
        this.startAutoRefresh();
    },
    
    bindEvents() {
        const callNextBtn = document.getElementById('btn-call-next');
        if (callNextBtn) {
            callNextBtn.addEventListener('click', () => this.callNext());
        }
        
        const completeBtn = document.getElementById('btn-complete');
        if (completeBtn) {
            completeBtn.addEventListener('click', () => this.completeTransaction());
        }
        
        const skipBtn = document.getElementById('btn-skip');
        if (skipBtn) {
            skipBtn.addEventListener('click', () => this.skipTransaction());
        }
    },
    
    startAutoRefresh() {
        this.refreshTimer = setInterval(() => {
            this.refreshQueue();
            this.refreshMetrics();
        }, QODSS.refreshInterval);
    },
    
    stopAutoRefresh() {
        if (this.refreshTimer) {
            clearInterval(this.refreshTimer);
        }
    },
    
    async refreshQueue() {
        const response = await fetch('/thesis_prototype_2/api/queue/status.php');
        const data = await response.json();
        
        if (data.success) {
            this.updateQueueDisplay(data);
        }
    },
    
    async refreshMetrics() {
        const response = await fetch('/thesis_prototype_2/api/metrics/current.php');
        const data = await response.json();
        
        if (data.success) {
            this.updateMetricsDisplay(data.metrics);
            this.updateAlerts(data.alerts);
        }
    },
    
    updateQueueDisplay(data) {
        const waitingCount = document.getElementById('waiting-count');
        if (waitingCount) waitingCount.textContent = data.waiting_count;
        
        const servingList = document.getElementById('serving-list');
        if (servingList && data.serving) {
            servingList.innerHTML = data.serving.map(ticket => `
                <div class="queue-item">
                    <span class="queue-item-number">${ticket.queue_number}</span>
                    <div class="queue-item-info">
                        <div class="queue-item-name">${ticket.full_name}</div>
                        <div class="queue-item-type">${ticket.type_name} - Window ${ticket.window_number}</div>
                    </div>
                </div>
            `).join('');
        }
        
        const waitingList = document.getElementById('waiting-list');
        if (waitingList && data.waiting) {
            waitingList.innerHTML = data.waiting.slice(0, 10).map((ticket, index) => `
                <div class="queue-item">
                    <span class="queue-item-number">${ticket.queue_number}</span>
                    <div class="queue-item-info">
                        <div class="queue-item-name">${ticket.full_name}</div>
                        <div class="queue-item-type">${ticket.type_name}</div>
                    </div>
                    <span class="badge badge-gray">#${index + 1}</span>
                </div>
            `).join('');
        }
    },
    
    updateMetricsDisplay(metrics) {
        const elements = {
            'metric-queue-length': metrics.queue_length,
            'metric-arrival-rate': metrics.arrival_rate?.toFixed(2) + '/min',
            'metric-service-rate': metrics.service_rate?.toFixed(2) + '/min',
            'metric-utilization': (metrics.utilization * 100).toFixed(1) + '%',
            'metric-avg-wait': QODSS.formatTime(metrics.avg_wait_time || 0),
            'metric-throughput': metrics.throughput + '/hr'
        };
        
        Object.entries(elements).forEach(([id, value]) => {
            const el = document.getElementById(id);
            if (el) el.textContent = value;
        });
        
        const congestionEl = document.getElementById('congestion-indicator');
        if (congestionEl) {
            congestionEl.className = `congestion-indicator congestion-${metrics.congestion_level}`;
            congestionEl.innerHTML = `
                <span class="congestion-dot"></span>
                <span>${metrics.congestion_level.charAt(0).toUpperCase() + metrics.congestion_level.slice(1)} Congestion</span>
            `;
        }
    },
    
    updateAlerts(alerts) {
        const container = document.getElementById('alerts-container');
        if (!container || !alerts) return;
        
        container.innerHTML = alerts.map(alert => `
            <div class="alert alert-${alert.level === 'critical' ? 'danger' : alert.level}">
                <span>${alert.message}</span>
            </div>
        `).join('');
    },
    
    async callNext() {
        const windowNumber = document.getElementById('current-window')?.value;
        
        const response = await fetch('/thesis_prototype_2/api/queue/call-next.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ window_number: windowNumber })
        });
        
        const data = await response.json();
        
        if (data.success) {
            this.currentTicket = data.ticket;
            this.updateCurrentTransaction(data.ticket);
            QODSS.playNotificationSound();
            QODSS.showNotification(`Now serving: ${data.ticket.queue_number}`, 'success');
        } else {
            QODSS.showNotification(data.error || 'No customers in queue', 'warning');
        }
    },
    
    updateCurrentTransaction(ticket) {
        const container = document.getElementById('current-transaction');
        if (!container) return;
        
        if (ticket) {
            container.innerHTML = `
                <div class="queue-display">
                    <div class="queue-number-large">${ticket.queue_number}</div>
                    <div class="queue-label">Now Serving</div>
                </div>
                <div class="ticket-info">
                    <div class="ticket-info-row">
                        <span class="ticket-info-label">Name</span>
                        <span class="ticket-info-value">${ticket.full_name}</span>
                    </div>
                    <div class="ticket-info-row">
                        <span class="ticket-info-label">Student No.</span>
                        <span class="ticket-info-value">${ticket.student_number || 'N/A'}</span>
                    </div>
                    <div class="ticket-info-row">
                        <span class="ticket-info-label">Transaction</span>
                        <span class="ticket-info-value">${ticket.type_name}</span>
                    </div>
                    <div class="ticket-info-row">
                        <span class="ticket-info-label">Amount</span>
                        <span class="ticket-info-value">₱${parseFloat(ticket.payment_amount).toLocaleString()}</span>
                    </div>
                </div>
                <div class="flex gap-2 mt-3">
                    <button class="btn btn-success flex-1" id="btn-complete">Complete</button>
                    <button class="btn btn-warning" id="btn-skip">Skip</button>
                </div>
            `;
            
            document.getElementById('btn-complete')?.addEventListener('click', () => this.completeTransaction());
            document.getElementById('btn-skip')?.addEventListener('click', () => this.skipTransaction());
        } else {
            container.innerHTML = `
                <div class="text-center text-muted" style="padding: 3rem;">
                    <p>No active transaction</p>
                    <button class="btn btn-primary mt-3" id="btn-call-next">Call Next</button>
                </div>
            `;
            document.getElementById('btn-call-next')?.addEventListener('click', () => this.callNext());
        }
    },
    
    async completeTransaction() {
        if (!this.currentTicket) return;
        
        const response = await fetch('/thesis_prototype_2/api/queue/complete.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ticket_id: this.currentTicket.id })
        });
        
        const data = await response.json();
        
        if (data.success) {
            QODSS.showNotification('Transaction completed', 'success');
            this.currentTicket = null;
            this.updateCurrentTransaction(null);
            this.refreshQueue();
        } else {
            QODSS.showNotification(data.error || 'Failed to complete transaction', 'danger');
        }
    },
    
    async skipTransaction() {
        if (!this.currentTicket) return;
        
        const reason = prompt('Enter reason for skipping:');
        if (!reason) return;
        
        const response = await fetch('/thesis_prototype_2/api/queue/skip.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                ticket_id: this.currentTicket.id,
                reason: reason
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            QODSS.showNotification('Transaction skipped', 'warning');
            this.currentTicket = null;
            this.updateCurrentTransaction(null);
            this.refreshQueue();
        } else {
            QODSS.showNotification(data.error || 'Failed to skip transaction', 'danger');
        }
    }
};

// Public Display Module
const DisplayModule = {
    refreshTimer: null,
    lastServing: null,
    
    init() {
        this.startAutoRefresh();
    },
    
    startAutoRefresh() {
        this.refresh();
        this.refreshTimer = setInterval(() => this.refresh(), 3000);
    },
    
    async refresh() {
        try {
            const response = await fetch('/thesis_prototype_2/api/display/status.php');
            const data = await response.json();
            
            if (data.success) {
                this.updateDisplay(data);
            }
        } catch (error) {
            console.error('Display refresh error:', error);
        }
    },
    
    updateDisplay(data) {
        if (data.serving && data.serving.length > 0) {
            const mainServing = data.serving[0];
            
            const nowServingNumber = document.getElementById('now-serving-number');
            const nowServingWindow = document.getElementById('now-serving-window');
            
            if (nowServingNumber) {
                if (this.lastServing !== mainServing.queue_number) {
                    nowServingNumber.textContent = mainServing.queue_number;
                    this.lastServing = mainServing.queue_number;
                    this.playSound();
                    this.animateNumber();
                }
            }
            
            if (nowServingWindow) {
                nowServingWindow.textContent = `Window ${mainServing.window_number}`;
            }
        }
        
        const nextContainer = document.getElementById('next-in-line');
        if (nextContainer && data.waiting) {
            nextContainer.innerHTML = data.waiting.slice(0, 5).map(ticket => `
                <div class="display-next-item">
                    <div class="number">${ticket.queue_number}</div>
                    <div class="type">${ticket.type_name}</div>
                </div>
            `).join('');
        }
        
        const queueCount = document.getElementById('display-queue-count');
        if (queueCount) {
            queueCount.textContent = data.waiting_count || 0;
        }
    },
    
    playSound() {
        const audio = document.getElementById('notification-audio');
        if (audio) {
            audio.play().catch(() => {});
        }
    },
    
    animateNumber() {
        const el = document.getElementById('now-serving-number');
        if (el) {
            el.style.transform = 'scale(1.1)';
            setTimeout(() => {
                el.style.transform = 'scale(1)';
            }, 300);
        }
    }
};

// User Queue Registration Module
const RegistrationModule = {
    init() {
        this.bindEvents();
    },
    
    bindEvents() {
        const form = document.getElementById('queue-registration-form');
        if (form) {
            form.addEventListener('submit', (e) => this.handleSubmit(e));
        }
        
        const trackForm = document.getElementById('track-queue-form');
        if (trackForm) {
            trackForm.addEventListener('submit', (e) => this.handleTrack(e));
        }
    },
    
    async handleSubmit(e) {
        e.preventDefault();
        
        const form = e.target;
        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());
        
        const submitBtn = form.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Processing...';
        
        try {
            const response = await fetch('/thesis_prototype_2/api/queue/register.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showTicket(result);
            } else {
                QODSS.showNotification(result.error || 'Registration failed', 'danger');
            }
        } catch (error) {
            QODSS.showNotification('An error occurred', 'danger');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Get Queue Number';
        }
    },
    
    showTicket(data) {
        const container = document.getElementById('registration-container');
        if (!container) return;
        
        container.innerHTML = `
            <div class="ticket">
                <div class="ticket-header">
                    <h2>Your Queue Number</h2>
                    <div class="ticket-number">${data.queue_number}</div>
                </div>
                <div class="ticket-info">
                    <div class="ticket-info-row">
                        <span class="ticket-info-label">Position</span>
                        <span class="ticket-info-value">#${data.position}</span>
                    </div>
                    <div class="ticket-info-row">
                        <span class="ticket-info-label">Est. Wait Time</span>
                        <span class="ticket-info-value">${QODSS.formatTime(data.estimated_wait)}</span>
                    </div>
                    <div class="ticket-info-row">
                        <span class="ticket-info-label">Date</span>
                        <span class="ticket-info-value">${new Date().toLocaleDateString()}</span>
                    </div>
                </div>
                <div class="mt-4">
                    <button class="btn btn-primary btn-lg" onclick="window.print()">Print Ticket</button>
                    <a href="track.php?q=${data.queue_number}" class="btn btn-secondary btn-lg">Track Status</a>
                </div>
            </div>
        `;
    },
    
    async handleTrack(e) {
        e.preventDefault();
        
        const queueNumber = document.getElementById('queue-number-input').value;
        
        const response = await fetch(`/thesis_prototype_2/api/queue/track.php?q=${queueNumber}`);
        const data = await response.json();
        
        if (data.success) {
            this.showTrackingInfo(data.ticket);
        } else {
            QODSS.showNotification(data.error || 'Queue number not found', 'danger');
        }
    },
    
    showTrackingInfo(ticket) {
        const container = document.getElementById('tracking-result');
        if (!container) return;
        
        const statusBadge = {
            'waiting': 'badge-info',
            'serving': 'badge-success',
            'completed': 'badge-gray',
            'skipped': 'badge-warning'
        };
        
        container.innerHTML = `
            <div class="card">
                <div class="card-body">
                    <div class="text-center mb-4">
                        <div class="queue-number-large">${ticket.queue_number}</div>
                        <span class="badge ${statusBadge[ticket.status] || 'badge-gray'}">${ticket.status.toUpperCase()}</span>
                    </div>
                    <div class="ticket-info">
                        <div class="ticket-info-row">
                            <span class="ticket-info-label">Name</span>
                            <span class="ticket-info-value">${ticket.full_name}</span>
                        </div>
                        <div class="ticket-info-row">
                            <span class="ticket-info-label">Transaction</span>
                            <span class="ticket-info-value">${ticket.type_name}</span>
                        </div>
                        ${ticket.status === 'waiting' ? `
                        <div class="ticket-info-row">
                            <span class="ticket-info-label">Position</span>
                            <span class="ticket-info-value">#${ticket.position}</span>
                        </div>
                        ` : ''}
                        ${ticket.status === 'serving' ? `
                        <div class="ticket-info-row">
                            <span class="ticket-info-label">Window</span>
                            <span class="ticket-info-value">Window ${ticket.window_number}</span>
                        </div>
                        ` : ''}
                    </div>
                </div>
            </div>
        `;
    }
};

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', () => {
    QODSS.init();
    
    if (document.getElementById('admin-dashboard')) {
        QueueModule.init();
    }
    
    if (document.getElementById('public-display')) {
        DisplayModule.init();
    }
    
    if (document.getElementById('queue-registration-form') || document.getElementById('track-queue-form')) {
        RegistrationModule.init();
    }
});
