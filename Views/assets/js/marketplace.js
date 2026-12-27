let listings = [];
let orders = [];
let categories = [];
let sellers = [];
let reviews = [];
let enhancedReady = false;
let currentView = "dashboard";
let listingFilter = "All";
let orderFilter = "All";
let searchTerm = "";
let orderSearchTerm = "";
let orderSort = "newest";
let listingSearchTerm = "";
let listingSort = "newest";
let toastTimer;
let confirmAction = null;
let categorySearchTerm = "";
let categorySort = "name-asc";
const t = (text) => window.HBFitnessI18n?.[text] || text;
const locale = document.documentElement.lang === "ar" ? "ar-TN" : "en-GB";

function openConfirm(message, action) {
  confirmAction = action;
  document.getElementById("confirm-message").textContent = message;
  document.getElementById("confirm-modal").classList.remove("hidden");
  document.getElementById("confirm-cancel").focus();
}

document.getElementById("confirm-cancel")?.addEventListener("click", () => {
  confirmAction = null;
  document.getElementById("confirm-modal")?.classList.add("hidden");
});
document.getElementById("confirm-delete")?.addEventListener("click", async () => {
  const action = confirmAction;
  confirmAction = null;
  document.getElementById("confirm-modal")?.classList.add("hidden");
  if (action) await action();
});

const viewTitles = {
  dashboard: ["Overview", "Hello Sophie", "Here’s what’s happening on your marketplace today."].map(t),
  listings: ["Listings", "Listing management", "Browse and manage items published on your marketplace."].map(t),
  orders: ["Orders", "Order tracking", "Track purchases and update their shipping status."].map(t),
  categories: ["Categories", "Catalog categories", "Organize your marketplace catalog."].map(t),
  reviews: ["Reviews", "Customer reviews", "Moderate customer reviews on marketplace listings."].map(t)
};

const escapeHTML = (value) => String(value).replace(/[&<>"']/g, (character) => ({
  "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
}[character]));

const money = (value) => new Intl.NumberFormat(locale, { style: "currency", currency: "EUR", minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(value));
const initials = (name) => name.split(/\s+/).slice(0, 2).map((part) => part.charAt(0)).join("").toUpperCase();
const safeStatusClass = (status) => ({
  "Available": "available", "Pending": "waiting", "Sold": "sold", "Unavailable": "cancelled",
  "To process": "pending", "Shipped": "shipped", "Completed": "done", "Cancelled": "cancelled"
}[status] || "waiting");

function getMarketCsrfToken() {
  return document.querySelector(".market-admin-container")?.getAttribute("data-csrf") || "";
}

async function apiRequest(resource, options = {}) {
  const [resourceName, ...queryParts] = resource.split("&");
  const query = new URLSearchParams({ action: "market_api", resource: resourceName });
  queryParts.forEach((part) => {
    const [key, value] = part.split("=");
    query.set(key, value);
  });
  const method = (options.method || "GET").toUpperCase();
  const headers = { "Accept": "application/json" };
  if (options.body) {
    headers["Content-Type"] = "application/json";
  }
  if (method !== "GET") {
    headers["X-CSRF-Token"] = getMarketCsrfToken();
  }
  const response = await fetch(`index.php?${query.toString()}`, {
    method,
    credentials: "same-origin",
    cache: "no-store",
    headers,
    body: options.body ? JSON.stringify(options.body) : undefined
  });
  let data;
  try {
    data = await response.json();
  } catch (error) {
    throw new Error(t("Invalid PHP response. Check the API configuration."));
  }
  if (!response.ok) throw new Error(data.error || `HTTP error ${response.status}.`);
  return data;
}

async function loadDashboard() {
  try {
    const data = await apiRequest("dashboard");
    enhancedReady = Boolean(data.enhancedReady);
    listings = data.listings;
    orders = data.orders;
    categories = data.categories;
    sellers = Array.isArray(data.sellers) ? data.sellers : [];
    reviews = Array.isArray(data.reviews) ? data.reviews : [];
    document.getElementById("listing-stock-row")?.classList.toggle("hidden", !enhancedReady);
    render();
  } catch (error) {
    console.error("Unable to load marketplace data.", error);
    showToast(error.message);
  }
}

function showToast(message) {
  const toast = document.getElementById("toast");
  toast.textContent = t(message);
  toast.classList.remove("hidden");
  window.clearTimeout(toastTimer);
  toastTimer = window.setTimeout(() => toast.classList.add("hidden"), 3000);
}

function matchesSearch(values) {
  const needle = searchTerm.trim().toLocaleLowerCase(locale);
  return !needle || values.some((value) => String(value).toLocaleLowerCase(locale).includes(needle));
}

function renderStats() {
  const pendingOrders = orders.filter((order) => order.status === "To process").length;
  const activeListings = listings.filter((listing) => listing.status === "Available").length;
  const completedOrders = orders.filter((order) => order.status === "Completed");
  const revenue = completedOrders.reduce((total, order) => total + Number(order.amount), 0);
  const statCards = document.querySelectorAll(".stat-card");
  statCards[0].querySelector(".stat-value").textContent = money(revenue);
  statCards[0].querySelector(".stat-foot .trend").textContent = `${completedOrders.length} ${t("completed")}`;
  statCards[0].querySelector(".stat-foot span:last-child").textContent = t("completed orders");
  statCards[1].querySelector(".stat-foot .trend").textContent = `${orders.length} ${t("orders")}`;
  statCards[1].querySelector(".stat-foot span:last-child").textContent = t("in total");
  statCards[2].querySelector(".stat-foot .trend").textContent = `${activeListings} ${t("live")}`;
  statCards[2].querySelector(".stat-foot span:last-child").textContent = t("available to buy");
  document.getElementById("orders-stat").textContent = orders.length;
  document.getElementById("active-stat").textContent = activeListings;
  document.getElementById("pending-stat").textContent = pendingOrders;
  document.getElementById("listing-nav-count").textContent = activeListings;
  document.getElementById("order-nav-count").textContent = pendingOrders;
  document.getElementById("all-count").textContent = listings.length;
  document.getElementById("all-orders-count").textContent = orders.length;
}

function renderSalesChart() {
  const today = new Date();
  const days = Array.from({ length: 7 }, (_, index) => {
    const date = new Date(today);
    date.setDate(today.getDate() - (6 - index));
    const dateIso = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}-${String(date.getDate()).padStart(2, "0")}`;
    return { date, dateIso, amount: 0 };
  });
  const totals = new Map(days.map((day) => [day.dateIso, day]));
  orders.filter((order) => order.status !== "Cancelled").forEach((order) => {
    const day = totals.get(order.dateIso);
    if (day) day.amount += Number(order.amount);
  });
  const maxAmount = Math.max(1, ...days.map((day) => day.amount));
  const sevenDayRevenue = days.reduce((total, day) => total + day.amount, 0);
  document.querySelector(".chart-summary strong").textContent = money(sevenDayRevenue);
  document.querySelector(".chart-summary .trend").textContent = `${orders.filter((order) => totals.has(order.dateIso)).length} ${t("orders")}`;
  document.querySelectorAll(".bar-item").forEach((barItem, index) => {
    const day = days[index];
    barItem.querySelector(".bar").style.setProperty("--height", `${Math.max(4, day.amount / maxAmount * 90)}%`);
    barItem.querySelector("span").textContent = new Intl.DateTimeFormat(locale, { weekday: "short" }).format(day.date);
    barItem.setAttribute("aria-label", `${barItem.querySelector("span").textContent}: ${money(day.amount)}`);
  });
  document.querySelectorAll(".chart-y-labels span").forEach((label, index) => {
    label.textContent = money(maxAmount * (4 - index) / 4);
  });
}

function renderCategoryRows() {
  const listingCounts = categories.map((category) => ({
    ...category,
    count: listings.filter((listing) => listing.category === category.name).length
  }));
  const maxCount = Math.max(1, ...listingCounts.map((category) => category.count));
  const dashCatsEl = document.getElementById("dashboard-categories");
  dashCatsEl.innerHTML = listingCounts.slice(0, 4).map((category) => `
    <div class="category-row">
      <span class="category-emoji">${escapeHTML(category.icon)}</span>
      <div class="category-info"><strong>${escapeHTML(category.label)}</strong><div class="progress"><span data-hb-width="${Math.max(4, category.count / maxCount * 100)}"></span></div></div>
      <span class="category-amount">${category.count}</span>
    </div>`).join("");
  window.applyHbDynamicStyles?.(dashCatsEl);

  const needle = categorySearchTerm.trim().toLocaleLowerCase(locale);
  const filteredCategories = categories.filter((category) => !needle || [category.name, category.label, category.description].some((value) => String(value).toLocaleLowerCase(locale).includes(needle)));
  filteredCategories.sort((first, second) => {
    const firstCount = listings.filter((listing) => listing.category === first.name).length;
    const secondCount = listings.filter((listing) => listing.category === second.name).length;
    if (categorySort === "name-desc") return String(second.label).localeCompare(String(first.label), locale, { sensitivity: "base" });
    if (categorySort === "count-desc") return secondCount - firstCount;
    if (categorySort === "count-asc") return firstCount - secondCount;
    return String(first.label).localeCompare(String(second.label), locale, { sensitivity: "base" });
  });
  const maxCategoryCount = Math.max(1, ...filteredCategories.map((category) => listings.filter((listing) => listing.category === category.name).length));
  const catCardsEl = document.getElementById("category-cards");
  catCardsEl.innerHTML = filteredCategories.map((category) => {
    const count = listings.filter((listing) => listing.category === category.name).length;
    const percent = Math.max(8, count / maxCategoryCount * 100);
    return `<article class="category-card" data-category-id="${category.id}"><div class="category-card-top"><span class="category-emoji">${escapeHTML(category.icon)}</span><span class="category-card-count"><strong>${count}</strong><small>${t(count === 1 ? "listing" : "listings")}</small></span></div><h3>${escapeHTML(category.label)}</h3><p>${escapeHTML(category.description)}</p><div class="category-progress"><span data-hb-width="${percent}"></span></div><div class="category-actions"><button type="button" data-category-edit="${category.id}" class="category-edit-button">${t("Edit")}</button><button type="button" data-category-delete="${category.id}" class="category-delete-button">${t("Delete")}</button></div></article>`;
  }).join("") + `<div class="category-add-card"><button id="category-add-card-button"><span>+</span><strong>${t("Add category")}</strong><small>${t("Create a new catalog section")}</small></button></div>`;
  window.applyHbDynamicStyles?.(catCardsEl);
  const total = document.getElementById("category-total");
  if (total) total.textContent = `${filteredCategories.length} ${t(filteredCategories.length === 1 ? "category" : "categories")}`;
  document.getElementById("category-add-card-button")?.addEventListener("click", addCategory);
}

function listingRow(listing, index) {
  const thumbHtml = listing.primaryImage
    ? `<span class="product-thumb has-photo"><img src="${escapeHTML(listing.primaryImage)}" alt="${escapeHTML(listing.title)}" loading="lazy"></span>`
    : `<span class="product-thumb tone-${index % 6}">${escapeHTML(listing.icon || "📦")}</span>`;
  const stockMeta = enhancedReady ? ` · ${t("Stock")}: ${Number(listing.stockQuantity ?? 0)}` : "";
  return `<tr>
    <td><div class="listing-cell">${thumbHtml}<span><span class="listing-name">${escapeHTML(listing.title)}</span><span class="listing-meta">${escapeHTML(t(listing.condition || "Good"))}${escapeHTML(stockMeta)}</span></span></div></td>
    <td><span class="seller-cell"><span class="mini-avatar alt-${index % 4}">${escapeHTML(initials(listing.seller))}</span>${escapeHTML(listing.seller)}</span></td>
    <td>${escapeHTML(listing.categoryLabel)}</td><td class="price-cell">${money(listing.price)}</td>
    <td><span class="status ${safeStatusClass(listing.status)}">${escapeHTML(t(listing.status))}</span></td>
    <td><div class="listing-actions"><button type="button" class="listing-edit-button" data-listing-edit="${listing.id}">${t("Edit")}</button><button type="button" class="listing-delete-button" data-listing-delete="${listing.id}">${t("Delete")}</button><button class="row-menu" data-listing-menu="${listing.id}" aria-label="${t("Actions for")} ${escapeHTML(listing.title)}">···</button></div></td>
  </tr>`;
}

function renderListings() {
  const filtered = listings.filter((listing) => {
    const needle = listingSearchTerm.trim().toLocaleLowerCase(locale);
    const matchesListingSearch = !needle || [
      listing.id,
      listing.title,
      listing.seller,
      listing.category,
      listing.categoryLabel,
      listing.price,
      listing.condition,
      listing.status,
      listing.date
    ].some((value) => String(value).toLocaleLowerCase(locale).includes(needle));

    return (listingFilter === "All" || listing.status === listingFilter) &&
      matchesListingSearch &&
      matchesSearch([listing.title, listing.seller, listing.categoryLabel, listing.status]);
  });
  filtered.sort((first, second) => {
    if (listingSort === "oldest") return String(first.date).localeCompare(String(second.date));
    if (listingSort === "price-desc") return Number(second.price) - Number(first.price);
    if (listingSort === "price-asc") return Number(first.price) - Number(second.price);
    if (listingSort === "title-asc") return String(first.title).localeCompare(String(second.title), locale, { sensitivity: "base" });
    if (listingSort === "title-desc") return String(second.title).localeCompare(String(first.title), locale, { sensitivity: "base" });
    if (listingSort === "seller-asc") return String(first.seller).localeCompare(String(second.seller), locale, { sensitivity: "base" });
    return String(second.date).localeCompare(String(first.date));
  });
  document.getElementById("all-listings").innerHTML = filtered.map(listingRow).join("");
  const recent = [...listings].sort((a, b) => b.date.localeCompare(a.date)).slice(0, 4);
  document.getElementById("recent-listings").innerHTML = recent.map(listingRow).join("");
  document.getElementById("listing-empty").classList.toggle("hidden", filtered.length > 0);
  const searchCount = document.getElementById("listing-search-count");
  if (searchCount) searchCount.textContent = `${filtered.length} ${t(filtered.length === 1 ? "result" : "results")}`;
  const clearButton = document.getElementById("listing-search-clear");
  if (clearButton) clearButton.classList.toggle("visible", listingSearchTerm !== "");
  attachListingActions();
}

function renderOrders() {
  const filtered = orders.filter((order) => {
    const needle = orderSearchTerm.trim().toLocaleLowerCase(locale);
    const matchesOrderSearch = !needle || [
      order.reference,
      order.id,
      order.item,
      order.buyer,
      order.date,
      order.dateIso,
      order.amount,
      order.status
    ].some((value) => String(value).toLocaleLowerCase(locale).includes(needle));

    return (orderFilter === "All" || order.status === orderFilter) &&
      matchesOrderSearch &&
      matchesSearch([order.id, order.item, order.buyer, order.status]);
  });
  filtered.sort((first, second) => {
    if (orderSort === "oldest") return String(first.dateIso).localeCompare(String(second.dateIso));
    if (orderSort === "amount-desc") return Number(second.amount) - Number(first.amount);
    if (orderSort === "amount-asc") return Number(first.amount) - Number(second.amount);
    if (orderSort === "buyer-asc") return String(first.buyer).localeCompare(String(second.buyer), locale, { sensitivity: "base" });
    if (orderSort === "buyer-desc") return String(second.buyer).localeCompare(String(first.buyer), locale, { sensitivity: "base" });
    return String(second.dateIso).localeCompare(String(first.dateIso));
  });

  document.getElementById("all-orders").innerHTML = filtered.map((order, index) => `
    <tr>
      <td><span class="order-reference">#${escapeHTML(order.reference)}</span></td>
      <td><span class="order-article"><span class="product-thumb tone-${index % 6}">${escapeHTML(order.icon || "📦")}</span>${escapeHTML(order.item)} <span class="small text-silver">×${Number(order.quantity || 1)}</span></span></td>
      <td><span class="seller-cell"><span class="mini-avatar alt-${index % 4}">${escapeHTML(initials(order.buyer))}</span>${escapeHTML(order.buyer)}</span></td>
      <td>${escapeHTML(order.date)}</td><td class="price-cell">${money(order.amount)}${enhancedReady && order.priceSource === "legacy_migration" ? `<div class="small text-silver">${escapeHTML(t("Legacy est."))}</div>` : ""}</td>
      <td><span class="status ${safeStatusClass(order.status)}">${escapeHTML(t(order.status))}</span></td>
      <td><div class="order-actions"><button type="button" class="order-update-button" data-order-edit="${escapeHTML(order.id)}">${t("Edit")}</button>${order.status === "Completed" || order.status === "Cancelled" ? "" : `<button type="button" class="order-update-button" data-order-update="${escapeHTML(order.id)}">${t(order.status === "To process" ? "Ship" : "Complete")}</button><button type="button" class="order-delete-button" data-order-cancel="${escapeHTML(order.id)}">${t("Cancel")}</button>`}${order.status === "Completed" || order.status === "Shipped" ? "" : `<button type="button" class="order-delete-button" data-order-delete="${escapeHTML(order.id)}">${t("Delete")}</button>`}</div></td>
    </tr>`).join("");
  document.getElementById("order-empty").classList.toggle("hidden", filtered.length > 0);
  const searchCount = document.getElementById("order-search-count");
  if (searchCount) searchCount.textContent = `${filtered.length} ${t(filtered.length === 1 ? "result" : "results")}`;
  const clearButton = document.getElementById("order-search-clear");
  if (clearButton) clearButton.classList.toggle("visible", orderSearchTerm !== "");
}

function renderReviews() {
  const navCount = document.getElementById("review-nav-count");
  if (navCount) navCount.textContent = String(reviews.length);
  const tbody = document.getElementById("reviews-table-body");
  if (!tbody) return;
  if (!reviews.length) {
    tbody.innerHTML = `<tr><td colspan="6" class="empty-state">${escapeHTML(t("No reviews yet."))}</td></tr>`;
    return;
  }
  tbody.innerHTML = reviews.map((rev) => `
    <tr>
      <td><strong>${escapeHTML(rev.listingTitle)}</strong><div class="small text-silver">#${rev.listingId}</div></td>
      <td><strong>${escapeHTML(rev.reviewer)}</strong><div class="small text-silver">${escapeHTML(rev.reviewerEmail)}</div></td>
      <td><span class="badge-pill available">${"★".repeat(Math.max(1, Math.min(5, Number(rev.rating))))} (${Number(rev.rating)}/5)</span></td>
      <td class="hb-review-comment-cell">${escapeHTML(rev.comment)}</td>
      <td>${escapeHTML(String(rev.createdAt).slice(0, 10))}</td>
      <td>
        <button type="button" class="action-btn danger" data-review-delete="${rev.id}">${escapeHTML(t("Delete"))}</button>
      </td>
    </tr>
  `).join("");
}

function render() {
  renderStats();
  renderSalesChart();
  renderCategoryRows();
  renderListings();
  renderOrders();
  renderReviews();
}

function changeView(view) {
  if (!viewTitles[view]) return;
  currentView = view;
  document.querySelectorAll(".view-panel").forEach((panel) => panel.classList.add("hidden"));
  document.getElementById(`${view}-view`).classList.remove("hidden");
  document.querySelectorAll(".nav-link").forEach((button) => button.classList.toggle("active", button.dataset.view === view));
  document.getElementById("breadcrumb-current").textContent = viewTitles[view][0];
  document.getElementById("page-title").textContent = viewTitles[view][1];
  document.getElementById("page-subtitle").textContent = viewTitles[view][2];
  const addButton = document.getElementById("add-listing-button");
  addButton.classList.toggle("hidden", view === "categories" || view === "reviews");
  addButton.innerHTML = `<span class="plus">+</span> ${t(view === "orders" ? "New order" : "New listing")}`;
  document.getElementById("sidebar").classList.remove("open");
  render();
}

function populateSellerOptions(selectedSellerId = null, selectedSellerName = "") {
  const sellerSelect = document.querySelector('#listing-form select[name="sellerId"]');
  if (!sellerSelect) return;
  const options = sellers.map((seller) => ({
    id: Number(seller.id),
    label: `${seller.fullName} (${t(seller.role)})`
  }));
  if (selectedSellerId && !options.some((opt) => opt.id === Number(selectedSellerId))) {
    options.unshift({
      id: Number(selectedSellerId),
      label: `${selectedSellerName || ("#" + selectedSellerId)} (${t("Historical seller")})`
    });
  }
  sellerSelect.innerHTML = options
    .map((opt) => `<option value="${opt.id}">${escapeHTML(opt.label)}</option>`)
    .join("");
  if (selectedSellerId) {
    sellerSelect.value = String(selectedSellerId);
  } else if (sellerSelect.options.length) {
    sellerSelect.selectedIndex = 0;
  }
}

function renderModalGallery(listingId, imgs) {
  const section = document.getElementById("listing-gallery-section");
  const listEl = document.getElementById("modal-gallery-list");
  const countEl = document.getElementById("modal-gallery-count");
  if (!section || !listEl || !countEl) return;
  if (!enhancedReady || !listingId) {
    section.classList.add("hidden");
    return;
  }
  section.classList.remove("hidden");
  const arr = Array.isArray(imgs) ? imgs : [];
  countEl.textContent = String(arr.length);
  if (arr.length === 0) {
    listEl.innerHTML = `<p class="small text-silver mb-0">${escapeHTML(t("No equipment images uploaded yet."))}</p>`;
    return;
  }
  listEl.innerHTML = arr.map((img, i) => `
    <div class="modal-gallery-card">
      <img src="${escapeHTML(img.imagePath)}" alt="Image ${i + 1}">
      <div class="modal-gallery-card-actions">
        ${img.isPrimary ? `<span class="small text-coral fw-semibold">${escapeHTML(t("Primary"))}</span>` : `<button type="button" class="btn btn-hb-outline btn-sm py-0 px-1" data-gal-primary="${img.id}">${escapeHTML(t("Primary"))}</button>`}
        ${i > 0 ? `<button type="button" class="btn btn-hb-outline btn-sm py-0 px-1" data-gal-left="${img.id}" aria-label="${escapeHTML(t("Move left"))}">←</button>` : ""}
        <button type="button" class="btn btn-hb-danger btn-sm py-0 px-1" data-gal-del="${img.id}">×</button>
      </div>
    </div>
  `).join("");
}

function openListingModal() {
  const categorySelect = document.querySelector('#listing-form select[name="category"]');
  categorySelect.innerHTML = categories.map((category) => `<option value="${escapeHTML(category.name)}">${escapeHTML(category.label)}</option>`).join("");
  const form = document.getElementById("listing-form");
  form.reset();
  if (form.elements.stockQuantity) form.elements.stockQuantity.value = "1";
  if (form.elements.status) form.elements.status.value = "Available";
  renderModalGallery(0, []);
  populateSellerOptions(null, "");
  document.getElementById("listing-modal").classList.remove("hidden");
  document.querySelector('#listing-form input[name="title"]').focus();
}

function closeListingModal() {
  document.getElementById("listing-modal").classList.add("hidden");
  document.querySelector('#listing-form input[name="listing_id"]').value = "";
  renderModalGallery(0, []);
  document.getElementById("modal-title").textContent = t("Create a listing");
}

function openOrderModal(order = null) {
  const form = document.getElementById("order-form");
  const availableListings = listings.filter((listing) => listing.status === "Available");
  const editableListings = order
    ? [...availableListings, ...listings.filter((listing) => listing.id === order.listingId)].filter((listing, index, all) => all.findIndex((item) => item.id === listing.id) === index)
    : availableListings;
  const listingSelect = form.elements.listingId;
  listingSelect.innerHTML = editableListings.length
    ? editableListings.map((listing) => `<option value="${listing.id}">${escapeHTML(listing.title)} - ${money(listing.price)}</option>`).join("")
    : `<option value="">${t("No available listing")}</option>`;
  form.reset();
  form.elements.orderId.value = order ? String(order.id) : "";
  document.querySelector(".create-order-only").classList.toggle("hidden", Boolean(order));
  document.getElementById("order-modal-title").textContent = t(order ? "Edit order" : "Create order");
  document.getElementById("order-submit-button").textContent = t(order ? "Save changes" : "Create order");
  if (order) {
    const matchingListing = [...availableListings, ...listings.filter((listing) => listing.id === order.listingId)].find((listing, index, all) => all.findIndex((item) => item.id === listing.id) === index);
    if (matchingListing) listingSelect.value = String(matchingListing.id);
    form.elements.buyerName.value = order.buyer;
    form.elements.orderStatus.value = order.status;
  } else if (listingSelect.options.length) {
    listingSelect.selectedIndex = 0;
  }
  document.getElementById("order-modal").classList.remove("hidden");
  form.elements.buyerName.focus();
}

function openListingEdit(listing) {
  const form = document.getElementById("listing-form");
  const categorySelect = form.querySelector('select[name="category"]');
  categorySelect.innerHTML = categories.map((category) => `<option value="${escapeHTML(category.name)}">${escapeHTML(category.label)}</option>`).join("");
  form.elements.listing_id.value = String(listing.id);
  form.elements.title.value = listing.title;
  form.elements.category.value = listing.category;
  form.elements.price.value = String(listing.price);
  form.elements.condition.value = listing.condition;
  if (form.elements.stockQuantity) form.elements.stockQuantity.value = String(listing.stockQuantity ?? 1);
  if (form.elements.status) form.elements.status.value = listing.status || "Available";
  populateSellerOptions(listing.sellerId, listing.seller);
  renderModalGallery(listing.id, listing.images || []);
  document.getElementById("modal-title").textContent = t("Edit listing");
  document.getElementById("listing-modal").classList.remove("hidden");
  form.elements.title.focus();
}

function attachListingActions() {
  document.querySelectorAll("[data-listing-edit]").forEach((button) => {
    button.addEventListener("click", () => {
      const listing = listings.find((item) => item.id === Number(button.dataset.listingEdit));
      if (listing) openListingEdit(listing);
    });
  });

  document.querySelectorAll("[data-listing-delete]").forEach((button) => {
    button.addEventListener("click", async () => {
      const listing = listings.find((item) => item.id === Number(button.dataset.listingDelete));
      if (!listing) return;
      openConfirm(`Delete "${listing.title}"?`, async () => {
        try {
        await apiRequest(`listings&id=${listing.id}`, { method: "DELETE" });
        await loadDashboard();
          showToast("Listing deleted.");
        } catch (error) {
          showToast(error.message);
        }
      });
    });
  });

  document.querySelectorAll("[data-listing-menu]").forEach((button) => {
    button.addEventListener("click", () => {
      const listing = listings.find((item) => item.id === Number(button.dataset.listingMenu));
      if (!listing) return;
      const options = listing.status === "Available"
        ? [["edit", "Edit"], ["sold", "Mark as sold"], ["hold", "Put on hold"], ["delete", "Delete"]]
        : [["edit", "Edit"], ["relist", "Relist"], ["delete", "Delete"]];
      const menu = document.createElement("div");
      menu.className = "row-action-menu";
      menu.innerHTML = options.map(([action, label]) => `<button type="button" data-action="${action}">${t(label)}</button>`).join("");
      button.parentElement.querySelector(".row-action-menu")?.remove();
      button.parentElement.appendChild(menu);
      menu.querySelectorAll("button").forEach((optionButton) => optionButton.addEventListener("click", async () => {
        const action = optionButton.dataset.action;
        try {
          if (action === "edit") {
            openListingEdit(listing);
            return;
          }
          if (action === "delete") {
            openConfirm(`${t("Delete")} "${listing.title}"?`, async () => {
              await apiRequest(`listings&id=${listing.id}`, { method: "DELETE" });
              await loadDashboard();
              showToast(t("Listing deleted."));
            });
            return;
          } else {
            const status = action === "sold" ? "Sold" : action === "hold" ? "Pending" : "Available";
            await apiRequest(`listings&id=${listing.id}`, { method: "PATCH", body: { status } });
          }
          await loadDashboard();
          if (action !== "delete") showToast(t("Listing status updated."));
        } catch (error) {
          console.error("Unable to update listing.", error);
          showToast(error.message);
        }
      }));
      const dismiss = (event) => {
        if (!menu.contains(event.target) && event.target !== button) {
          menu.remove();
          document.removeEventListener("click", dismiss);
        }
      };
      setTimeout(() => document.addEventListener("click", dismiss), 0);
    });
  });
}

function openCategoryModal(category = null) {
  const modal = document.getElementById("category-modal");
  const form = document.getElementById("category-form");
  form.elements.category_id.value = category ? String(category.id) : "";
  form.elements.name.value = category ? category.name : "";
  document.getElementById("category-modal-title").textContent = t(category ? "Edit category" : "Create category");
  document.querySelector("#category-form button[type='submit']").textContent = t(category ? "Save changes" : "Add category");
  modal.classList.remove("hidden");
  form.elements.name.focus();
}

function editCategory(category) {
  openCategoryModal(category);
}

async function deleteCategory(category) {
  openConfirm(`Delete the category "${category.name}"?`, async () => {
  try {
    await apiRequest(`categories&id=${category.id}`, { method: "DELETE" });
    await loadDashboard();
    showToast("Category deleted.");
  } catch (error) {
    showToast(error.message);
  }
  });
}

async function addCategory() {
  openCategoryModal();
}

document.querySelectorAll("[data-view]").forEach((button) => button.addEventListener("click", () => changeView(button.dataset.view)));
document.getElementById("add-listing-button").addEventListener("click", () => {
  if (currentView === "orders") openOrderModal();
  else openListingModal();
});
document.querySelectorAll("[data-close-modal]").forEach((button) => button.addEventListener("click", closeListingModal));
document.getElementById("listing-modal").addEventListener("click", (event) => {
  if (event.target.id === "listing-modal") closeListingModal();
});
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape") closeListingModal();
  if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === "k") {
    event.preventDefault();
    document.getElementById("global-search").focus();
  }
});

document.getElementById("order-form").addEventListener("submit", async (event) => {
  event.preventDefault();
  const formData = new FormData(event.currentTarget);
  const listingId = Number(formData.get("listingId"));
  const buyerName = String(formData.get("buyerName") || "").trim();
  const buyerEmail = String(formData.get("buyerEmail") || "").trim();
  const orderId = String(formData.get("orderId") || "");
  if (!Number.isInteger(listingId) || listingId < 1 || !buyerName || buyerName.length > 100 || (!orderId && (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(buyerEmail) || buyerEmail.length > 120))) {
    showToast(t("Select an available listing and enter a valid buyer name and email."));
    return;
  }
  try {
    if (orderId) {
      await apiRequest(`orders&id=${orderId}`, { method: "PATCH", body: { listingId, buyerName, status: String(formData.get("orderStatus") || "") } });
      showToast(t("Order updated."));
    } else {
      const quantity = Number(formData.get("quantity") || 1);
      if (!Number.isInteger(quantity) || quantity < 1 || quantity > 10) {
        showToast(t("Order quantity must be a whole number between 1 and 10."));
        return;
      }
      await apiRequest("orders", { method: "POST", body: { listingId, buyerName, buyerEmail, quantity } });
      showToast(t("Order created."));
    }
    document.getElementById("order-modal").classList.add("hidden");
    await loadDashboard();
    changeView("orders");
  } catch (error) {
    showToast(error.message);
  }
});

document.querySelectorAll("[data-close-order-modal]").forEach((button) => {
  button.addEventListener("click", () => document.getElementById("order-modal").classList.add("hidden"));
});

document.getElementById("category-search").addEventListener("input", (event) => {
  categorySearchTerm = event.target.value;
  document.getElementById("category-search-clear").classList.toggle("visible", categorySearchTerm !== "");
  renderCategoryRows();
});
document.getElementById("category-sort").addEventListener("change", (event) => {
  categorySort = event.target.value;
  renderCategoryRows();
});

document.getElementById("category-search-clear").addEventListener("click", () => {
  categorySearchTerm = "";
  document.getElementById("category-search").value = "";
  document.getElementById("category-search").focus();
  renderCategoryRows();
});

document.getElementById("reviews-table-body")?.addEventListener("click", (event) => {
  const delBtn = event.target.closest("[data-review-delete]");
  if (!delBtn) return;
  const revId = Number(delBtn.dataset.reviewDelete);
  const rev = reviews.find((item) => item.id === revId);
  if (!rev) return;
  openConfirm(`${t("Delete review by")} ${rev.reviewer}?`, async () => {
    try {
      await apiRequest(`reviews&id=${revId}`, { method: "DELETE" });
      await loadDashboard();
      showToast(t("Review deleted."));
    } catch (error) {
      showToast(error.message);
    }
  });
});

document.getElementById("category-cards").addEventListener("click", (event) => {
  const editButton = event.target.closest("[data-category-edit]");
  const deleteButton = event.target.closest("[data-category-delete]");
  if (editButton) {
    const category = categories.find((item) => item.id === Number(editButton.dataset.categoryEdit));
    if (category) editCategory(category);
  }
  if (deleteButton) {
    const category = categories.find((item) => item.id === Number(deleteButton.dataset.categoryDelete));
    if (category) deleteCategory(category);
  }
});

document.getElementById("category-form").addEventListener("submit", async (event) => {
  event.preventDefault();
  const formData = new FormData(event.currentTarget);
  const categoryId = String(formData.get("category_id") || "");
  const name = String(formData.get("name") || "").trim();
  if (!name || name.length > 60 || /[<>]/.test(name)) {
    showToast(t("Category name must contain 1 to 60 valid characters."));
    return;
  }
  if (!categoryId && categories.some((category) => category.name.toLocaleLowerCase(locale) === name.toLocaleLowerCase(locale))) {
    showToast(t("This category already exists."));
    return;
  }
  try {
    await apiRequest(categoryId ? `categories&id=${categoryId}` : "categories", {
      method: categoryId ? "PATCH" : "POST",
      body: { name }
    });
    document.getElementById("category-modal").classList.add("hidden");
    await loadDashboard();
    showToast(t(categoryId ? "Category updated." : "Category added to the catalog."));
  } catch (error) {
    showToast(error.message);
  }
});

document.querySelectorAll("[data-close-category-modal]").forEach((button) => {
  button.addEventListener("click", () => document.getElementById("category-modal").classList.add("hidden"));
});

document.getElementById("listing-form").addEventListener("submit", async (event) => {
  event.preventDefault();
  const formData = new FormData(event.currentTarget);
  const listing = {
    title: String(formData.get("title")).trim(),
    category: String(formData.get("category")),
    price: Number(formData.get("price")),
    sellerId: Number(formData.get("sellerId") || 0),
    condition: String(formData.get("condition")),
    status: String(formData.get("status") || "Available"),
    stockQuantity: enhancedReady ? Number(formData.get("stockQuantity") ?? 1) : 1
  };
  if (!listing.title || listing.title.length > 120 || /[<>]/.test(listing.title) || !listing.category || !Number.isInteger(listing.sellerId) || listing.sellerId < 1 || !Number.isFinite(listing.price) || listing.price <= 0 || listing.price > 999999.99) {
    showToast(t("Check the listing details: title, seller and valid price are required."));
    return;
  }
  if (enhancedReady && (!Number.isInteger(listing.stockQuantity) || listing.stockQuantity < 0 || listing.stockQuantity > 10000)) {
    showToast(t("Stock quantity must be between 0 and 10,000."));
    return;
  }
  try {
    const listingId = String(formData.get("listing_id") || "");
    if (listingId) {
      await apiRequest(`listings&id=${listingId}`, { method: "PATCH", body: listing });
      closeListingModal();
      await loadDashboard();
      changeView("listings");
      showToast(t("Listing updated."));
      return;
    }
    await apiRequest("listings", { method: "POST", body: listing });
    closeListingModal();
    await loadDashboard();
    changeView("listings");
    showToast(t("Your listing has been published."));
  } catch (error) {
    console.error("Unable to publish listing.", error);
    showToast(error.message);
  }
});

// E06 Backoffice Modal Gallery Controls
document.getElementById("modal-gallery-upload-btn")?.addEventListener("click", async () => {
  const lid = Number(document.querySelector('#listing-form input[name="listing_id"]')?.value || 0);
  const input = document.getElementById("modal-gallery-upload-input");
  if (!lid || !input || !input.files || input.files.length === 0) {
    showToast(t("Select at least one JPEG, PNG, or WebP image."));
    return;
  }
  const fd = new FormData();
  for (const f of input.files) fd.append("images[]", f);
  try {
    const resp = await fetch(`index.php?action=market_api&resource=listing_images&id=${lid}`, {
      method: "POST",
      credentials: "same-origin",
      headers: { "X-CSRF-Token": getMarketCsrfToken(), "Accept": "application/json" },
      body: fd
    });
    const data = await resp.json();
    if (!resp.ok) throw new Error(data.error || "Upload failed.");
    input.value = "";
    renderModalGallery(lid, data.images || []);
    await loadDashboard();
    showToast(t("Equipment images uploaded."));
  } catch (err) {
    showToast(err.message);
  }
});

document.getElementById("modal-gallery-list")?.addEventListener("click", async (event) => {
  const lid = Number(document.querySelector('#listing-form input[name="listing_id"]')?.value || 0);
  if (!lid) return;
  const primBtn = event.target.closest("[data-gal-primary]");
  const leftBtn = event.target.closest("[data-gal-left]");
  const delBtn = event.target.closest("[data-gal-del]");
  try {
    if (primBtn) {
      const res = await apiRequest(`listing_images&id=${lid}`, { method: "PATCH", body: { op: "set_primary", imageId: Number(primBtn.dataset.galPrimary) } });
      renderModalGallery(lid, res.images || []);
      await loadDashboard();
      showToast(t("Primary image updated."));
    } else if (leftBtn) {
      const cur = listings.find((x) => x.id === lid);
      const ids = (cur?.images || []).map((x) => Number(x.id));
      const idx = ids.indexOf(Number(leftBtn.dataset.galLeft));
      if (idx > 0) {
        [ids[idx - 1], ids[idx]] = [ids[idx], ids[idx - 1]];
        const res = await apiRequest(`listing_images&id=${lid}`, { method: "PATCH", body: { op: "reorder", orderedIds: ids } });
        renderModalGallery(lid, res.images || []);
        await loadDashboard();
        showToast(t("Gallery order updated."));
      }
    } else if (delBtn) {
      const res = await apiRequest(`listing_images&id=${lid}&image_id=${Number(delBtn.dataset.galDel)}`, { method: "DELETE" });
      renderModalGallery(lid, res.images || []);
      await loadDashboard();
      showToast(t("Image deleted."));
    }
  } catch (err) {
    showToast(err.message);
  }
});

document.getElementById("listing-search").addEventListener("input", (event) => {
  listingSearchTerm = event.target.value;
  renderListings();
});
document.getElementById("listing-search-clear").addEventListener("click", () => {
  listingSearchTerm = "";
  document.getElementById("listing-search").value = "";
  document.getElementById("listing-search").focus();
  renderListings();
});
document.getElementById("listing-sort").addEventListener("change", (event) => {
  listingSort = event.target.value;
  renderListings();
});

document.querySelectorAll("#listing-filters .filter-tab").forEach((button) => button.addEventListener("click", () => {
  listingFilter = button.dataset.filter;
  document.querySelectorAll("#listing-filters .filter-tab").forEach((tab) => tab.classList.toggle("active", tab === button));
  renderListings();
}));
document.getElementById("order-search").addEventListener("input", (event) => {
  orderSearchTerm = event.target.value;
  renderOrders();
});
document.getElementById("order-sort").addEventListener("change", (event) => {
  orderSort = event.target.value;
  renderOrders();
});

document.getElementById("order-search-clear").addEventListener("click", () => {
  orderSearchTerm = "";
  document.getElementById("order-search").value = "";
  document.getElementById("order-search").focus();
  renderOrders();
});

document.querySelectorAll("#order-filters .filter-tab").forEach((button) => button.addEventListener("click", () => {
  orderFilter = button.dataset.filter;
  document.querySelectorAll("#order-filters .filter-tab").forEach((tab) => tab.classList.toggle("active", tab === button));
  renderOrders();
}));

document.getElementById("all-orders").addEventListener("click", async (event) => {
  const editButton = event.target.closest("[data-order-edit]");
  if (editButton) {
    const order = orders.find((item) => item.id === Number(editButton.dataset.orderEdit));
    if (order) openOrderModal(order);
    return;
  }

  const cancelButton = event.target.closest("[data-order-cancel]");
  if (cancelButton) {
    const order = orders.find((item) => item.id === Number(cancelButton.dataset.orderCancel));
    if (!order) return;
    openConfirm(`Cancel order ${order.reference}?`, async () => {
      try {
        await apiRequest(`orders&id=${order.id}`, { method: "PATCH", body: { status: "Cancelled" } });
        await loadDashboard();
        showToast(t("Order cancelled."));
      } catch (error) {
        showToast(error.message);
      }
    });
    return;
  }

  const deleteButton = event.target.closest("[data-order-delete]");
  if (deleteButton) {
    const order = orders.find((item) => item.id === Number(deleteButton.dataset.orderDelete));
    if (!order) return;
    openConfirm(`Delete order ${order.reference}?`, async () => {
    try {
      await apiRequest(`orders&id=${order.id}`, { method: "DELETE" });
      await loadDashboard();
      showToast(t("Order deleted."));
    } catch (error) {
      showToast(error.message);
    }
    });
    return;
  }

  const updateButton = event.target.closest("[data-order-update]");
  if (updateButton) {
    const order = orders.find((item) => item.id === Number(updateButton.dataset.orderUpdate));
    if (!order) return;
    const status = order.status === "To process" ? "Shipped" : "Completed";
    try {
      await apiRequest(`orders&id=${order.id}`, { method: "PATCH", body: { status } });
      await loadDashboard();
      showToast(`${t("Order")} ${order.reference} ${t("updated")}: ${t(status)}.`);
    } catch (error) {
      showToast(error.message);
    }
    return;
  }

  /* Compatibility with legacy menu markup. */
  const button = event.target.closest("[data-order-action]");
  if (!button) return;
  const order = orders.find((item) => item.id === Number(button.dataset.orderAction));
  if (!order) return;
  const status = order.status === "To process" ? "Shipped" : order.status === "Shipped" ? "Completed" : null;
  if (status) {
    try {
      await apiRequest(`orders&id=${order.id}`, { method: "PATCH", body: { status } });
      await loadDashboard();
      showToast(`${t("Order")} ${order.reference} ${t("updated")}: ${t(status)}.`);
    } catch (error) {
      console.error("Unable to update order.", error);
      showToast(error.message);
    }
    return;
  }
  openConfirm(`Delete order ${order.reference}?`, async () => {
    try {
      await apiRequest(`orders&id=${order.id}`, { method: "DELETE" });
      await loadDashboard();
      showToast(t("Order deleted."));
    } catch (error) {
      showToast(error.message);
    }
  });
});

document.getElementById("global-search")?.addEventListener("input", (event) => {
  searchTerm = event.target.value;
  renderListings();
  renderOrders();
});
document.getElementById("mobile-menu")?.addEventListener("click", () => document.getElementById("sidebar")?.classList.toggle("open"));
document.getElementById("add-category-button")?.addEventListener("click", addCategory);
document.getElementById("export-orders")?.addEventListener("click", () => {
  const rows = [["Order", "Item", "Buyer", "Date", "Amount", "Status"].map(t), ...orders.map((order) => [order.id, order.item, order.buyer, order.date, order.amount, t(order.status)])];
  const csv = rows.map((row) => row.map((value) => `"${String(value).replace(/"/g, '""')}"`).join(",")).join("\r\n");
  const link = document.createElement("a");
  link.href = URL.createObjectURL(new Blob(["\uFEFF" + csv], { type: "text/csv;charset=utf-8" }));
  link.download = "atelier-market-orders.csv";
  link.click();
  URL.revokeObjectURL(link.href);
  showToast("Orders exported.");
});

const today = new Date();
const currentDateElement = document.getElementById("current-date");
if (currentDateElement) {
  currentDateElement.textContent = new Intl.DateTimeFormat(locale, { weekday: "long", day: "numeric", month: "long", year: "numeric" }).format(today).toLocaleUpperCase(locale);
}
loadDashboard();
