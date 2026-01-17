function showLogin() {
    document.getElementById('loginForm').classList.add('active');
    document.getElementById('registerForm').classList.remove('active');
    document.querySelectorAll('.toggle-btn')[0].classList.add('active');
    document.querySelectorAll('.toggle-btn')[1].classList.remove('active');
}

function showRegister() {
    document.getElementById('loginForm').classList.remove('active');
    document.getElementById('registerForm').classList.add('active');
    document.querySelectorAll('.toggle-btn')[0].classList.remove('active');
    document.querySelectorAll('.toggle-btn')[1].classList.add('active');
}

// Add particle animation
document.addEventListener('DOMContentLoaded', function() {
    const particles = document.querySelector('.particles');
    
    for (let i = 0; i < 50; i++) {
        const particle = document.createElement('div');
        particle.style.position = 'absolute';
        particle.style.width = Math.random() * 5 + 'px';
        particle.style.height = particle.style.width;
        particle.style.background = 'rgba(255, 255, 255, 0.5)';
        particle.style.borderRadius = '50%';
        particle.style.left = Math.random() * 100 + '%';
        particle.style.top = Math.random() * 100 + '%';
        particle.style.animation = `float ${Math.random() * 20 + 10}s infinite linear`;
        particles.appendChild(particle);
    }
});

// Form validation
document.getElementById('loginForm').addEventListener('submit', function(e) {
    const mobile = this.querySelector('input[name="mobile"]').value;
    const password = this.querySelector('input[name="password"]').value;
    
    if (mobile.length < 10) {
        e.preventDefault();
        alert('Please enter a valid mobile number');
        return false;
    }
    
    if (password.length < 6) {
        e.preventDefault();
        alert('Password must be at least 6 characters');
        return false;
    }
});

document.getElementById('registerForm').addEventListener('submit', function(e) {
    const mobile = this.querySelector('input[name="mobile"]').value;
    const password = this.querySelector('input[name="password"]').value;
    
    if (mobile.length < 10) {
        e.preventDefault();
        alert('Please enter a valid mobile number');
        return false;
    }
    
    if (password.length < 6) {
        e.preventDefault();
        alert('Password must be at least 6 characters');
        return false;
    }
});