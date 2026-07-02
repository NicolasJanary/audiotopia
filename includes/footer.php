    </main>
    
    <footer class="footer">
        <div class="footer-content">
           <div class="footer-section">
                <h3>Каталог</h3>
                <ul>
                    <li><a href="/catalog.php?category=vinyl">Виниловые пластинки</a></li>
                    <li><a href="/catalog.php?category=player">Проигрыватели</a></li>
                    <li><a href="/catalog.php?category=acoustic">Акустика</a></li>
                    <li><a href="/catalog.php?category=hifi">Hi-Fi системы</a></li>
                </ul>
            </div>  
            <div class="footer-section">
                <h3>Покупателям</h3>
                <ul>
                    <li><a href="#">Доставка и оплата</a></li>
                    <li><a href="#">Возврат</a></li>
                    <li><a href="#">Гарантия</a></li>
                    <li><a href="#">Отзывы</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Компания</h3>
                <ul>
                    <li><a href="#">О нас</a></li>
                    <li><a href="#">Контакты</a></li>
                    <li><a href="#">Магазины</a></li>
                    <li><a href="#">Вакансии</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Контакты</h3>
                <ul>
                    <li><a href="tel:88005553535">8 (800) 555-35-35</a></li>
                    <li><a href="mailto:info@audiotopia.ru">info@audiotopia.ru</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            © <?= date('Y') ?> <?= SITE_NAME ?>. Все права защищены.
        </div>
    </footer>
    <!-- Живой поиск -->
<script>
const searchInput = document.getElementById('search-input');
const suggestionsBox = document.getElementById('search-suggestions');
let searchTimeout = null;

if (searchInput) {
    searchInput.addEventListener('input', function() {
        const query = this.value.trim();
        
        // Очищаем предыдущий таймер
        clearTimeout(searchTimeout);
        
        if (query.length < 2) {
            suggestionsBox.style.display = 'none';
            return;
        }
        
        // Задержка перед запросом (300мс)
        searchTimeout = setTimeout(() => {
            fetch('<?= SITE_URL ?>/search_handler.php?q=' + encodeURIComponent(query))
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.suggestions.length > 0) {
                        displaySuggestions(data.suggestions, query);
                    } else {
                        suggestionsBox.style.display = 'none';
                    }
                })
                .catch(error => {
                    console.error('Ошибка поиска:', error);
                    suggestionsBox.style.display = 'none';
                });
        }, 300);
    });
    
    // Закрытие при клике вне
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.search-box')) {
            suggestionsBox.style.display = 'none';
        }
    });
}

function displaySuggestions(suggestions, query) {
    let html = '';
    
    // Группируем по типам
    const categories = suggestions.filter(s => s.type === 'category');
    const products = suggestions.filter(s => s.type === 'product');
    
    if (categories.length > 0) {
        html += '<div class="suggestion-section">';
        html += '<div class="suggestion-title">📂 Категории</div>';
        categories.forEach(item => {
            html += `
                <a href="${item.url}" class="suggestion-item">
                    <span class="suggestion-icon">${item.icon}</span>
                    <div class="suggestion-content">
                        <span class="suggestion-text">${highlightText(item.name, query)}</span>
                    </div>
                </a>
            `;
        });
        html += '</div>';
    }
    
    if (products.length > 0) {
        html += '<div class="suggestion-section">';
        html += '<div class="suggestion-title">🎵 Товары</div>';
        products.forEach(item => {
            html += `
                <a href="${item.url}" class="suggestion-item">
                    <span class="suggestion-icon">${item.icon}</span>
                    <div class="suggestion-content">
                        <span class="suggestion-text">${highlightText(item.name, query)}</span>
                        <span class="suggestion-meta">${item.category} • ${item.price}</span>
                    </div>
                </a>
            `;
        });
        html += '</div>';
    }
    
    // Кнопка "Показать все результаты"
    html += `
        <div class="suggestion-section">
            <a href="<?= SITE_URL ?>/search.php?q=${encodeURIComponent(query)}" class="suggestion-item" style="justify-content: center; font-weight: 600; color: var(--primary-color);">
                🔍 Показать все результаты
            </a>
        </div>
    `;
    
    suggestionsBox.innerHTML = html;
    suggestionsBox.style.display = 'block';
}

function highlightText(text, query) {
    const regex = new RegExp(`(${query})`, 'gi');
    return text.replace(regex, '<mark>$1</mark>');
}
</script>
<script>
function toggleUserMenu() {
    var menu = document.getElementById("userDropdown");
    if (menu.style.display === "block") {
        menu.style.display = "none";
    } else {
        menu.style.display = "block";
    }
}
// Закрыть меню при клике вне его
window.onclick = function(event) {
    if (!event.target.matches('.user-trigger') && !event.target.closest('.user-dropdown')) {
        var dropdowns = document.getElementsByClassName("user-dropdown");
        for (var i = 0; i < dropdowns.length; i++) {
            dropdowns[i].style.display = "none";
        }
    }
}
</script>
</body>

</html>