// Глобальная корзина синхронизируется с PHP $_SESSION
let cart = {};

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
    updateCartCount(); // Загружаем актуальный счетчик с сервера
    initAddToCartButtons(); // Подключаем кнопки "В корзину"
    initCarousel(); // Инициализируем слайдер
});

// 🔄 Обновление счетчика корзины с сервера (PHP $_SESSION)
function updateCartCount() {
    fetch(window.location.href + '?update_cart_count=1')
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newCount = doc.querySelector('#cart-count')?.textContent || '0';
            document.querySelectorAll('#cart-count').forEach(el => {
                el.textContent = newCount;
            });
        })
        .catch(err => console.log('Не удалось обновить счетчик:', err));
}

// 🛒 Добавление в корзину для ВСЕХ кнопок
function initAddToCartButtons() {
    // Обычные товары + карусель
    document.querySelectorAll('.add-to-cart, ').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            if (this.classList.contains('disabled')) return;
            
            const productId = this.dataset.id;
            addToCart(productId, this);
        });
    });
}

// ➕ AJAX добавление в корзину (PHP $_SESSION)
function addToCart(id, button) {
    const formData = new FormData();
    formData.append('action', 'add_to_cart');
    formData.append('id', id);
    
    // Анимация кнопки
    const originalHTML = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    button.disabled = true;
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(() => {
        // Обновляем счетчик с сервера
        updateCartCount();
        
        // Меняем кнопку на галочку
        button.innerHTML = '<i class="fas fa-check"></i> Добавлено!';
        button.style.background = '#28a745';
        
        // Возвращаем кнопку через 2 сек
        setTimeout(() => {
            button.innerHTML = originalHTML;
            button.style.background = '';
            button.disabled = false;
        }, 2000);
        
        showNotification('Товар добавлен в корзину!');
    })
    .catch(error => {
        console.error('Ошибка:', error);
        button.innerHTML = originalHTML;
        button.disabled = false;
        showNotification('Ошибка добавления', 'error');
    });
}

// 🔔 Уведомления
function showNotification(message, type = 'success') {
    // Удаляем старые
    document.querySelectorAll('.notification').forEach(n => n.remove());
    
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'error' ? 'exclamation-triangle' : 'check-circle'}"></i>
        ${message}
    `;
    document.body.appendChild(notification);
    
    setTimeout(() => notification.classList.add('show'), 10);
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// 🛍️ Переключение корзины
function toggleCart() {
    document.getElementById('cart-sidebar').classList.toggle('active');
    document.getElementById('overlay').classList.toggle('active');
}


