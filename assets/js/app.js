/**
 * Fashion Connect - Main Application JavaScript
 * Handles all API connections and frontend interactions
 */

// API Base URL - dynamically calculated based on current page location
const API_BASE = (function() {
    const path = window.location.pathname;
    
    // Debug logging
    console.log('=== API_BASE CALCULATION ===');
    console.log('Current path:', path);
    
    // Simple approach: just use /fashion_connect/routes/index.php
    // This works for all pages in the project
    const apiPath = '/fashion_connect/routes/index.php';
    console.log('API Base URL:', apiPath);
    return apiPath;
})();

// Utility Functions
const Utils = {
    // Get stored user data
    getUser() {
        const user = localStorage.getItem('user');
        return user ? JSON.parse(user) : null;
    },

    // Store user data
    setUser(user) {
        localStorage.setItem('user', JSON.stringify(user));
    },

    // Clear user data
    clearUser() {
        localStorage.removeItem('user');
    },

    // Check if user is logged in
    isLoggedIn() {
        return this.getUser() !== null;
    },

    // Get user role
    getUserRole() {
        const user = this.getUser();
        return user ? user.role : null;
    },

    // Show notification
    showNotification(message, type = 'info') {
        // Remove existing notifications with same message to avoid duplicates
        const existing = document.querySelectorAll(`.notification`);
        existing.forEach(n => n.remove());
        
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.textContent = message;
        
        // Add close button for user convenience
        const closeBtn = document.createElement('span');
        closeBtn.innerHTML = '&times;';
        closeBtn.style.cssText = `
            margin-left: 10px;
            cursor: pointer;
            font-weight: bold;
            font-size: 1.2rem;
        `;
        closeBtn.addEventListener('click', () => {
            notification.classList.add('removing');
            setTimeout(() => notification.remove(), 300);
        });
        notification.appendChild(closeBtn);
        
        document.body.appendChild(notification);
        
        // Auto-dismiss after 3 seconds with slide-out animation
        setTimeout(() => {
            if (notification.parentNode) {
                notification.classList.add('removing');
                setTimeout(() => notification.remove(), 300);
            }
        }, 3000);
    },

    // Format date
    formatDate(dateString) {
        const options = { year: 'numeric', month: 'long', day: 'numeric' };
        return new Date(dateString).toLocaleDateString('en-US', options);
    },

    // Format time
    formatTime(timeString) {
        const [hours, minutes] = timeString.split(':');
        const hour = parseInt(hours);
        const ampm = hour >= 12 ? 'PM' : 'AM';
        const hour12 = hour % 12 || 12;
        return `${hour12}:${minutes} ${ampm}`;
    }
};

// API Functions
const API = {
    // Generic fetch wrapper
    async request(endpoint, options = {}) {
        // Construct URL correctly: API_BASE is the path to routes/index.php
        // endpoint is the path after that (e.g., /api/auth/check)
        const url = `${API_BASE}${endpoint}`;
        const defaultOptions = {
            headers: {
                'Content-Type': 'application/json',
            },
            credentials: 'include'
        };

        console.log('=== API REQUEST ===');
        console.log('URL:', url);
        console.log('Options:', options);
        console.log('API_BASE:', API_BASE);
        console.log('Credentials:', options.credentials || defaultOptions.credentials);

        try {
            const response = await fetch(url, { ...defaultOptions, ...options });
            console.log('Response status:', response.status);
            console.log('Response headers:', response.headers);
            
            // Check if response is JSON
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                const text = await response.text();
                console.error('Non-JSON response:', text);
                throw new Error('Server returned non-JSON response. Check if PHP is working correctly.');
            }
            
            const data = await response.json();
            console.log('Response data:', data);
            
            if (!response.ok) {
                throw new Error(data.message || `Request failed with status ${response.status}`);
            }
            
            return data;
        } catch (error) {
            console.error('=== API ERROR ===');
            console.error('Error type:', error.name);
            console.error('Error message:', error.message);
            console.error('Error stack:', error.stack);
            
            // Provide more helpful error messages
            if (error.name === 'TypeError' && error.message.includes('fetch')) {
                throw new Error('Network error: Could not connect to server. Check if XAMPP is running.');
            }
            if (error.message.includes('JSON')) {
                throw new Error('Server error: Invalid response format. Check PHP error logs.');
            }
            
            throw error;
        }
    },

    // Auth endpoints
    async login(email, password, role) {
        return this.request('/api/auth/login', {
            method: 'POST',
            body: JSON.stringify({ email, password, role })
        });
    },

    async register(userData) {
        return this.request('/api/auth/register', {
            method: 'POST',
            body: JSON.stringify(userData)
        });
    },

    async logout() {
        return this.request('/api/auth/logout', { method: 'POST' });
    },

    async checkAuth() {
        return this.request('/api/auth/check');
    },

    // Category endpoints
    async getCategories() {
        return this.request('/api/categories');
    },

    async getCategoryById(id) {
        return this.request(`/api/categories/${id}`);
    },

    async getCategoryDesigners(id) {
        return this.request(`/api/categories/${id}/designers`);
    },

    // Designer endpoints
    async getDesigners(categoryId = null, location = null) {
        let endpoint = '/api/designers';
        const params = new URLSearchParams();
        if (categoryId) params.append('category_id', categoryId);
        if (location) params.append('location', location);
        if (params.toString()) endpoint += `?${params.toString()}`;
        return this.request(endpoint);
    },

    async getDesignerById(id) {
        return this.request(`/api/designers/${id}`);
    },

    async getDesignerProfile() {
        return this.request('/api/designers/profile');
    },

    async getDesignById(id) {
        return this.request(`/api/designs/${id}`);
    },

    async updateDesignerProfile(data) {
        return this.request('/api/designers/profile', {
            method: 'PUT',
            body: JSON.stringify(data)
        });
    },

    async updateDesignerAvailability(data) {
        return this.request('/api/designers/availability', {
            method: 'PUT',
            body: JSON.stringify(data)
        });
    },

    async searchDesigners(keyword) {
        return this.request(`/api/designers/search?keyword=${encodeURIComponent(keyword)}`);
    },

    // Appointment endpoints
    async getAppointments(status = null) {
        let endpoint = '/api/appointments';
        if (status) endpoint += `?status=${status}`;
        return this.request(endpoint);
    },

    async getAppointmentById(id) {
        return this.request(`/api/appointments/${id}`);
    },

    async createAppointment(data) {
        return this.request('/api/appointments', {
            method: 'POST',
            body: JSON.stringify(data)
        });
    },

    async updateAppointmentStatus(id, status) {
        return this.request(`/api/appointments/${id}/status`, {
            method: 'PUT',
            body: JSON.stringify({ status })
        });
    },

    async acceptAppointment(id) {
        return this.request(`/api/appointments/${id}/accept`, { method: 'POST' });
    },

    async rejectAppointment(id) {
        return this.request(`/api/appointments/${id}/reject`, { method: 'POST' });
    },

    async cancelAppointment(id) {
        return this.request(`/api/appointments/${id}/cancel`, { method: 'POST' });
    },

    async completeAppointment(id) {
        return this.request(`/api/appointments/${id}/complete`, { method: 'POST' });
    },

    async getAppointmentStats() {
        return this.request('/api/appointments/stats');
    },

    // Notification endpoints
    async getNotifications(status = null, limit = 50) {
        let endpoint = '/api/notifications';
        const params = new URLSearchParams();
        if (status) params.append('status', status);
        if (limit) params.append('limit', limit);
        if (params.toString()) endpoint += `?${params.toString()}`;
        return this.request(endpoint);
    },

    async getUnreadNotifications(limit = 20) {
        return this.request(`/api/notifications/unread?limit=${limit}`);
    },

    async markNotificationAsRead(id) {
        return this.request(`/api/notifications/${id}/read`, { method: 'POST' });
    },

    async markAllNotificationsAsRead() {
        return this.request('/api/notifications/read-all', { method: 'POST' });
    },

    async deleteNotification(id) {
        return this.request(`/api/notifications/${id}`, { method: 'DELETE' });
    },

    async getNotificationCount() {
        return this.request('/api/notifications/count');
    },

    // Admin endpoints
    async getAdminUsers(role = null, keyword = null) {
        let endpoint = '/api/admin/users';
        const params = new URLSearchParams();
        if (role) params.append('role', role);
        if (keyword) params.append('keyword', keyword);
        if (params.toString()) endpoint += `?${params.toString()}`;
        return this.request(endpoint);
    },

    async getAdminUserById(id) {
        return this.request(`/api/admin/users/${id}`);
    },

    async updateAdminUser(id, data) {
        return this.request(`/api/admin/users/${id}`, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
    },

    async deleteAdminUser(id) {
        return this.request(`/api/admin/users/${id}`, { method: 'DELETE' });
    },

    async getAdminDashboard() {
        return this.request('/api/admin/dashboard');
    },

    async getAdminAppointments(status = null) {
        let endpoint = '/api/admin/appointments';
        if (status) endpoint += `?status=${status}`;
        return this.request(endpoint);
    }
};

// Admin Navbar Initialization
function initAdminNavbar() {
    console.log('Initializing admin navbar...');
    
    // Set active link based on current page
    const currentPath = window.location.pathname;
    const navLinks = document.querySelectorAll('.nav-links a, .sidebar-menu a');
    
    navLinks.forEach(link => {
        const href = link.getAttribute('href');
        if (href) {
            // Check if this link matches the current page
            if (currentPath.includes(href) || 
                (href === 'dashboard.html' && currentPath.includes('dashboard.html')) ||
                (href === 'users.html' && currentPath.includes('users.html')) ||
                (href === 'categories.html' && currentPath.includes('categories.html'))) {
                link.classList.add('active');
            } else {
                link.classList.remove('active');
            }
        }
    });
    
    // Add click handlers for navigation links
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            // Remove active class from all links
            navLinks.forEach(l => l.classList.remove('active'));
            // Add active class to clicked link
            this.classList.add('active');
        });
    });
    
    console.log('Admin navbar initialized successfully');
}

// Page Handlers
const PageHandlers = {
    // Login page
    initLogin() {
        const form = document.getElementById('loginForm');
        if (!form) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const role = document.getElementById('role').value;

            console.log('Attempting login...', { email, role });

            try {
                const result = await API.login(email, password, role);
                console.log('Login result:', result);
                if (result.success) {
                    Utils.setUser(result.user);
                    Utils.showNotification('Login successful!', 'success');
                    
                    // Redirect based on role from API response
                    setTimeout(() => {
                        const userRole = result.user.role;
                        // Get base path from current location
                        const basePath = window.location.pathname.replace(/[^/]*$/, '');
                        console.log('Redirecting to dashboard...', { userRole, basePath });
                        if (userRole === 'admin') {
                            window.location.href = basePath + 'admin/dashboard.html';
                        } else if (userRole === 'designer') {
                            window.location.href = basePath + 'designer/dashboard.html';
                        } else {
                            window.location.href = basePath + 'customer/dashboard.html';
                        }
                    }, 500);
                } else {
                    Utils.showNotification(result.message || 'Login failed', 'error');
                }
            } catch (error) {
                console.error('Login error:', error);
                Utils.showNotification('Login failed: ' + (error.message || 'Please try again.'), 'error');
            }
        });
    },

    // Register page
    initRegister() {
        const form = document.getElementById('registerForm');
        if (!form) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const name = document.getElementById('name').value;
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm-password').value;
            const role = document.getElementById('role').value;
            const phone = document.getElementById('phone').value;

            console.log('Attempting registration...', { name, email, role });

            if (password !== confirmPassword) {
                Utils.showNotification('Passwords do not match', 'error');
                return;
            }

            try {
                const userData = { name, email, password, role };
                if (phone) userData.phone = phone;
                
                // Get selected categories if role is designer
                if (role === 'designer') {
                    const categoriesSelect = document.getElementById('categories');
                    const selectedCategories = Array.from(categoriesSelect.selectedOptions).map(option => option.value);
                    if (selectedCategories.length > 0) {
                        userData.categories = selectedCategories;
                    }
                }
                
                const result = await API.register(userData);
                console.log('Registration result:', result);
                if (result.success) {
                    Utils.setUser(result.user);
                    Utils.showNotification('Registration successful!', 'success');
                    
                    setTimeout(() => {
                        const role = result.user.role;
                        
                        if (role === 'admin') {
                            window.location.href = 'admin/dashboard.html';
                        } else if (role === 'designer') {
                            window.location.href = 'designer/dashboard.html';
                        } else {
                            window.location.href = 'customer/dashboard.html';
                        }
                    }, 1000);
                } else {
                    Utils.showNotification(result.message || 'Registration failed', 'error');
                }
            } catch (error) {
                console.error('Registration error:', error);
                Utils.showNotification('Registration failed: ' + (error.message || 'Please try again.'), 'error');
            }
        });
    },

    // Customer Dashboard
    async initCustomerDashboard() {
        console.log('Initializing customer dashboard...');
        
        if (!Utils.isLoggedIn()) {
            const basePath = window.location.pathname.replace(/[^/]*$/, '');
            window.location.href = basePath + 'login.html';
            return;
        }

        const user = Utils.getUser();
        const titleElement = document.querySelector('.dashboard-title');
        if (titleElement) {
            titleElement.textContent = `Welcome Back, ${user.name}!`;
        }

        // Load stats - don't fail the whole dashboard if this fails
        try {
            console.log('Loading appointment stats...');
            const statsResult = await API.getAppointmentStats();
            console.log('Stats result:', statsResult);
            if (statsResult && statsResult.success) {
                const stats = statsResult.data || statsResult.stats;
                const statNumbers = document.querySelectorAll('.stat-number');
                if (statNumbers.length >= 4 && stats) {
                    statNumbers[0].textContent = stats.total || 0;
                    statNumbers[1].textContent = stats.pending || stats.upcoming || 0;
                    statNumbers[2].textContent = stats.completed || 0;
                }
            }
        } catch (statsError) {
            console.warn('Failed to load appointment stats:', statsError);
        }

        // Load designers count - don't fail the whole dashboard if this fails
        try {
            console.log('Loading designers...');
            const designersResult = await API.getDesigners();
            console.log('Designers result:', designersResult);
            if (designersResult && designersResult.success && designersResult.data) {
                const statNumbers = document.querySelectorAll('.stat-number');
                if (statNumbers.length >= 4) {
                    statNumbers[3].textContent = designersResult.data.length || 0;
                }
            }
        } catch (designersError) {
            console.warn('Failed to load designers:', designersError);
        }

        // Load recent appointments - don't fail the whole dashboard if this fails
        try {
            console.log('Loading appointments...');
            const appointmentsResult = await API.getAppointments();
            console.log('Appointments result:', appointmentsResult);
            const appointmentsContainer = document.querySelector('.card-body');
            if (appointmentsContainer && appointmentsResult && appointmentsResult.appointments && appointmentsResult.appointments.length > 0) {
                appointmentsContainer.innerHTML = appointmentsResult.appointments.slice(0, 3).map(apt => `
                    <div class="appointment-card">
                        <div class="appointment-info">
                            <h4>${apt.service_type}</h4>
                            <p>Designer: ${apt.designer_name || 'N/A'} | Date: ${Utils.formatDate(apt.appointment_date)} | Time: ${Utils.formatTime(apt.appointment_time)}</p>
                        </div>
                        <div class="appointment-actions">
                            <span class="badge badge-${apt.status === 'accepted' ? 'success' : apt.status === 'pending' ? 'warning' : apt.status === 'completed' ? 'info' : 'danger'}">${apt.status}</span>
                        </div>
                    </div>
                `).join('');
            } else if (appointmentsContainer) {
                appointmentsContainer.innerHTML = '<p>No appointments found. <a href="booking.html">Book your first appointment!</a></p>';
            }
        } catch (appointmentsError) {
            console.warn('Failed to load appointments:', appointmentsError);
            const appointmentsContainer = document.querySelector('.card-body');
            if (appointmentsContainer) {
                appointmentsContainer.innerHTML = '<p>Unable to load appointments. Please try again later.</p>';
            }
        }
        
        console.log('Customer dashboard initialized successfully');
    },

    // Customer Categories
    async initCustomerCategories() {
        try {
            const result = await API.getCategories();
            if (result.success) {
                const container = document.querySelector('.categories-grid') || document.querySelector('.card-body');
                if (container) {
                    container.innerHTML = result.categories.map(cat => `
                        <div class="category-card">
                            <div class="category-icon">${cat.icon || '👔'}</div>
                            <h3>${cat.category_name}</h3>
                            <p>${cat.description || ''}</p>
                            <a href="designers.html?category=${cat.id}" class="btn btn-primary">View Designers</a>
                        </div>
                    `).join('');
                }
            }
        } catch (error) {
            console.error('Error loading categories:', error);
        }
    },

    // Customer Designers
    async initCustomerDesigners() {
        try {
            const urlParams = new URLSearchParams(window.location.search);
            const categoryId = urlParams.get('category');
            
            const result = await API.getDesigners(categoryId);
            if (result.success) {
                const container = document.querySelector('.designers-grid') || document.querySelector('.card-body');
                if (container) {
                    container.innerHTML = result.designers.map(designer => `
                        <div class="designer-card">
                            <div class="designer-avatar">${designer.name.charAt(0)}</div>
                            <h3>${designer.name}</h3>
                            <p class="designer-specialty">${designer.specialty || 'Fashion Designer'}</p>
                            <p class="designer-location">${designer.location || 'Location not specified'}</p>
                            <div class="designer-rating">⭐ ${designer.rating || '0.00'}</div>
                            ${designer.categories && designer.categories.length > 0 ? `
                                <div class="designer-categories" style="margin: 0.5rem 0;">
                                    ${designer.categories.map(cat => `<span style="background: var(--light-gray); padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem; margin-right: 0.25rem; display: inline-block; margin-bottom: 0.25rem;">${cat.category_name}</span>`).join('')}
                                </div>
                            ` : ''}
                            ${designer.availability && designer.availability.length > 0 ? `
                                <div class="designer-availability" style="margin: 0.5rem 0; font-size: 0.85rem; color: var(--dark-gray);">
                                    <strong>Available:</strong> ${designer.availability.filter(a => a.is_available).map(a => `${a.day_of_week.charAt(0).toUpperCase() + a.day_of_week.slice(1)} (${a.start_time.substring(0,5)}-${a.end_time.substring(0,5)})`).join(', ') || 'Not specified'}
                                </div>
                            ` : ''}
                            ${designer.designs && designer.designs.length > 0 ? `
                                <div class="designer-designs" style="margin: 0.5rem 0;">
                                    <strong style="font-size: 0.85rem;">Portfolio:</strong>
                                    <div style="display: flex; gap: 0.5rem; margin-top: 0.25rem; overflow-x: auto;">
                                        ${designer.designs.slice(0, 3).map(design => `
                                            <div style="min-width: 80px; height: 80px; background: var(--light-gray); border-radius: 4px; display: flex; flex-direction: column; align-items: center; justify-content: center; font-size: 0.7rem; text-align: center; padding: 0.25rem; cursor: pointer;" onclick="viewDesign(${design.id})">
                                                ${design.image_path ? `<img src="../${design.image_path}" style="max-width: 100%; max-height: 60px; border-radius: 4px;">` : `<div style="font-size: 1.5rem;">👗</div>`}
                                                <div style="font-size: 0.65rem; margin-top: 0.25rem; color: var(--dark-gray);">${design.title || 'Design'}</div>
                                            </div>
                                        `).join('')}
                                        ${designer.designs.length > 3 ? `<div style="min-width: 80px; height: 80px; background: var(--light-gray); border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 0.7rem; cursor: pointer;" onclick="viewDesignerDesigns(${designer.id})">+${designer.designs.length - 3} more</div>` : ''}
                                    </div>
                                </div>
                            ` : ''}
                            ${designer.designs && designer.designs.length > 0 ? `
                                <div class="designer-prices" style="margin: 0.5rem 0; font-size: 0.85rem; color: var(--dark-gray);">
                                    <strong>Price Range:</strong> ${Math.min(...designer.designs.filter(d => d.price).map(d => d.price)) || '0'} - ${Math.max(...designer.designs.filter(d => d.price).map(d => d.price)) || '0'}
                                </div>
                            ` : ''}
                            <a href="booking.html?designer=${designer.id}" class="btn btn-primary" style="margin-top: 0.5rem;">Book Appointment</a>
                        </div>
                    `).join('');
                }
            }
        } catch (error) {
            console.error('Error loading designers:', error);
        }
    },

    // Customer Booking
    async initCustomerBooking() {
        const form = document.querySelector('form');
        if (!form) return;

        // Load designers dropdown
        try {
            const designersResult = await API.getDesigners();
            if (designersResult.success && designersResult.data) {
                const designerSelect = document.getElementById('designer');
                if (designerSelect) {
                    designersResult.data.forEach(designer => {
                        const option = document.createElement('option');
                        option.value = designer.id;
                        option.textContent = designer.name;
                        designerSelect.appendChild(option);
                    });
                    
                    // Load designs when designer is selected
                    designerSelect.addEventListener('change', async function() {
                        const designSelect = document.getElementById('design');
                        const designsGroup = document.getElementById('designsGroup');
                        
                        // Clear existing options
                        designSelect.innerHTML = '<option value="">Choose a design</option>';
                        
                        if (this.value) {
                            // Find selected designer and load their designs
                            const selectedDesigner = designersResult.data.find(d => d.id == this.value);
                            if (selectedDesigner && selectedDesigner.designs && selectedDesigner.designs.length > 0) {
                                selectedDesigner.designs.forEach(design => {
                                    const option = document.createElement('option');
                                    option.value = design.id;
                                    option.textContent = `${design.title} - ${design.price || '0'}`;
                                    designSelect.appendChild(option);
                                });
                                designsGroup.style.display = 'block';
                            } else {
                                designsGroup.style.display = 'none';
                            }
                        } else {
                            designsGroup.style.display = 'none';
                        }
                    });
                }
            }
        } catch (error) {
            console.error('Error loading designers:', error);
        }

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const designerId = document.getElementById('designer').value;
            const designId = document.getElementById('design')?.value || null;
            const serviceType = document.getElementById('service-type')?.value || document.getElementById('service_type')?.value;
            const appointmentDate = document.getElementById('appointment-date')?.value || document.getElementById('appointment_date')?.value;
            const appointmentTime = document.getElementById('appointment-time')?.value || document.getElementById('appointment_time')?.value;
            const notes = document.getElementById('notes')?.value || '';

            try {
                const appointmentData = {
                    designer_id: designerId,
                    service_type: serviceType,
                    appointment_date: appointmentDate,
                    appointment_time: appointmentTime,
                    notes: notes
                };
                
                // Add design_id if selected
                if (designId) {
                    appointmentData.design_id = designId;
                }
                
                const result = await API.createAppointment(appointmentData);

                if (result.success) {
                    Utils.showNotification('Appointment booked successfully!', 'success');
                    setTimeout(() => {
                        window.location.href = 'appointments.html';
                    }, 1000);
                } else {
                    Utils.showNotification(result.message || 'Booking failed', 'error');
                }
            } catch (error) {
                Utils.showNotification('Booking failed. Please try again.', 'error');
            }
        });
    },

    // Customer Appointments
    async initCustomerAppointments() {
        try {
            const result = await API.getAppointments();
            if (result.success) {
                const container = document.querySelector('.appointments-list') || document.querySelector('.card-body');
                if (container) {
                    // Check if appointments array exists
                    if (!result.appointments || result.appointments.length === 0) {
                        container.innerHTML = '<p>No appointments found.</p>';
                    } else {
                        container.innerHTML = result.appointments.map(apt => `
                            <div class="appointment-card">
                                <div class="appointment-info">
                                    <h4>${apt.service_type}</h4>
                                    <p>Designer: ${apt.designer_name || 'N/A'} | Date: ${Utils.formatDate(apt.appointment_date)} | Time: ${Utils.formatTime(apt.appointment_time)}</p>
                                    ${apt.notes ? `<p>Notes: ${apt.notes}</p>` : ''}
                                </div>
                                <div class="appointment-actions">
                                    <span class="badge badge-${apt.status === 'accepted' ? 'success' : apt.status === 'pending' ? 'warning' : apt.status === 'completed' ? 'info' : 'danger'}">${apt.status}</span>
                                    ${apt.status === 'pending' ? `<button class="btn btn-danger" onclick="cancelAppointment(${apt.id})">Cancel</button>` : ''}
                                </div>
                            </div>
                        `).join('');
                    }
                }
            }
        } catch (error) {
            console.error('Error loading appointments:', error);
        }
    },

    // Designer Dashboard
    async initDesignerDashboard() {
        console.log('Initializing designer dashboard...');
        
        if (!Utils.isLoggedIn()) {
            const basePath = window.location.pathname.replace(/[^/]*$/, '');
            window.location.href = basePath + 'login.html';
            return;
        }

        const user = Utils.getUser();
        const titleElement = document.querySelector('.dashboard-title');
        if (titleElement) {
            titleElement.textContent = `Welcome Back, ${user.name}!`;
        }

        try {
            // Load stats
            console.log('Loading appointment stats...');
            const statsResult = await API.getAppointmentStats();
            console.log('Stats result:', statsResult);
            if (statsResult && statsResult.success) {
                const stats = statsResult.data || statsResult.stats;
                const statNumbers = document.querySelectorAll('.stat-number');
                if (statNumbers.length >= 4 && stats) {
                    statNumbers[0].textContent = stats.total || 0;
                    statNumbers[1].textContent = stats.pending || 0;
                    statNumbers[2].textContent = stats.accepted || 0;
                    statNumbers[3].textContent = stats.completed || 0;
                }
            }

            // Load pending requests
            console.log('Loading pending requests...');
            const pendingResult = await API.getAppointments('pending');
            console.log('Pending result:', pendingResult);
            if (pendingResult && pendingResult.success) {
                const pendingContainer = document.querySelector('.card-body');
                const appointments = pendingResult.data || pendingResult.appointments;
                if (pendingContainer && appointments && appointments.length > 0) {
                    pendingContainer.innerHTML = appointments.map(apt => `
                        <div class="appointment-card">
                            <div class="appointment-info">
                                <h4>${apt.service_type}</h4>
                                <p>Customer: ${apt.customer_name || 'N/A'} | Date: ${Utils.formatDate(apt.appointment_date)} | Time: ${Utils.formatTime(apt.appointment_time)}</p>
                            </div>
                            <div class="appointment-actions">
                                <button class="btn btn-success" onclick="acceptAppointment(${apt.id})">Accept</button>
                                <button class="btn btn-danger" onclick="rejectAppointment(${apt.id})">Decline</button>
                            </div>
                        </div>
                    `).join('');
                }
            }

            // Load upcoming appointments
            console.log('Loading upcoming appointments...');
            const upcomingResult = await API.getAppointments('accepted');
            console.log('Upcoming result:', upcomingResult);
            if (upcomingResult && upcomingResult.success) {
                const upcomingContainer = document.querySelectorAll('.card-body')[1];
                const appointments = upcomingResult.data || upcomingResult.appointments;
                if (upcomingContainer && appointments && appointments.length > 0) {
                    upcomingContainer.innerHTML = appointments.map(apt => `
                        <div class="appointment-card">
                            <div class="appointment-info">
                                <h4>${apt.service_type}</h4>
                                <p>Customer: ${apt.customer_name || 'N/A'} | Date: ${Utils.formatDate(apt.appointment_date)} | Time: ${Utils.formatTime(apt.appointment_time)}</p>
                            </div>
                            <div class="appointment-actions">
                                <span class="badge badge-success">Confirmed</span>
                            </div>
                        </div>
                    `).join('');
                }
            }
            
            console.log('Designer dashboard initialized successfully');
        } catch (error) {
            console.error('Error loading dashboard:', error);
            Utils.showNotification('Error loading dashboard data. Please refresh the page.', 'error');
        }
    },

    // Designer Requests
    async initDesignerRequests() {
        try {
            const result = await API.getAppointments();
            if (result.success) {
                const container = document.querySelector('.requests-list') || document.querySelector('.card-body');
                if (container) {
                    container.innerHTML = result.appointments.map(apt => `
                        <div class="appointment-card">
                            <div class="appointment-info">
                                <h4>${apt.service_type}</h4>
                                <p>Customer: ${apt.customer_name || 'N/A'} | Date: ${Utils.formatDate(apt.appointment_date)} | Time: ${Utils.formatTime(apt.appointment_time)}</p>
                                ${apt.notes ? `<p>Notes: ${apt.notes}</p>` : ''}
                            </div>
                            <div class="appointment-actions">
                                <span class="badge badge-${apt.status === 'accepted' ? 'success' : apt.status === 'pending' ? 'warning' : apt.status === 'completed' ? 'info' : 'danger'}">${apt.status}</span>
                                ${apt.status === 'pending' ? `
                                    <button class="btn btn-success" onclick="acceptAppointment(${apt.id})">Accept</button>
                                    <button class="btn btn-danger" onclick="rejectAppointment(${apt.id})">Decline</button>
                                ` : ''}
                                ${apt.status === 'accepted' ? `
                                    <button class="btn btn-primary" onclick="completeAppointment(${apt.id})">Mark Complete</button>
                                ` : ''}
                            </div>
                        </div>
                    `).join('');
                }
            }
        } catch (error) {
            console.error('Error loading requests:', error);
        }
    },

    // Designer Availability
    async initDesignerAvailability() {
        const form = document.querySelector('form');
        if (!form) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const availability = [];
            const days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
            
            days.forEach(day => {
                const isAvailable = document.getElementById(`${day}-available`)?.checked || false;
                const startTime = document.getElementById(`${day}-start`)?.value || '09:00';
                const endTime = document.getElementById(`${day}-end`)?.value || '18:00';
                
                availability.push({
                    day_of_week: day,
                    start_time: startTime,
                    end_time: endTime,
                    is_available: isAvailable
                });
            });

            try {
                const result = await API.updateDesignerAvailability({ availability });
                if (result.success) {
                    Utils.showNotification('Availability updated successfully!', 'success');
                } else {
                    Utils.showNotification(result.message || 'Update failed', 'error');
                }
            } catch (error) {
                Utils.showNotification('Update failed. Please try again.', 'error');
            }
        });
    },

    // Designer Profile
    async initDesignerProfile() {
        const form = document.querySelector('form');
        if (!form) return;

        // Load current profile
        try {
            const result = await API.getDesignerProfile();
            if (result.success && result.designer) {
                const designer = result.designer;
                document.getElementById('name')?.setAttribute('value', designer.name || '');
                document.getElementById('email')?.setAttribute('value', designer.email || '');
                document.getElementById('phone')?.setAttribute('value', designer.phone || '');
                document.getElementById('location')?.setAttribute('value', designer.location || '');
                document.getElementById('bio').value = designer.bio || '';
                document.getElementById('specialty')?.setAttribute('value', designer.specialty || '');
            }
        } catch (error) {
            console.error('Error loading profile:', error);
        }

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const data = {
                name: document.getElementById('name')?.value,
                phone: document.getElementById('phone')?.value,
                location: document.getElementById('location')?.value,
                bio: document.getElementById('bio')?.value,
                specialty: document.getElementById('specialty')?.value
            };

            try {
                const result = await API.updateDesignerProfile(data);
                if (result.success) {
                    Utils.showNotification('Profile updated successfully!', 'success');
                } else {
                    Utils.showNotification(result.message || 'Update failed', 'error');
                }
            } catch (error) {
                Utils.showNotification('Update failed. Please try again.', 'error');
            }
        });
    },

    // Admin Dashboard
    async initAdminDashboard() {
        console.log('Initializing admin dashboard...');
        
        if (!Utils.isLoggedIn() || Utils.getUserRole() !== 'admin') {
            const basePath = window.location.pathname.replace(/[^/]*$/, '');
            window.location.href = basePath + 'login.html';
            return;
        }

        // Initialize navbar for admin pages
        initAdminNavbar();

        try {
            console.log('Loading admin dashboard data...');
            const result = await API.getAdminDashboard();
            console.log('Admin dashboard result:', result);
            
            if (result.success) {
                // Update statistics
                const stats = result.stats;
                const totalUsersEl = document.getElementById('total-users');
                const totalDesignersEl = document.getElementById('total-designers');
                const totalCustomersEl = document.getElementById('total-customers');
                const totalAppointmentsEl = document.getElementById('total-appointments');
                
                if (totalUsersEl) totalUsersEl.textContent = stats.total_users || 0;
                if (totalDesignersEl) totalDesignersEl.textContent = stats.total_designers || 0;
                if (totalCustomersEl) totalCustomersEl.textContent = stats.total_customers || 0;
                if (totalAppointmentsEl) totalAppointmentsEl.textContent = stats.total_appointments || 0;
                
                // Render recent users
                const recentUsersContainer = document.getElementById('recent-users-container');
                if (recentUsersContainer) {
                    if (result.recent_users && result.recent_users.length > 0) {
                        recentUsersContainer.innerHTML = `
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Created</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${result.recent_users.map(user => `
                                        <tr>
                                            <td>${user.name}</td>
                                            <td>${user.email}</td>
                                            <td><span class="badge badge-${user.role === 'admin' ? 'danger' : user.role === 'designer' ? 'primary' : 'secondary'}">${user.role}</span></td>
                                            <td>${Utils.formatDate(user.created_at)}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        `;
                    } else {
                        recentUsersContainer.innerHTML = '<p class="text-muted">No recent users found.</p>';
                    }
                }
                
                // Render recent appointments
                const recentAppointmentsContainer = document.getElementById('recent-appointments-container');
                if (recentAppointmentsContainer) {
                    if (result.recent_appointments && result.recent_appointments.length > 0) {
                        recentAppointmentsContainer.innerHTML = `
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Customer</th>
                                        <th>Designer</th>
                                        <th>Date & Time</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${result.recent_appointments.map(apt => `
                                        <tr>
                                            <td>${apt.customer_name}</td>
                                            <td>${apt.designer_name}</td>
                                            <td>${Utils.formatDate(apt.appointment_date)} ${Utils.formatTime(apt.appointment_time)}</td>
                                            <td><span class="badge badge-${apt.status === 'accepted' ? 'success' : apt.status === 'pending' ? 'warning' : apt.status === 'completed' ? 'info' : apt.status === 'rejected' ? 'danger' : 'secondary'}">${apt.status}</span></td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        `;
                    } else {
                        recentAppointmentsContainer.innerHTML = '<p class="text-muted">No recent appointments found.</p>';
                    }
                }
            } else {
                Utils.showNotification(result.message || 'Failed to load dashboard data', 'error');
            }
            
            console.log('Admin dashboard initialized successfully');
        } catch (error) {
            console.error('Error loading dashboard:', error);
            Utils.showNotification('Error loading dashboard data. Please refresh the page.', 'error');
            
            // Show error state in containers
            const recentUsersContainer = document.getElementById('recent-users-container');
            const recentAppointmentsContainer = document.getElementById('recent-appointments-container');
            
            if (recentUsersContainer) {
                recentUsersContainer.innerHTML = '<p class="text-danger">Error loading recent users. Please refresh the page.</p>';
            }
            if (recentAppointmentsContainer) {
                recentAppointmentsContainer.innerHTML = '<p class="text-danger">Error loading recent appointments. Please refresh the page.</p>';
            }
        }
    },

    // Admin Users
    async initAdminUsers() {
        // Initialize navbar for admin pages
        initAdminNavbar();
        
        try {
            const result = await API.getAdminUsers();
            if (result.success) {
                const container = document.querySelector('.users-list') || document.querySelector('.card-body');
                if (container) {
                    container.innerHTML = result.users.map(user => `
                        <div class="user-card">
                            <div class="user-info">
                                <h4>${user.name}</h4>
                                <p>Email: ${user.email} | Role: ${user.role} | Phone: ${user.phone || 'N/A'}</p>
                            </div>
                            <div class="user-actions">
                                <button class="btn btn-primary" onclick="editUser(${user.id})">Edit</button>
                                <button class="btn btn-danger" onclick="deleteUser(${user.id})">Delete</button>
                            </div>
                        </div>
                    `).join('');
                }
            }
        } catch (error) {
            console.error('Error loading users:', error);
        }
    },

    // Admin Categories
    async initAdminCategories() {
        console.log('Initializing admin categories page...');
        
        if (!Utils.isLoggedIn() || Utils.getUserRole() !== 'admin') {
            const basePath = window.location.pathname.replace(/[^/]*$/, '');
            window.location.href = basePath + 'login.html';
            return;
        }

        // Initialize navbar for admin pages
        initAdminNavbar();
        
        console.log('Admin categories page initialized successfully');
    }
};

// Global action functions
async function viewDesign(designId) {
    try {
        const result = await API.getDesignById(designId);
        if (result.success) {
            const design = result.design;
            // Show design details in a modal or alert
            alert(`Design: ${design.title}\nDescription: ${design.description || 'No description'}\nPrice: ${design.price || '0'}\nCategory: ${design.category_name || 'Uncategorized'}`);
        }
    } catch (error) {
        console.error('Error loading design:', error);
    }
}

async function viewDesignerDesigns(designerId) {
    try {
        const result = await API.getDesignerById(designerId);
        if (result.success) {
            const designer = result.designer;
            const designs = designer.designs || [];
            if (designs.length > 0) {
                const designsList = designs.map(d => `- ${d.title}: ${d.price || '0'}`).join('\n');
                alert(`Designer: ${designer.name}\n\nDesigns:\n${designsList}`);
            } else {
                alert(`Designer: ${designer.name}\n\nNo designs available yet.`);
            }
        }
    } catch (error) {
        console.error('Error loading designer designs:', error);
    }
}

async function cancelAppointment(id) {
    if (confirm('Are you sure you want to cancel this appointment?')) {
        try {
            const result = await API.cancelAppointment(id);
            if (result.success) {
                Utils.showNotification('Appointment cancelled', 'success');
                location.reload();
            } else {
                Utils.showNotification(result.message || 'Cancellation failed', 'error');
            }
        } catch (error) {
            Utils.showNotification('Cancellation failed', 'error');
        }
    }
}

async function acceptAppointment(id) {
    try {
        const result = await API.acceptAppointment(id);
        if (result.success) {
            Utils.showNotification('Appointment accepted', 'success');
            location.reload();
        } else {
            Utils.showNotification(result.message || 'Accept failed', 'error');
        }
    } catch (error) {
        Utils.showNotification('Accept failed', 'error');
    }
}

async function rejectAppointment(id) {
    if (confirm('Are you sure you want to reject this appointment?')) {
        try {
            const result = await API.rejectAppointment(id);
            if (result.success) {
                Utils.showNotification('Appointment rejected', 'success');
                location.reload();
            } else {
                Utils.showNotification(result.message || 'Reject failed', 'error');
            }
        } catch (error) {
            Utils.showNotification('Reject failed', 'error');
        }
    }
}

async function completeAppointment(id) {
    try {
        const result = await API.completeAppointment(id);
        if (result.success) {
            Utils.showNotification('Appointment marked as complete', 'success');
            location.reload();
        } else {
            Utils.showNotification(result.message || 'Complete failed', 'error');
        }
    } catch (error) {
        Utils.showNotification('Complete failed', 'error');
    }
}

async function editUser(id) {
    // Implement edit user modal or redirect
    alert('Edit user functionality - implement as needed');
}

async function deleteUser(id) {
    if (confirm('Are you sure you want to delete this user?')) {
        try {
            const result = await API.deleteAdminUser(id);
            if (result.success) {
                Utils.showNotification('User deleted', 'success');
                location.reload();
            } else {
                Utils.showNotification(result.message || 'Delete failed', 'error');
            }
        } catch (error) {
            Utils.showNotification('Delete failed', 'error');
        }
    }
}

// Logout handler
async function logout() {
    try {
        await API.logout();
        Utils.clearUser();
        // Calculate correct path to login.html from any directory
        const currentPath = window.location.pathname;
        // Find the project root (fashion_connect) and navigate to login.html
        const projectRoot = currentPath.substring(0, currentPath.indexOf('/fashion_connect/') + '/fashion_connect/'.length);
        window.location.href = projectRoot + 'login.html';
    } catch (error) {
        console.error('Logout error:', error);
        Utils.clearUser();
        // Calculate correct path to login.html from any directory
        const currentPath = window.location.pathname;
        // Find the project root (fashion_connect) and navigate to login.html
        const projectRoot = currentPath.substring(0, currentPath.indexOf('/fashion_connect/') + '/fashion_connect/'.length);
        window.location.href = projectRoot + 'login.html';
    }
}

// Test API connectivity
async function testAPIConnectivity() {
    console.log('=== TESTING API CONNECTIVITY ===');
    console.log('API_BASE:', API_BASE);
    console.log('API_BASE type:', typeof API_BASE);
    console.log('API_BASE length:', API_BASE.length);
    console.log('Current URL:', window.location.href);
    console.log('Current path:', window.location.pathname);
    
    const testUrl = API_BASE + '/api/auth/check';
    console.log('Testing URL:', testUrl);
    console.log('Expected URL should be: /fashion_connect/routes/index.php/api/auth/check');
    
    try {
        const response = await fetch(testUrl, {
            method: 'GET',
            credentials: 'include'
        });
        console.log('API connectivity test - Status:', response.status);
        console.log('API connectivity test - Status Text:', response.statusText);
        console.log('API connectivity test - OK:', response.ok);
        
        const data = await response.json();
        console.log('API connectivity test - Data:', data);
        return true;
    } catch (error) {
        console.error('API connectivity test failed:', error);
        console.error('Error name:', error.name);
        console.error('Error message:', error.message);
        console.error('Error stack:', error.stack);
        return false;
    }
}

// Global error handler for unhandled promise rejections
window.addEventListener('unhandledrejection', (event) => {
    console.error('Unhandled promise rejection:', event.reason);
    Utils.showNotification('An error occurred. Please check the console for details.', 'error');
});

// Global error handler for JavaScript errors
window.addEventListener('error', (event) => {
    console.error('Global error:', event.error);
    // Only show notification if it's not a network error (those are handled elsewhere)
    if (event.error && !event.error.message.includes('fetch')) {
        Utils.showNotification('An error occurred. Please check the console for details.', 'error');
    }
});

// Initialize page based on current URL
document.addEventListener('DOMContentLoaded', async () => {
    const path = window.location.pathname;
    
    console.log('=== PAGE INITIALIZATION ===');
    console.log('Current path:', path);
    
    // Test API connectivity first
    const apiConnected = await testAPIConnectivity();
    if (!apiConnected) {
        console.warn('API connectivity test failed - some features may not work');
        Utils.showNotification('Warning: Could not connect to server. Some features may not work.', 'error');
    }
    
    try {
        if (path.includes('login.html')) {
            PageHandlers.initLogin();
        } else if (path.includes('register.html')) {
            PageHandlers.initRegister();
        } else if (path.includes('customer/dashboard.html')) {
            await PageHandlers.initCustomerDashboard();
        } else if (path.includes('customer/categories.html')) {
            await PageHandlers.initCustomerCategories();
        } else if (path.includes('customer/designers.html')) {
            await PageHandlers.initCustomerDesigners();
        } else if (path.includes('customer/booking.html')) {
            await PageHandlers.initCustomerBooking();
        } else if (path.includes('customer/appointments.html')) {
            await PageHandlers.initCustomerAppointments();
        } else if (path.includes('designer/dashboard.html')) {
            await PageHandlers.initDesignerDashboard();
        } else if (path.includes('designer/requests.html')) {
            await PageHandlers.initDesignerRequests();
        } else if (path.includes('designer/availability.html')) {
            await PageHandlers.initDesignerAvailability();
        } else if (path.includes('designer/profile.html')) {
            await PageHandlers.initDesignerProfile();
        } else if (path.includes('admin/dashboard.html')) {
            await PageHandlers.initAdminDashboard();
        } else if (path.includes('admin/users.html')) {
            await PageHandlers.initAdminUsers();
        } else if (path.includes('admin/categories.html')) {
            await PageHandlers.initAdminCategories();
        }
    } catch (error) {
        console.error('Page initialization error:', error);
        Utils.showNotification('Error initializing page. Please refresh and try again.', 'error');
    }

    // Add logout handler to all logout links
    document.querySelectorAll('a[href*="login.html"]').forEach(link => {
        if (link.textContent.toLowerCase().includes('logout')) {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                logout();
            });
        }
    });
    
    // Initialize password toggle functionality for all password fields
    initPasswordToggles();
    
    // Initialize sidebar toggle for small screens
    initSidebarToggle();
});

// Sidebar Toggle Functionality
function initSidebarToggle() {
    const sidebar = document.querySelector('.sidebar');
    if (!sidebar) return;
    
    // Check if toggle already exists
    if (sidebar.dataset.hasToggle) return;
    sidebar.dataset.hasToggle = 'true';
    
    // Create toggle button
    const toggleBtn = document.createElement('button');
    toggleBtn.className = 'sidebar-toggle';
    toggleBtn.setAttribute('aria-label', 'Toggle sidebar menu');
    toggleBtn.setAttribute('aria-expanded', 'false');
    toggleBtn.innerHTML = `
        <span class="bar"></span>
        <span class="bar"></span>
        <span class="bar"></span>
    `;
    
    // Create sidebar container wrapper
    const sidebarContainer = document.createElement('div');
    sidebarContainer.className = 'sidebar-container';
    
    // Get sidebar menu
    const sidebarMenu = sidebar.querySelector('.sidebar-menu');
    if (!sidebarMenu) return;
    
    // Insert container before menu
    sidebarMenu.parentNode.insertBefore(sidebarContainer, sidebarMenu);
    sidebarContainer.appendChild(toggleBtn);
    sidebarContainer.appendChild(sidebarMenu);
    
    // Add click handler
    toggleBtn.addEventListener('click', function() {
        const isActive = toggleBtn.classList.toggle('active');
        sidebarMenu.classList.toggle('active');
        toggleBtn.setAttribute('aria-expanded', isActive.toString());
    });
}

// Password Show/Hide Toggle Functionality
function initPasswordToggles() {
    // Find all password input fields
    const passwordFields = document.querySelectorAll('input[type="password"]');
    
    passwordFields.forEach(field => {
        // Check if toggle already exists for this field
        if (field.dataset.hasToggle) return;
        
        // Create wrapper for positioning
        const wrapper = document.createElement('div');
        wrapper.className = 'password-input-wrapper';
        
        // Insert wrapper before the field
        field.parentNode.insertBefore(wrapper, field);
        wrapper.appendChild(field);
        
        // Create toggle button with SVG icons
        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.className = 'password-toggle';
        toggleBtn.setAttribute('aria-label', 'Toggle password visibility');
        toggleBtn.setAttribute('aria-pressed', 'false');
        toggleBtn.innerHTML = `
            <svg class="eye-open" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                <circle cx="12" cy="12" r="3"></circle>
            </svg>
            <svg class="eye-closed" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                <line x1="1" y1="1" x2="23" y2="23"></line>
            </svg>
        `;
        
        // Add click handler
        toggleBtn.addEventListener('click', function() {
            if (field.type === 'password') {
                field.type = 'text';
                toggleBtn.querySelector('.eye-open').style.display = 'none';
                toggleBtn.querySelector('.eye-closed').style.display = 'block';
                toggleBtn.setAttribute('aria-pressed', 'true');
            } else {
                field.type = 'password';
                toggleBtn.querySelector('.eye-open').style.display = 'block';
                toggleBtn.querySelector('.eye-closed').style.display = 'none';
                toggleBtn.setAttribute('aria-pressed', 'false');
            }
        });
        
        wrapper.appendChild(toggleBtn);
        field.dataset.hasToggle = 'true';
    });
}
