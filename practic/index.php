<?php
session_start();
require_once 'config.php';

$currentUser = getCurrentUser($pdo);

if (isset($_GET['update_cart_count'])) {
    ob_start();
    $cartCount = array_sum($_SESSION['cart'] ?? []);
    echo "<span id='cart-count'>$cartCount</span>";
    ob_end_flush();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    
    try {
        if ($_POST['action'] === 'add_to_cart') {
            $id = (int)$_POST['id'];
            if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
            $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + 1;
            echo json_encode(['success' => true, 'count' => array_sum($_SESSION['cart'])]);
            exit;
        }
        
        if ($_POST['action'] === 'remove_from_cart') {
            $id = (int)$_POST['id'];
            unset($_SESSION['cart'][$id]);
            echo json_encode(['success' => true, 'count' => array_sum($_SESSION['cart'] ?? [])]);
            exit;
        }
        
        if ($_POST['action'] === 'checkout') {
            $_SESSION['order_success'] = true;
            $_SESSION['cart'] = [];
            echo json_encode(['success' => true]);
            exit;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$parts = getParts($pdo, $category, $search);


$categoryImages = [
    'ram' => [
        'c:\OpenServer\domains\practic\photo\operat.webp',
        'c:\OpenServer\domains\practic\photo\op2.webp',
        'c:\OpenServer\domains\practic\photo\op3.jpg',
        'c:\OpenServer\domains\practic\photo\op4.webp',
        'c:\OpenServer\domains\practic\photo\op5.webp'
    ],
    'ssd' => [
        'c:\OpenServer\domains\practic\photo\nvme.webp',
        'c:\OpenServer\domains\practic\photo\nvme2.webp',
        'c:\OpenServer\domains\practic\photo\nvme3.jpg',
        'c:\OpenServer\domains\practic\photo\nvme4.webp',
        'c:\OpenServer\domains\practic\photo\nveme5.webp'
    ],
    'battery' => [
        'c:\OpenServer\domains\practic\photo\bp.webp',
        'c:\OpenServer\domains\practic\photo\bp2.webp',
        'c:\OpenServer\domains\practic\photo\bp3.webp',
        'c:\OpenServer\domains\practic\photo\bp4.webp',
        'c:\OpenServer\domains\practic\photo\bp5.webp'
    ],
    'cpu' => [
        'c:\OpenServer\domains\practic\photo\cp.webp',
        'c:\OpenServer\domains\practic\photo\cpu2.jpg',
        'c:\OpenServer\domains\practic\photo\cpu3.webp',
        'c:\OpenServer\domains\practic\photo\cpu4.jpg',
        'c:\OpenServer\domains\practic\photo\cpu5.webp'
    ],
    'keyboard' => [
        'c:\OpenServer\domains\practic\photo\klava.webp',
        'c:\OpenServer\domains\practic\photo\klava2.webp',
        'c:\OpenServer\domains\practic\photo\klava3.webp',
        'c:\OpenServer\domains\practic\photo\klava4.jpg',
        'c:\OpenServer\domains\practic\photo\klava5.webp'
    ]
];

$imageIndexCounter = [
    'ram' => 0, 'ssd' => 0, 'battery' => 0, 'cpu' => 0, 'keyboard' => 0
];

function getProductImage($category, &$imageIndexCounter, $categoryImages) {
    if (isset($categoryImages[$category])) {
        $images = $categoryImages[$category];
        $index = $imageIndexCounter[$category] % count($images);
        $imageIndexCounter[$category]++;
        return $images[$index];
    }
    return 'default.webp';
}

function getWebImagePath($filePath) {
    $webPath = str_replace('C:\OpenServer\domains\practic\photo\\', '', $filePath);
    $webPath = str_replace('\\', '/', $webPath);
    return '/photo/' . basename($webPath);
}

function getCartProductImage($partId, $category, $categoryImages) {
    if (isset($categoryImages[$category])) {
        $images = $categoryImages[$category];
        $index = $partId % count($images);
        return $images[$index];
    }
    return 'default.webp';
}

function getCarouselItems($pdo, $categoryImages) {
    $carouselItems = [];
    
    // Получаем популярные товары (можно изменить логику выборки)
    $stmt = $pdo->prepare("SELECT * FROM parts WHERE stock > 0 ORDER BY RAND() LIMIT 10");
    $stmt->execute();
    $items = $stmt->fetchAll();
    
    foreach ($items as $item) {
        $item['image'] = getCartProductImage($item['id'], $item['category'], $categoryImages);
        $carouselItems[] = $item;
    }
    
    return $carouselItems;
}

$cartItems = [];
$total = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $id => $qty) {
        $part = $pdo->prepare("SELECT * FROM parts WHERE id = ?");
        $part->execute([$id]);
        $item = $part->fetch();
        if ($item) {
            $item['quantity'] = $qty;
            $item['subtotal'] = $item['price'] * $qty;
            $cartItems[] = $item;
            $total += $item['subtotal'];
        }
    }
}

// Получаем товары для слайдера
$carouselItems = getCarouselItems($pdo, $categoryImages);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LaptopParts.ru - Комплектующие для ноутбуков</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Стили для слайдера */
        .carousel-section {
            margin: 40px 0;
        }
        
        .carousel-title {
            text-align: center;
            margin-bottom: 30px;
            font-size: 2rem;
            color: #333;
        }
        
        .carousel-container {
            position: relative;
            max-width: 1200px;
            margin: 0 auto;
            overflow: hidden;
        }
        
        .carousel-track {
            display: flex;
            transition: transform 0.5s ease-in-out;
            gap: 20px;
        }
        
        .carousel-slide {
            flex: 0 0 calc(33.333% - 20px);
            min-width: calc(33.333% - 20px);
        }
        
        .carousel-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(102, 126, 234, 0.8);
            color: white;
            border: none;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1.5rem;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        
        .carousel-btn:hover {
            background: rgba(102, 126, 234, 1);
        }
        
        .carousel-btn.prev {
            left: 10px;
        }
        
        .carousel-btn.next {
            right: 10px;
        }
        
        @media (max-width: 768px) {
            .carousel-slide {
                flex: 0 0 calc(50% - 20px);
                min-width: calc(50% - 20px);
            }
        }
        
        @media (max-width: 480px) {
            .carousel-slide {
                flex: 0 0 100%;
                min-width: 100%;
            }
            
            .carousel-btn {
                width: 40px;
                height: 40px;
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body class="<?= !empty($category) ? 'category-page' : '' ?>">
    <header class="header">
        <div class="container">
            <div class="nav">
                <div class="logo">
                    <i class="fas fa-laptop"></i>
                    <span>LaptopParts.ru</span>
                </div>
                <div class="search-box">
                    <form method="GET" class="search-form">
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Поиск RAM, SSD, батарея...">
                        <button type="submit"><i class="fas fa-search"></i></button>
                    </form>
                </div>
                <div class="user-menu">
                    <?php if ($currentUser): ?>
                        <div class="user-profile" onclick="toggleCart()">
                            <i class="fas fa-user-circle"></i>
                            <span>Привет, <?= htmlspecialchars($currentUser['name']) ?>!</span>
                            <span id="cart-count"><?= array_sum($_SESSION['cart'] ?? []) ?></span>
                        </div>
                        <a href="auth.php?action=logout" class="logout-btn" title="Выйти">
                            <i class="fas fa-sign-out-alt"></i> Выйти
                        </a>
                    <?php else: ?>
                        <div class="cart-icon" onclick="toggleCart()">
                            <i class="fas fa-shopping-cart"></i>
                            <span id="cart-count"><?= array_sum($_SESSION['cart'] ?? []) ?></span>
                        </div>
                        <a href="login.php" class="login-btn">Войти</a>
                        <a href="register.php" class="register-btn">Регистрация</a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="categories">
                <a href="?category=ram" class="<?= $category === 'ram' ? 'active' : '' ?>">RAM</a>
                <a href="?category=ssd" class="<?= $category === 'ssd' ? 'active' : '' ?>">SSD</a>
                <a href="?category=battery" class="<?= $category === 'battery' ? 'active' : '' ?>">Батареи</a>
                <a href="?category=cpu" class="<?= $category === 'cpu' ? 'active' : '' ?>">Процессоры</a>
                <a href="?category=keyboard" class="<?= $category === 'keyboard' ? 'active' : '' ?>">Клавиатуры</a>
                <a href="?" class="<?= empty($category) ? 'active' : '' ?>">Все</a>
            </div>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <!-- Слайдер с товарами (показывается только на главной) -->
            <?php if (empty($category) && empty($search) && !empty($carouselItems)): ?>
                <section class="carousel-section">
                    <h2 class="carousel-title">
                        <i class="fas fa-star"></i> Рекомендуемые товары
                    </h2>
                    <div class="carousel-container">
                        <div class="carousel-track" id="carousel-track">
                            <?php foreach ($carouselItems as $item): 
                                $imageFile = getCartProductImage($item['id'], $item['category'], $categoryImages);
                                $imagePath = getWebImagePath($imageFile);
                            ?>
                            <div class="carousel-slide">
                                <div class="product-card" data-id="<?= $item['id'] ?>">
                                    <div class="product-image">
                                        <img src="<?= $imagePath ?>" 
                                             alt="<?= htmlspecialchars($item['name']) ?>"
                                             onerror="this.src='https://via.placeholder.com/400x300/667eea/ffffff?text=<?= urlencode(substr($item['name'], 0, 20)) ?>'">
                                        <div class="product-badges">
                                            <div class="category-badge"><?= strtoupper($item['category']) ?></div>
                                            <?php if ($item['stock'] > 0 && $item['stock'] < 5): ?>
                                                <div class="stock-badge">Осталось мало!</div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="product-overlay">
                                            <button class="quick-view" data-id="<?= $item['id'] ?>">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="product-info">
                                        <h3 class="product-name"><?= htmlspecialchars($item['name']) ?></h3>
                                        <div class="product-meta">
                                            <div class="stock-status <?= $item['stock'] > 0 ? 'in-stock' : 'out-stock' ?>">
                                                <i class="fas <?= $item['stock'] > 0 ? 'fa-check-circle' : 'fa-times-circle' ?>"></i>
                                                <?= $item['stock'] > 0 ? 'В наличии' : 'Нет в наличии' ?>
                                            </div>
                                            <div class="stock-count">
                                                <?= $item['stock'] > 0 ? $item['stock'] . ' шт.' : '' ?>
                                            </div>
                                        </div>
                                        <div class="price-container">
                                            <div class="price"><?= number_format($item['price'], 0, ',', ' ') ?> ₽</div>
                                            <?php if ($item['stock'] > 0): ?>
                                                <button class="add-to-cart" data-id="<?= $item['id'] ?>">
                                                    <i class="fas fa-cart-plus"></i> 
                                                    <span>В корзину</span>
                                                </button>
                                            <?php else: ?>
                                                <button class="add-to-cart disabled" disabled>
                                                    <i class="fas fa-clock"></i>
                                                    <span>Ожидается</span>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <button class="carousel-btn prev" onclick="moveCarousel(-1)">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button class="carousel-btn next" onclick="moveCarousel(1)">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </section>
            <?php endif; ?>
            
            <section id="products" class="products-grid">
                <div class="section-header">
                    <h1 class="section-title">
                        <?php if ($category): ?>
                            <i class="fas <?= 
                                $category === 'ram' ? 'fa-memory' : 
                                ($category === 'ssd' ? 'fa-hdd' : 
                                ($category === 'battery' ? 'fa-battery-full' : 
                                ($category === 'cpu' ? 'fa-microchip' : 
                                ($category === 'keyboard' ? 'fa-keyboard' : 'fa-laptop')))) ?>"></i>
                            Категория: <?= ucfirst($category) ?>
                        <?php else: ?>
                            <i class="fas fa-laptop"></i> Комплектующие для ноутбуков
                        <?php endif; ?>
                    </h1>
                    <div class="section-info">
                        <span class="product-count"><?= count($parts) ?> товаров</span>
                        <?php if ($search): ?>
                            <span class="search-query">По запросу: "<?= htmlspecialchars($search) ?>"</span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if (empty($parts)): ?>
                    <div class="no-results">
                        <i class="fas fa-search fa-4x"></i>
                        <h2>Ничего не найдено</h2>
                        <p>Попробуйте изменить запрос поиска или выбрать другую категорию</p>
                        <a href="?" class="btn-back">Вернуться на главную</a>
                    </div>
                <?php else: ?>
                    <div class="products" id="products-list">
                        <?php foreach ($parts as $part): 
                            $imageFile = getProductImage($part['category'], $imageIndexCounter, $categoryImages);
                            $imagePath = getWebImagePath($imageFile);
                        ?>
                        <div class="product-card" data-id="<?= $part['id'] ?>">
                            <div class="product-image">
                                <img src="<?= $imagePath ?>" 
                                     alt="<?= htmlspecialchars($part['name']) ?>"
                                     onerror="this.src='https://via.placeholder.com/400x300/667eea/ffffff?text=<?= urlencode(substr($part['name'], 0, 20)) ?>'">
                                <div class="product-badges">
                                    <div class="category-badge"><?= strtoupper($part['category']) ?></div>
                                    <?php if ($part['stock'] > 0 && $part['stock'] < 5): ?>
                                        <div class="stock-badge">Осталось мало!</div>
                                    <?php endif; ?>
                                </div>
                                <div class="product-overlay">
                                    <button class="quick-view" data-id="<?= $part['id'] ?>">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="product-info">
                                <h3 class="product-name"><?= htmlspecialchars($part['name']) ?></h3>
                                <div class="product-meta">
                                    <div class="stock-status <?= $part['stock'] > 0 ? 'in-stock' : 'out-stock' ?>">
                                        <i class="fas <?= $part['stock'] > 0 ? 'fa-check-circle' : 'fa-times-circle' ?>"></i>
                                        <?= $part['stock'] > 0 ? 'В наличии' : 'Нет в наличии' ?>
                                    </div>
                                    <div class="stock-count">
                                        <?= $part['stock'] > 0 ? $part['stock'] . ' шт.' : '' ?>
                                    </div>
                                </div>
                                <div class="price-container">
                                    <div class="price"><?= number_format($part['price'], 0, ',', ' ') ?> ₽</div>
                                    <?php if ($part['stock'] > 0): ?>
                                        <button class="add-to-cart" data-id="<?= $part['id'] ?>">
                                            <i class="fas fa-cart-plus"></i> 
                                            <span>В корзину</span>
                                        </button>
                                    <?php else: ?>
                                        <button class="add-to-cart disabled" disabled>
                                            <i class="fas fa-clock"></i>
                                            <span>Ожидается</span>
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <div class="product-features">
                                    <div class="feature">
                                        <i class="fas fa-shipping-fast"></i>
                                        <span>Бесплатная доставка</span>
                                    </div>
                                    <div class="feature">
                                        <i class="fas fa-shield-alt"></i>
                                        <span>Гарантия 12 мес.</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <?php if (isset($_SESSION['order_success'])): ?>
            <div id="success" class="success-message">
                <i class="fas fa-check-circle"></i>
                <h2>Заказ успешно оформлен!</h2>
                <p>Спасибо за покупку! Номер заказа будет отправлен на email.</p>
                <?php unset($_SESSION['order_success']); ?>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Cart Sidebar -->
    <div id="cart-sidebar" class="cart-sidebar">
        <div class="cart-header">
            <h2><i class="fas fa-shopping-cart"></i> Корзина (<span id="cart-total-items"><?= count($cartItems) ?></span>)</h2>
            <button class="close-cart" onclick="toggleCart()">&times;</button>
        </div>
        <div class="cart-items" id="cart-items">
            <?php if (empty($cartItems)): ?>
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart fa-3x"></i>
                    <p>Ваша корзина пуста</p>
                    <a href="#products" class="continue-shopping" onclick="toggleCart()">Продолжить покупки</a>
                </div>
            <?php else: ?>
                <?php foreach ($cartItems as $item): 
                    $cartImageFile = getCartProductImage($item['id'], $item['category'], $categoryImages);
                    $cartImagePath = getWebImagePath($cartImageFile);
                ?>
                <div class="cart-item" data-product-id="<?= $item['id'] ?>">
                    <img src="<?= $cartImagePath ?>" 
                         alt="<?= htmlspecialchars($item['name']) ?>"
                         onerror="this.src='https://via.placeholder.com/80x80/667eea/ffffff?text=<?= urlencode(substr($item['name'], 0, 8)) ?>'">
                    <div class="item-info">
                        <h4><?= htmlspecialchars($item['name']) ?></h4>
                        <p><?= number_format($item['price'], 0, ',', ' ') ?> ₽ × <span class="quantity"><?= $item['quantity'] ?></span></p>
                    </div>
                    <div class="item-total"><?= number_format($item['subtotal'], 0, ',', ' ') ?> ₽</div>
                    <button class="remove-item" data-id="<?= $item['id'] ?>" title="Удалить">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php if (!empty($cartItems)): ?>
        <div class="cart-footer">
            <div class="total">
                <strong>Итого: <span id="cart-total-price"><?= number_format($total, 0, ',', ' ') ?></span> ₽</strong>
            </div>
            <button class="checkout-btn" onclick="checkoutCart()">
                <i class="fas fa-credit-card"></i> Оформить заказ
            </button>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Overlay для корзины -->
    <div id="overlay" class="overlay" onclick="toggleCart()"></div>
    
    <script>
        // Функции для корзины
        function removeFromCart(productId, cartItemElement, button) {
            fetch('', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=remove_from_cart&id=${productId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    cartItemElement.style.opacity = '0';
                    cartItemElement.style.transform = 'translateX(-30px)';
                    
                    setTimeout(() => {
                        cartItemElement.remove();
                        updateCartCounters(data.count);
                        checkEmptyCart();
                    }, 300);
                    
                    button.innerHTML = '<i class="fas fa-check"></i>';
                    button.style.background = '#27ae60';
                } else {
                    alert('Ошибка при удалении товара');
                }
            })
            .catch(error => {
                console.error('Ошибка:', error);
                alert('Ошибка соединения');
            });
        }

        function addToCart(productId, button) {
            fetch('', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=add_to_cart&id=${productId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateCartCounters(data.count);
                    
                    const originalText = button.innerHTML;
                    button.innerHTML = '<i class="fas fa-check"></i> Добавлено!';
                    button.style.background = '#27ae60';
                    
                    setTimeout(() => {
                        button.innerHTML = originalText;
                        button.style.background = '';
                    }, 2000);
                }
            })
            .catch(error => console.error('Ошибка:', error));
        }

        function checkoutCart() {
            fetch('', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=checkout'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('cart-items').innerHTML = `
                        <div class="empty-cart">
                            <i class="fas fa-check-circle fa-3x" style="color: #27ae60;"></i>
                            <p>Заказ успешно оформлен!</p>
                            <a href="#products" class="continue-shopping" onclick="toggleCart()">Продолжить покупки</a>
                        </div>
                    `;
                    document.querySelector('.cart-footer').remove();
                    updateCartCounters(0);
                    toggleCart();
                }
            })
            .catch(error => console.error('Ошибка:', error));
        }

        function updateCartCounters(count) {
            document.querySelectorAll('#cart-count, #cart-total-items').forEach(el => {
                el.textContent = count;
            });
            
            const cartIcon = document.querySelector('.cart-icon, .user-info');
            if (count === 0) {
                cartIcon.classList.remove('has-items');
            } else {
                cartIcon.classList.add('has-items');
            }
        }

        function checkEmptyCart() {
            const cartItems = document.querySelectorAll('.cart-item');
            if (cartItems.length === 0) {
                document.getElementById('cart-items').innerHTML = `
                    <div class="empty-cart">
                        <i class="fas fa-shopping-cart fa-3x"></i>
                        <p>Ваша корзина пуста</p>
                        <a href="#products" class="continue-shopping" onclick="toggleCart()">Продолжить покупки</a>
                    </div>
                `;
                if (document.querySelector('.cart-footer')) {
                    document.querySelector('.cart-footer').remove();
                }
            }
        }

        function toggleCart() {
            document.getElementById('cart-sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }

        // Функции для слайдера
        let currentSlide = 0;
        let slidesToShow = 3;
        
        function updateSlidesToShow() {
            if (window.innerWidth < 480) {
                slidesToShow = 1;
            } else if (window.innerWidth < 768) {
                slidesToShow = 2;
            } else {
                slidesToShow = 3;
            }
        }
        
        function moveCarousel(direction) {
            const track = document.getElementById('carousel-track');
            if (!track) return;
            
            const slides = document.querySelectorAll('.carousel-slide');
            if (slides.length === 0) return;
            
            updateSlidesToShow();
            const maxSlide = Math.max(0, slides.length - slidesToShow);
            
            currentSlide += direction;
            
            if (currentSlide < 0) {
                currentSlide = 0;
            } else if (currentSlide > maxSlide) {
                currentSlide = maxSlide;
            }
            
            const slideWidth = slides[0].offsetWidth + 20; // 20px - gap
            track.style.transform = `translateX(-${currentSlide * slideWidth}px)`;
        }
        
        // Инициализация слайдера
        document.addEventListener('DOMContentLoaded', function() {
            updateSlidesToShow();
            
            // Обработчики для кнопок добавления в корзину
            document.addEventListener('click', function(e) {
                if (e.target.closest('.add-to-cart') && !e.target.closest('.add-to-cart').disabled) {
                    const button = e.target.closest('.add-to-cart');
                    const productId = button.getAttribute('data-id');
                    addToCart(productId, button);
                }
                
                if (e.target.closest('.remove-item')) {
                    const button = e.target.closest('.remove-item');
                    const productId = button.getAttribute('data-id');
                    const cartItem = button.closest('.cart-item');
                    removeFromCart(productId, cartItem, button);
                }
            });
            
            // Обработчик ресайза окна для слайдера
            window.addEventListener('resize', function() {
                updateSlidesToShow();
                const track = document.getElementById('carousel-track');
                if (track) {
                    const slides = document.querySelectorAll('.carousel-slide');
                    if (slides.length > 0) {
                        const slideWidth = slides[0].offsetWidth + 20;
                        track.style.transform = `translateX(-${currentSlide * slideWidth}px)`;
                    }
                }
            });
        });
        
        // Закрытие корзины по клику на overlay
        document.getElementById('overlay').addEventListener('click', function() {
            toggleCart();
        });
    </script>
</body>
</html>