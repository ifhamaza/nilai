// admin-dashboard.js

// Global variables
let dashboardData = {};

// Initialize dashboard
document.addEventListener('DOMContentLoaded', function() {
    loadDashboardData();
    setupEventListeners();
});

// Setup event listeners
function setupEventListeners() {
    // Logout button
    document.getElementById('logout-btn').addEventListener('click', handleLogout);
    
    // Refresh data every 5 minutes
    setInterval(loadDashboardData, 300000);
}

// Load dashboard data
async function loadDashboardData() {
    showLoading(true);
    
    try {
        const response = await fetch('api/dashboard-stats.php', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
            }
        });
        
        if (!response.ok) {
            throw new Error('Failed to fetch dashboard data');
        }
        
        const data = await response.json();
        
        if (data.success) {
            dashboardData = data.data;
            updateDashboardUI();
        } else {
            throw new Error(data.error || 'Unknown error');
        }
        
    } catch (error) {
        console.error('Error loading dashboard data:', error);
        showError('Gagal memuat data dashboard: ' + error.message);
    } finally {
        showLoading(false);
    }
}

// Update dashboard UI with data
function updateDashboardUI() {
    // Update statistics cards
    document.getElementById('total-students').textContent = dashboardData.total_students || 0;
    document.getElementById('total-subjects').textContent = dashboardData.total_subjects || 0;
    document.getElementById('total-teachers').textContent = dashboardData.total_teachers || 0;
    document.getElementById('total-classes').textContent = dashboardData.total_classes || 0;
    
    // Update homeroom teachers
    updateHomeroomTeachers();
    
    // Update recent students
    updateRecentStudents();
}

// Update homeroom teachers section
function updateHomeroomTeachers() {
    const container = document.getElementById('homeroom-teachers');
    container.innerHTML = '';
    
    if (dashboardData.classes && dashboardData.classes.length > 0) {
        dashboardData.classes.forEach(classData => {
            const teacherCard = createTeacherCard(classData);
            container.appendChild(teacherCard);
        });
    } else {
        container.innerHTML = '<p class="no-data">Tidak ada data wali kelas</p>';
    }
}

// Create teacher card element
function createTeacherCard(classData) {
    const card = document.createElement('div');
    card.className = 'teacher-card';
    
    card.innerHTML = `
        <div class="teacher-avatar">
            <i class="fas fa-user-tie"></i>
        </div>
        <div class="teacher-info">
            <h3>${classData.homeroom_teacher}</h3>
            <p>Wali Kelas ${classData.class_name}</p>
            <p class="teacher-email">${classData.teacher_email}</p>
            <p class="student-count">${classData.student_count} siswa</p>
        </div>
    `;
    
    return card;
}

// Update recent students table
function updateRecentStudents() {
    const tbody = document.querySelector('#recent-students-table tbody');
    tbody.innerHTML = '';
    
    if (dashboardData.recent_students && dashboardData.recent_students.length > 0) {
        dashboardData.recent_students.forEach(student => {
            const row = createStudentRow(student);
            tbody.appendChild(row);
        });
    } else {
        tbody.innerHTML = '<tr><td colspan="4" class="no-data">Tidak ada data siswa</td></tr>';
    }
}

// Create student row element
function createStudentRow(student) {
    const row = document.createElement('tr');
    
    row.innerHTML = `
        <td>${student.nis}</td>
        <td>${student.student_name}</td>
        <td>${student.class_name}</td>
        <td>${formatDate(student.created_at)}</td>
    `;
    
    return row;
}

// Handle logout
async function handleLogout() {
    if (confirm('Apakah Anda yakin ingin logout?')) {
        try {
            const response = await fetch('api/logout.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                window.location.href = 'admin-login.html';
            } else {
                showError('Gagal logout: ' + (data.error || 'Unknown error'));
            }
            
        } catch (error) {
            console.error('Error during logout:', error);
            // Force redirect even if API fails
            window.location.href = 'admin-login.html';
        }
    }
}

// Utility functions
function showLoading(show) {
    const overlay = document.getElementById('loading-overlay');
    overlay.style.display = show ? 'flex' : 'none';
}

function showError(message) {
    // Create error notification
    const notification = document.createElement('div');
    notification.className = 'error-notification';
    notification.innerHTML = `
        <i class="fas fa-exclamation-triangle"></i>
        <span>${message}</span>
        <button onclick="this.parentElement.remove()">&times;</button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    });
}

// Add CSS for notifications
const style = document.createElement('style');
style.textContent = `
    .error-notification {
        position: fixed;
        top: 20px;
        right: 20px;
        background: #f8d7da;
        color: #721c24;
        padding: 15px 20px;
        border-radius: 5px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
        gap: 10px;
        z-index: 1000;
        animation: slideIn 0.3s ease;
    }
    
    .error-notification button {
        background: none;
        border: none;
        font-size: 20px;
        cursor: pointer;
        color: #721c24;
    }
    
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
`;
document.head.appendChild(style);
