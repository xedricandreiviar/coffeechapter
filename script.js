let cart = JSON.parse(localStorage.getItem("cart")) || [];


function updateCartCount() {
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    const countSpans = document.querySelectorAll('#cart-count');
    countSpans.forEach(span => {
        span.innerText = totalItems;
    });
}

function showNotification(message) {
    const notif = document.createElement('div');
    notif.className = 'cart-notification';
    notif.innerText = message;
    document.body.appendChild(notif);
    setTimeout(() => notif.remove(), 2000);
}

function saveCart() {
    localStorage.setItem('cart', JSON.stringify(cart));
}


function addToCart(name, price) {
    const existingItem = cart.find(item => item.name === name);
    if (existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({ name, price, quantity: 1 });
    }
    saveCart();
    updateCartCount();
    showNotification(`${name} added to cart!`);
}

function changeQuantity(name, amount) {
    for (var i = 0; i < cart.length; i++) {
        if (cart[i].name === name) {
            cart[i].quantity += amount;
            if (cart[i].quantity <= 0) {
                removeFromCart(name);
                return;
            }
            break;
        }
    }
    saveCart();
    updateCartCount();
    updateCartDisplay();
}


function removeFromCart(name) {
    cart = cart.filter(item => item.name !== name);
    saveCart();
    updateCartCount();
    updateCartDisplay();
}


function updateCartDisplay() {
    var cartDiv = document.getElementById('cart');
    var dateEl = document.getElementById('receipt-date');
    if (dateEl) {
        var now = new Date();
        dateEl.innerText = now.toLocaleDateString() + " " + now.toLocaleTimeString();
    }
    if (!cartDiv) return;

    cartDiv.innerHTML = '';

    if (cart.length === 0) {
        cartDiv.innerHTML = '<p class="empty-msg">Your cart is empty.</p>';
        return;
    }

    var ul = document.createElement('ul');
    var total = 0;

    for (var i = 0; i < cart.length; i++) {
        var item = cart[i];

        var li = document.createElement('li');
        li.className = 'receipt-item';

        var detailsDiv = document.createElement('div');
        detailsDiv.className = 'receipt-item-details';

        var nameDiv = document.createElement('div');
        nameDiv.className = 'receipt-item-name';
        nameDiv.innerText = item.name;

        var qtyDiv = document.createElement('div');
        qtyDiv.className = 'receipt-item-qty';
        qtyDiv.innerText = item.quantity + "x @ ₱" + item.price;

        var actionsDiv = document.createElement('div');
        actionsDiv.className = 'receipt-item-actions';

        // Minus
        var minusBtn = document.createElement('button');
        minusBtn.innerText = "-";
        (function (nameCopy) {
            minusBtn.onclick = function () {
                changeQuantity(nameCopy, -1);
            };
        })(item.name);

        // Plus 
        var plusBtn = document.createElement('button');
        plusBtn.innerText = "+";
        (function (nameCopy) {
            plusBtn.onclick = function () {
                changeQuantity(nameCopy, 1);
            };
        })(item.name);

        // Remove button
        var removeBtn = document.createElement('button');
        removeBtn.className = 'btn-remove';
        removeBtn.innerText = "Delete";
        (function (nameCopy) {
            removeBtn.onclick = function () {
                removeFromCart(nameCopy);
            };
        })(item.name);

        actionsDiv.appendChild(minusBtn);
        actionsDiv.appendChild(plusBtn);
        actionsDiv.appendChild(removeBtn);

        detailsDiv.appendChild(nameDiv);
        detailsDiv.appendChild(qtyDiv);
        detailsDiv.appendChild(actionsDiv);

        var priceDiv = document.createElement('div');
        priceDiv.className = 'receipt-price';
        var itemTotal = item.price * item.quantity;
        priceDiv.innerText = "₱" + itemTotal.toFixed(2);

        li.appendChild(detailsDiv);
        li.appendChild(priceDiv);

        ul.appendChild(li);

        total += itemTotal;
    }

    cartDiv.appendChild(ul);

    var totalContainer = document.createElement('div');
    totalContainer.className = 'receipt-total-container';

    var totalLine = document.createElement('div');
    totalLine.className = 'receipt-total';
    totalLine.innerHTML = "<span>TOTAL DUE:</span><span>₱" + total.toFixed(2) + "</span>";

    totalContainer.appendChild(totalLine);
    cartDiv.appendChild(totalContainer);
}


function toggleMenu() {
    document.getElementById("side-menu").classList.toggle("open");
}


const contactForm = document.querySelector(".contact-form");
if (contactForm) {
    contactForm.addEventListener("submit", (e) => {
        e.preventDefault();
        alert("Your message has been sent!");
        contactForm.reset();
    });
}


document.querySelectorAll(".nav-links a").forEach(link => {
    if (link.href === window.location.href) link.classList.add("active");
});


// ── Beverage Modal State ──────────────────────────────────────
let _modalBaseName = '';
let _modalBasePrice = 0;

function openBeverageModal(name, price, imgSrc) {
    _modalBaseName = name;
    _modalBasePrice = price;

    // Populate header
    document.getElementById('bev-modal-name').textContent = name;
    document.getElementById('bev-modal-price').textContent = '₱' + price;
    const img = document.getElementById('bev-modal-img');
    img.src = imgSrc || '';
    img.alt = name;

    // Reset all pills to first option in each group
    ['size', 'shot', 'sweet', 'milk'].forEach(function (group) {
        var pills = document.querySelectorAll('.bev-pill[data-group="' + group + '"]');
        pills.forEach(function (p, i) { p.classList.toggle('selected', i === 0); });
    });

    updateModalTotal();

    // Reset button
    var btn = document.getElementById('bev-add-btn');
    btn.innerHTML = '<span>Add to Cart</span><span class="bev-cart-icon">🛒</span>';
    btn.classList.remove('success');

    document.getElementById('beverage-modal-overlay').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeBeverageModal(event) {
    if (event && event.target !== document.getElementById('beverage-modal-overlay')) return;
    document.getElementById('beverage-modal-overlay').classList.remove('active');
    document.body.style.overflow = '';
}

function selectPill(pill) {
    var group = pill.getAttribute('data-group');
    document.querySelectorAll('.bev-pill[data-group="' + group + '"]').forEach(function (p) {
        p.classList.remove('selected');
    });
    pill.classList.add('selected');
    updateModalTotal();
}

function getSelectedExtra(group) {
    var pill = document.querySelector('.bev-pill[data-group="' + group + '"].selected');
    return pill ? parseInt(pill.getAttribute('data-extra') || '0', 10) : 0;
}

function getSelectedValue(group) {
    var pill = document.querySelector('.bev-pill[data-group="' + group + '"].selected');
    return pill ? pill.getAttribute('data-value') : '';
}

function updateModalTotal() {
    var total = _modalBasePrice + getSelectedExtra('size') + getSelectedExtra('shot');
    document.getElementById('bev-modal-total').textContent = '₱' + total;
}

function confirmBeverageAdd() {
    var size = getSelectedValue('size');
    var shot = getSelectedValue('shot');
    var sweet = getSelectedValue('sweet');
    var milk = getSelectedValue('milk');
    var extra = getSelectedExtra('size') + getSelectedExtra('shot');
    var finalPrice = _modalBasePrice + extra;

    // Build descriptive name
    var shotTag = shot !== 'Regular' ? ', ' + shot : '';
    var sweetTag = sweet !== 'Normal' ? ', ' + sweet : '';
    var milkTag = milk !== 'Whole Milk' ? ', ' + milk : '';
    var finalName = _modalBaseName + ' (' + size + shotTag + sweetTag + milkTag + ')';

    addToCart(finalName, finalPrice);

    // Green success flash on button
    var btn = document.getElementById('bev-add-btn');
    btn.innerHTML = '<span>✔ Added!</span>';
    btn.classList.add('success');

    setTimeout(function () {
        document.getElementById('beverage-modal-overlay').classList.remove('active');
        document.body.style.overflow = '';
        btn.innerHTML = '<span>Add to Cart</span><span class="bev-cart-icon">🛒</span>';
        btn.classList.remove('success');
    }, 900);
}

// ── Card Initialization ────────────────────────────────────────
const excludeFromSizes = [
    "Beef Tapa Meal", "Chicken Adobo Meal", "Sausage & Ham Meal", "Hungarian Sausage Meal",
    "Vegan Pesto", "Mushroom Spaghetti", "Creamy Carbonara", "Alfredo Pasta",
    "Brownies", "Sausage Bun", "Tinapa Carbonara", "Egg Pie", "Blueberry Cheesecake",
    "Carrot Cake", "Bibingka Cheesecake", "Ube Halaya Cheesecake"
];

function initializeBeverageCards() {
    const buttons = document.querySelectorAll('.menu-card button[onclick^="addToCart"]');
    buttons.forEach(function (btn) {
        const onclickStr = btn.getAttribute('onclick');
        const match = onclickStr.match(/addToCart\('([^']+)',\s*(\d+)\)/);
        if (!match) return;

        const name = match[1];
        const price = parseInt(match[2], 10);

        if (excludeFromSizes.includes(name)) return;

        // Find the src of the image in the same card
        const card = btn.closest('.menu-card');
        const imgEl = card ? card.querySelector('img') : null;
        const imgSrc = imgEl ? imgEl.getAttribute('src') : '';

        // Encode for inline use
        const safeImg = imgSrc.replace(/'/g, "\\'");
        const safeName = name.replace(/'/g, "\\'");

        // Replace button with "Customize" style button that opens modal
        const newBtn = document.createElement('button');
        newBtn.className = 'btn-add-beverage';
        newBtn.innerHTML = '<span>Customize &amp; Add</span>';
        newBtn.setAttribute('onclick',
            "openBeverageModal('" + safeName + "', " + price + ", '" + safeImg + "')");
        btn.replaceWith(newBtn);
    });
}

document.addEventListener('DOMContentLoaded', function () {
    updateCartCount();
    updateCartDisplay();
    if (document.querySelector('.menu-card')) {
        initializeBeverageCards();
    }
});



function filterMenu() {
    const query = document.getElementById("menu-search").value.toLowerCase();

    // Get all category headers <h1> except the first "Our Menu"
    // Skip the first h1 ("Our Menu" page title); target only category headings
    const categoryTitles = Array.from(document.querySelectorAll(".menu-section h1:not(:first-child)"));

    categoryTitles.forEach(title => {
        const categoryGrid = title.nextElementSibling; // menu-grid after each <h1>
        const cards = categoryGrid.querySelectorAll(".menu-card");
        let hasMatch = false;

        cards.forEach(card => {
            const itemName = card.querySelector("p:nth-of-type(2)").textContent.toLowerCase();

            if (itemName.includes(query)) {
                card.style.display = "block";
                hasMatch = true;
            } else {
                card.style.display = "none";
            }
        });

        // SHOW category only if it contains at least one matching item
        if (hasMatch) {
            title.style.display = "block";
            categoryGrid.style.display = "grid";
        } else {
            title.style.display = "none";
            categoryGrid.style.display = "none";
        }
    });
}


// Carousel — runs after DOM is ready; safe on pages without slides
// Only runs on sign-in page carousel (not homepage carousel which uses translateX)
document.addEventListener('DOMContentLoaded', function () {
    var signinCarousel = document.querySelector('.sign-in .carousel-slide');
    if (!signinCarousel) return;

    var slideEls = document.querySelectorAll('.sign-in .carousel-slide');
    var dotEls   = document.querySelectorAll('.sign-in .dot');
    if (!slideEls.length) return;

    var current = 0;

    function showSlideLocal(index) {
        slideEls.forEach(function(s) { s.classList.remove('active'); });
        dotEls.forEach(function(d)   { d.classList.remove('active'); });
        if (slideEls[index]) slideEls[index].classList.add('active');
        if (dotEls[index])   dotEls[index].classList.add('active');
    }

    dotEls.forEach(function(dot, i) {
        dot.addEventListener('click', function() {
            current = i;
            showSlideLocal(current);
        });
    });

    setInterval(function() {
        current = (current + 1) % slideEls.length;
        showSlideLocal(current);
    }, 2000);

    showSlideLocal(current);
});
