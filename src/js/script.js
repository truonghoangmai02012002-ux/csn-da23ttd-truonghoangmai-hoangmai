function handleLogin(event) {
    event.preventDefault();
    
    const email = document.getElementById('loginEmail').value;
    const password = document.getElementById('loginPassword').value;
    
    // Gửi dữ liệu đến PHP
    const formData = new FormData();
    formData.append('email', email);
    formData.append('password', password);
    
    fetch('../php/login.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message + '\nChào mừng: ' + data.data.name);
            // Chuyển đến trang dashboard hoặc trang chủ
            window.location.href = 'dashboard.html';
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        alert('Có lỗi xảy ra. Vui lòng thử lại!');
        console.error('Error:', error);
    });
}

function handleRegister(event) {
    event.preventDefault();
    
    const name = document.getElementById('registerName').value;
    const farmName = document.getElementById('registerFarmName').value;
    const email = document.getElementById('registerEmail').value;
    const password = document.getElementById('registerPassword').value;
    const confirmPassword = document.getElementById('registerConfirmPassword').value;
    
    // Kiểm tra mật khẩu khớp
    if (password !== confirmPassword) {
        alert('Mật khẩu xác nhận không khớp!');
        return;
    }
    
    // Kiểm tra độ dài mật khẩu
    if (password.length < 6) {
        alert('Mật khẩu phải có ít nhất 6 ký tự!');
        return;
    }
    
    // Gửi dữ liệu đến PHP
    const formData = new FormData();
    formData.append('name', name);
    formData.append('farm_name', farmName);
    formData.append('email', email);
    formData.append('password', password);
    formData.append('confirm_password', confirmPassword);
    
    fetch('../php/register.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            // Chuyển về trang đăng nhập
            window.location.href = 'login.html';
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        alert('Có lỗi xảy ra. Vui lòng thử lại!');
        console.error('Error:', error);
    });
}

// Hàm đăng xuất
function handleLogout() {
    if (confirm('Bạn có chắc muốn đăng xuất?')) {
        fetch('../php/logout.php', {
            method: 'POST'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                window.location.href = 'login.html';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            // Vẫn chuyển về trang login nếu có lỗi
            window.location.href = 'login.html';
        });
    }
}

// Kiểm tra authentication khi load trang (TẮT)
function checkAuth() {
    // Tắt kiểm tra đăng nhập - có thể vào trang tự do
    console.log('Auth check disabled - Demo mode');
}

// Chạy kiểm tra auth khi trang load (TẮT)
// document.addEventListener('DOMContentLoaded', checkAuth);
