// ===== Navbar Hamburger Menu =====
const navbarNav = document.querySelector(".navbar-nav");
const hamburger = document.querySelector("#hamburger-menu");

hamburger.addEventListener("click", (e) => {
  e.preventDefault();
  navbarNav.classList.toggle("active");
});

document.addEventListener("click", (e) => {
  if (!hamburger.contains(e.target) && !navbarNav.contains(e.target)) {
    navbarNav.classList.remove("active");
  }
});

// ===== Drawer Keranjang =====
const cartDrawer = document.getElementById("cart-drawer");
const cartOverlay = document.getElementById("cart-overlay");
const btnOpenCart = document.getElementById("shopping-cart");
const btnCloseCart = document.getElementById("close-cart");
const btnOpenCheckout = document.getElementById("btn-open-checkout");

function bukaKeranjang() {
  cartDrawer.classList.add("active");
  cartOverlay.classList.add("active");
}

function tutupKeranjang() {
  cartDrawer.classList.remove("active");
  cartOverlay.classList.remove("active");
}

btnOpenCart.addEventListener("click", (e) => {
  e.preventDefault();
  bukaKeranjang();
});
btnCloseCart.addEventListener("click", tutupKeranjang);
cartOverlay.addEventListener("click", tutupKeranjang);

// ===== Modal Checkout =====
const checkoutModal = document.getElementById("checkout-modal");
const btnCloseModal = document.getElementById("close-modal");
const orderTypeSelect = document.getElementById("order-type");
const addressGroup = document.getElementById("address-group");
const addressLabel = document.getElementById("address-label");
const addressInput = document.getElementById("buyer-address");

btnOpenCheckout.addEventListener("click", () => {
  tutupKeranjang();
  checkoutModal.classList.add("active");
});

btnCloseModal.addEventListener("click", () => {
  checkoutModal.classList.remove("active");
});

checkoutModal.addEventListener("click", (e) => {
  if (e.target === checkoutModal) {
    checkoutModal.classList.remove("active");
  }
});

// Ubah kolom alamat otomatis sesuai tipe pesanan
orderTypeSelect.addEventListener("change", () => {
  const tipe = orderTypeSelect.value;
  if (tipe === "Delivery") {
    addressGroup.style.display = "block";
    addressLabel.textContent = "Alamat Pengiriman";
    addressInput.placeholder = "Masukkan alamat lengkap pengiriman...";
    addressInput.required = true;
  } else if (tipe === "Dine-in") {
    addressGroup.style.display = "block";
    addressLabel.textContent = "Nomor Meja";
    addressInput.placeholder = "Contoh: Meja 04";
    addressInput.required = true;
  } else {
    addressGroup.style.display = "none";
    addressInput.required = false;
  }
});

// Sembunyikan toast otomatis setelah 2.5 detik
const toast = document.getElementById("toast");
if (toast && toast.classList.contains("show")) {
  setTimeout(() => toast.classList.remove("show"), 2500);
}