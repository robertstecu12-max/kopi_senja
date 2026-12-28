// Data menu contoh. Ganti dengan menu dan harga asli dari database db_kopag.
const menus = [
  { id: 1, name: "Kopi Susu Kopag", desc: "Kopi susu dengan rasa creamy dan seimbang.", price: 18000, img: "assets/foto/kopi-susu.jpg" },
  { id: 2, name: "Americano", desc: "Kopi hitam dengan cita rasa kuat dan segar.", price: 15000, img: "assets/foto/americano.jpg" },
  { id: 3, name: "Cafe Latte", desc: "Perpaduan espresso dan susu yang lembut.", price: 20000, img: "assets/foto/latte.jpg" }
];

const rupiah = n => new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 }).format(n);
const menuRow = document.getElementById("menu-row");
const cartItemsEl = document.getElementById("cart-items");
const cartCountEl = document.getElementById("cart-count");
const cartTotalEl = document.getElementById("cart-total");
const cartDrawer = document.getElementById("cart-drawer");
const cartOverlay = document.getElementById("cart-overlay");
const checkoutModal = document.getElementById("checkout-modal");
let cart = JSON.parse(localStorage.getItem("kopag-cart") || "[]");

function renderMenus() {
  menuRow.innerHTML = menus.map(menu => `
    <article class="menu-card">
      <img src="${menu.img}" alt="${menu.name}" onerror="this.classList.add('image-missing');this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 200 200%22%3E%3Crect width=%22200%22 height=%22200%22 fill=%22%23222222%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 fill=%22%23b6895b%22 font-size=%2216%22 text-anchor=%22middle%22 dominant-baseline=%22middle%22%3EKopi Kopag%3C/text%3E%3C/svg%3E'">
      <h3>${menu.name}</h3><p class="menu-desc">${menu.desc}</p><p class="menu-price">${rupiah(menu.price)}</p>
      <button class="btn-add-cart" data-add="${menu.id}">+ Tambah ke Keranjang</button>
    </article>`).join("");
}
function saveCart() { localStorage.setItem("kopag-cart", JSON.stringify(cart)); renderCart(); }
function renderCart() {
  const totalQty = cart.reduce((sum, item) => sum + item.qty, 0);
  const total = cart.reduce((sum, item) => sum + item.price * item.qty, 0);
  cartCountEl.textContent = totalQty;
  cartTotalEl.textContent = rupiah(total);
  if (!cart.length) {
    cartItemsEl.innerHTML = '<p class="cart-empty">Keranjang masih kosong. Yuk pilih kopi favoritmu!</p>';
  } else {
    cartItemsEl.innerHTML = cart.map(item => `
      <div class="cart-item">
        <div class="cart-item-thumb"><i data-feather="coffee"></i></div>
        <div class="cart-item-info"><h4>${item.name}</h4><p>${rupiah(item.price * item.qty)}</p>
          <div class="qty-control"><button class="qty-btn" data-change="${item.id}" data-delta="-1">−</button><span>${item.qty}</span><button class="qty-btn" data-change="${item.id}" data-delta="1">+</button></div>
        </div><button class="remove-btn" data-remove="${item.id}" aria-label="Hapus item"><i data-feather="trash-2"></i></button>
      </div>`).join("");
    if (window.feather) feather.replace();
  }
}
function openCart() { cartDrawer.classList.add("active"); cartOverlay.classList.add("active"); }
function closeCart() { cartDrawer.classList.remove("active"); cartOverlay.classList.remove("active"); }
function showToast(message) {
  const toast = document.getElementById("toast");
  toast.textContent = message; toast.classList.add("show");
  setTimeout(() => toast.classList.remove("show"), 2400);
}
function openCheckout() {
  if (!cart.length) { showToast("Keranjang masih kosong."); return; }
  document.getElementById("modal-order-summary").innerHTML =
    cart.map(i => `${i.name} × ${i.qty} = ${rupiah(i.price * i.qty)}`).join("<br>") +
    `<hr><strong>Total: ${rupiah(cart.reduce((s, i) => s + i.price * i.qty, 0))}</strong>`;
  closeCart(); checkoutModal.classList.add("active");
}

menuRow.addEventListener("click", e => {
  const btn = e.target.closest("[data-add]");
  if (!btn) return;
  const item = menus.find(m => m.id === Number(btn.dataset.add));
  const existing = cart.find(i => i.id === item.id);
  if (existing) existing.qty++; else cart.push({ ...item, qty: 1 });
  saveCart(); showToast(`${item.name} ditambahkan ke keranjang!`);
});
cartItemsEl.addEventListener("click", e => {
  const change = e.target.closest("[data-change]");
  const remove = e.target.closest("[data-remove]");
  if (change) {
    const item = cart.find(i => i.id === Number(change.dataset.change));
    item.qty += Number(change.dataset.delta);
    cart = cart.filter(i => i.qty > 0); saveCart();
  }
  if (remove) { cart = cart.filter(i => i.id !== Number(remove.dataset.remove)); saveCart(); }
});
document.getElementById("shopping-cart").addEventListener("click", e => { e.preventDefault(); openCart(); });
document.getElementById("close-cart").addEventListener("click", closeCart);
cartOverlay.addEventListener("click", closeCart);
document.getElementById("btn-open-checkout").addEventListener("click", openCheckout);
document.getElementById("close-modal").addEventListener("click", () => checkoutModal.classList.remove("active"));
checkoutModal.addEventListener("click", e => { if (e.target === checkoutModal) checkoutModal.classList.remove("active"); });

const orderType = document.getElementById("order-type");
const addressGroup = document.getElementById("address-group");
const addressLabel = document.getElementById("address-label");
const addressInput = document.getElementById("buyer-address");
orderType.addEventListener("change", () => {
  const type = orderType.value;
  addressGroup.style.display = type === "Takeaway" ? "none" : "block";
  addressLabel.textContent = type === "Dine-in" ? "Nomor Meja" : "Alamat Pengiriman";
  addressInput.placeholder = type === "Dine-in" ? "Contoh: Meja 04" : "Masukkan alamat lengkap pengiriman";
  addressInput.required = type !== "Takeaway";
});

document.getElementById("checkout-form").addEventListener("submit", e => {
  e.preventDefault();
  const name = document.getElementById("buyer-name").value.trim();
  const phone = document.getElementById("buyer-phone").value.trim();
  const type = orderType.value;
  const address = type === "Takeaway" ? "Takeaway di outlet" : addressInput.value.trim();
  const payment = document.getElementById("payment-method").value;
  const note = document.getElementById("buyer-note").value.trim() || "-";
  const total = cart.reduce((s, i) => s + i.price * i.qty, 0);
  const items = cart.map(i => `${i.name} x${i.qty}`).join(", ");
  const summary = `PESANAN KOPI KOPAG PAGI\nNama: ${name}\nWhatsApp: ${phone}\nTipe: ${type}\nLokasi: ${address}\nPembayaran: ${payment}\nItem: ${items}\nTotal: ${rupiah(total)}\nCatatan: ${note}`;
  alert(summary + "\n\nCatatan: ini hanya demo frontend. Pesanan belum tersimpan ke database.");
  checkoutModal.classList.remove("active");
});

const hamburger = document.getElementById("hamburger-menu");
const navbarNav = document.getElementById("navbar-nav");
hamburger.addEventListener("click", e => { e.preventDefault(); navbarNav.classList.toggle("active"); });
document.addEventListener("click", e => {
  if (!hamburger.contains(e.target) && !navbarNav.contains(e.target)) navbarNav.classList.remove("active");
});
navbarNav.querySelectorAll("a").forEach(a => a.addEventListener("click", () => navbarNav.classList.remove("active")));
document.getElementById("year").textContent = new Date().getFullYear();

renderMenus(); renderCart();
