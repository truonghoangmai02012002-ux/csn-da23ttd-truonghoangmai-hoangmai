// Modal Management JavaScript
// Quản lý tất cả modal trong hệ thống

// Hàm đóng modal chung
function closeModal(modalId = null) {
    if (modalId) {
        // Đóng modal cụ thể
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto'; // Cho phép scroll lại
        }
    } else {
        // Đóng tất cả modal đang mở
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            modal.style.display = 'none';
        });
        document.body.style.overflow = 'auto';
    }
}

// Hàm mở modal
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden'; // Ngăn scroll background
        
        // Focus vào input đầu tiên nếu có
        const firstInput = modal.querySelector('input, select, textarea');
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 100);
        }
    }
}

// Đóng modal khi click bên ngoài
document.addEventListener('click', function(event) {
    if (event.target.classList.contains('modal')) {
        closeModal();
    }
});

// Đóng modal khi nhấn ESC
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeModal();
    }
});

// Ngăn modal đóng khi click vào nội dung modal
document.addEventListener('click', function(event) {
    if (event.target.closest('.modal-content')) {
        event.stopPropagation();
    }
});

// Hàm hiển thị loading trong modal
function showModalLoading(modalId, message = 'Đang xử lý...') {
    const modal = document.getElementById(modalId);
    if (modal) {
        const content = modal.querySelector('.modal-content');
        if (content) {
            const loading = document.createElement('div');
            loading.className = 'modal-loading';
            loading.innerHTML = `
                <div style="text-align: center; padding: 20px;">
                    <div class="loading"></div>
                    <p style="margin-top: 10px;">${message}</p>
                </div>
            `;
            content.appendChild(loading);
        }
    }
}

// Hàm ẩn loading trong modal
function hideModalLoading(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        const loading = modal.querySelector('.modal-loading');
        if (loading) {
            loading.remove();
        }
    }
}

// Hàm reset form trong modal
function resetModalForm(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        const form = modal.querySelector('form');
        if (form) {
            form.reset();
            
            // Reset các hidden input
            const hiddenInputs = form.querySelectorAll('input[type="hidden"]');
            hiddenInputs.forEach(input => input.value = '');
            
            // Reset validation states
            const inputs = form.querySelectorAll('input, select, textarea');
            inputs.forEach(input => {
                input.classList.remove('error', 'success');
            });
        }
    }
}

// Hàm validate form trong modal
function validateModalForm(modalId) {
    const modal = document.getElementById(modalId);
    if (!modal) return false;
    
    const form = modal.querySelector('form');
    if (!form) return false;
    
    let isValid = true;
    const requiredInputs = form.querySelectorAll('[required]');
    
    requiredInputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('error');
            isValid = false;
        } else {
            input.classList.remove('error');
            input.classList.add('success');
        }
    });
    
    return isValid;
}

// CSS cho validation states
const validationCSS = `
    <style>
        .modal input.error, .modal select.error, .modal textarea.error {
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1) !important;
        }
        
        .modal input.success, .modal select.success, .modal textarea.success {
            border-color: #28a745 !important;
            box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1) !important;
        }
        
        .modal-loading {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }
        
        .modal {
            backdrop-filter: blur(5px);
            animation: fadeIn 0.3s ease;
        }
        
        .modal-content {
            animation: slideUp 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from { 
                opacity: 0;
                transform: translateY(50px);
            }
            to { 
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
`;

// Thêm CSS vào head
document.head.insertAdjacentHTML('beforeend', validationCSS);

console.log('Modal management system loaded successfully!');