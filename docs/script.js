document.getElementById("year").textContent = new Date().getFullYear();
const docs = [
  [
    "Customer experience",
    "Product discovery",
    "Browse categories, subcategories, brands and products; search the catalogue and open product details and reviews.",
    "products-discovery.png",
  ],
  [
    "Customer experience",
    "Cart & checkout",
    "Add or remove items from the cart, manage delivery addresses, select payment methods and place orders.",
    "cart-checkout.png",
  ],
  [
    "Customer experience",
    "Account & orders",
    "Register and sign in, manage profile and addresses, review orders, track progress, access invoices and submit ratings.",
    "account-orders.png",
  ],
  [
    "Customer experience",
    "All products & filters",
    "Explore the full product catalogue and narrow your search using price, categories and brands.",
    "product-list.png",
  ],
  [
    "Admin panel",
    "Dashboard & reports",
    "Review operational summaries, wallet and stock views, and transaction reporting from the central admin workspace.",
    "dashboard.png",
  ],
  [
    "Admin panel",
    "Category management",
    "Organise your product catalogue by adding, editing and arranging categories from one screen.",
    "categories.png",
  ],
  [
    "Admin panel",
    "Variants, stock & barcodes",
    "Maintain attributes, values and variants, update stock, configure store product settings and print product barcodes.",
    "product-new.png",
  ],
  [
    "Admin panel",
    "Stores & POS Management",
    "Maintain stores and POS users, view and print offer letters, and review orders and invoices.",
    "pos-man.png",
  ],
  [
    "Admin panel",
    "Online & store orders",
    "Review orders, update statuses, assign delivery staff, manage store orders and access invoices and barcodes.",
    "admin-orders.png",
  ],
  [
    "Admin panel",
    "Customers, suppliers & buyers",
    "Review customer accounts, carts and orders; maintain supplier and buyer records and their assigned roles.",
    "admin-supplier.png",
  ],
  [
    "Admin panel",
    "Offers & merchandising",
    "Configure discounts, offers, sliders, promotional sections, recommended products and display positions.",
    "taxes.png",
  ],
  [
    "Admin panel",
    "Content, leads & support",
    "Manage CMS content, FAQs, policies, email templates and leads; update lead status and review available details.",
    "cms.png",
  ],
  [
    "Admin panel",
    "Masters & settings",
    "Maintain locations, tax, order statuses, roles, payment methods, card types, courier and platform settings.",
    "admin-settings.png",
  ],
  [
    "POS workspace",
    "Dashboard & sales",
    "View order counts for today, this week and this month, with date-filtered revenue, average sale and pending orders.",
    "pos-dashboard.png",
  ],
  [
    "POS workspace",
    "Counter orders & billing",
    "Search products, create orders, update order items, review bills and record payments, including the available Razorpay flow.",
    "orders.png",
  ],
  [
    "POS workspace",
    "Customer orders",
    "Store staff can review customer orders, delivery status and receipts.",
    "bolling.png",
  ],
  [
    "POS workspace",
    "Staff, tasks & salary",
    "Manage staff profiles, tasks, salary advances and salary lists; generate offer letters and use available salary email actions.",
    "staffs.png",
  ],
  [
    "POS workspace",
    "Leave & policies",
    "Submit and review leave requests and access staff policies from the POS workspace.",
    "leaves.png",
  ],
];
// Locations follow the admin sidebar and the available customer/POS routes.
const moduleDetails = {
  "Product discovery": ["Admin: Catalog → Category, Sub Category, Brands & Products; Summer Section", ["Create the category and subcategory, then assign them to a product.", "Set the product price, image and status; check its storefront listing.", "Use Summer Section to manage featured collection details and position."]],
  "Cart & checkout": ["Customer: Cart & checkout · Admin: Management → Users / Payment Method; Order Management → Order", ["Customer adds products, checks quantities and selects an address and payment method.", "Admin can review a customer's cart under Management → Users and check the resulting order under Order Management → Order.", "Verify payment status with the payment provider before fulfilling the order."]],
  "Account & orders": ["Admin: Management → Users; Order Management → Order", ["Open a customer record to review available cart and order information.", "Find the order in Order Management to review its status and invoice.", "Customers manage their profile, addresses and order history after signing in."]],
  "Wallet, loyalty & offers": ["Admin: Management → Points; Catalog → Offers", ["Review the points configuration and active offers before promoting them.", "Signed-in customers can view wallet and loyalty information where available.", "Check account balances and offer eligibility when resolving a customer query."]],
  "Dashboard & reports": ["Admin: Dashboard; Reports → Transaction", ["Open Dashboard for the available business summaries.", "Open Reports → Transaction to review transaction records.", "Use the wallet and stock views when investigating balances or inventory."]],
  "Category management": ["Admin: Catalog → Category", ["Select Add to create a category, or Edit to update an existing one.", "Use the status control to manage category visibility and drag rows to change their display order.", "Search the category list or use Export to download category records."]],
  "Variants, stock & barcodes": ["Admin: Catalog → Attributes / Attribute Values / Products / Product Barcodes", ["Create the attributes and values needed for product variants.", "Open the relevant product to manage stock, store settings and supported variants.", "Use Product Barcodes to select and print the required labels."]],
  "Stores & POS users": ["Admin: Catalog → Stores; Pos Management → Pos / Orders / Pos Orders", ["Add or edit a store and verify its details.", "Open Pos Management → Pos to maintain POS user records and assigned store information.", "Select Offer Letter on a POS user record to view and print their offer letter.", "Review store orders or POS orders from their respective menus."]],
  "Online & store orders": ["Admin: Order Management → Order / Barcode; Pos Management → Orders / Pos Orders", ["Open the appropriate order list and check the items, customer, amount and payment status.", "Update the status only after the corresponding fulfilment step.", "Use the available invoice and barcode options; store and POS orders have separate lists."]],
  "Customers, suppliers & buyers": ["Admin: Management → Users; Partners → Supplier", ["Open Users to review customer records, carts and orders.", "Open Partners → Supplier to maintain supplier information.", "Buyer management has backend routes; confirm whether its screen is enabled in your deployment."]],
  "Offers & merchandising": ["Admin: Catalog → Discounts / Offers; Settings → Slider / Promotional; Summer Section", ["Set up discounts or offers and review their details before activation.", "Update sliders and promotional content through Settings.", "Review featured collection positions in Summer Section and verify the customer storefront."]],
  "Content, leads & support": ["Admin: Settings → CMS / FAQ / Policy / Email Template", ["Edit the relevant CMS page or FAQ and review its content before saving.", "Maintain policy and email template content from their Settings menus.", "Lead-management routes are present; confirm that the relevant screen is available to your account."]],
  "Masters & settings": ["Admin: Master → Role / Status / Locations; Catalog → Taxes; Management → Payment Method", ["Maintain roles, statuses and location records under Master.", "Manage tax and payment method records in their respective menus.", "Check parent location and business settings carefully before saving changes."]],
  "Dashboard & sales": ["POS: Dashboard", ["Sign in through the POS login and verify the assigned store.", "Review the available order counts and sales information.", "Use date controls where available to inspect the relevant period."]],
  "Counter orders & billing": ["POS: Order / Bills", ["Open Order, search for products and create the customer's order.", "Review quantities and the bill before recording payment.", "Confirm the payment result and provide the available bill or receipt."]],
  "Products & store stock": ["POS: Product / Stock / Store Orders", ["Check product availability and stock for the current store.", "Create a store product order when replenishment is required.", "Review the order history and download the available bill."]],
  "Staff, tasks & salary": ["POS: Staff / Staff Tasks / Salary List", ["Add or update staff information for the store.", "Open a staff record to manage tasks and salary advances.", "Review salary information and available offer-letter or salary actions before use."]],
};
const customerHighlights = {
  "Product discovery": ["Browse categories", "Search products", "Explore brands", "View reviews"],
  "Cart & checkout": ["Manage cart", "Update quantities", "Select address", "Choose payment"],
  "Account & orders": ["Manage profile", "Saved addresses", "Track orders", "View invoices"],
  "All products & filters": ["All products", "Price range", "Browse categories", "Shop by brand"],
};
const list = document.getElementById("documentation-list");
const viewer = document.createElement("dialog");
viewer.className = "screenshot-viewer";
viewer.setAttribute("aria-label", "Screenshot preview");
const viewerHeader = document.createElement("div");
viewerHeader.className = "viewer-header";
const viewerTitle = document.createElement("strong");
const viewerClose = document.createElement("button");
viewerClose.type = "button";
viewerClose.textContent = "Close ×";
viewerClose.addEventListener("click", () => viewer.close());
const viewerImage = document.createElement("img");
viewerHeader.append(viewerTitle, viewerClose);
viewer.append(viewerHeader, viewerImage);
document.body.appendChild(viewer);
viewer.addEventListener("click", (event) => {
  if (event.target === viewer) viewer.close();
});
let group = "";
docs.sort(
  (a, b) =>
    ["Customer experience", "Admin panel", "POS workspace"].indexOf(a[0]) -
    ["Customer experience", "Admin panel", "POS workspace"].indexOf(b[0]),
);
docs.forEach(([category, title, description, image], index) => {
  if (category !== group) {
    group = category;
    const heading = document.createElement("h3");
    heading.className = "doc-group";
    heading.textContent = category;
    list.appendChild(heading);
  }
  const article = document.createElement("article");
  article.className = "doc-module reveal";
  const copy = document.createElement("div");
  copy.className = "doc-copy";
  const number = document.createElement("span");
  number.className = "doc-number";
  number.textContent = String(index + 1).padStart(2, "0") + " / " + category;
  const heading = document.createElement("h4");
  heading.textContent = title;
  const paragraph = document.createElement("p");
  paragraph.textContent = description;
  copy.append(number, heading, paragraph);
  const detail = moduleDetails[title];
  if (category === "Admin panel" && detail) {
    const info = document.createElement("div");
    info.className = "module-details";
    const location = document.createElement("p");
    location.className = "module-location";
    const label = document.createElement("strong");
    label.textContent = "WHERE TO FIND IT";
    const value = document.createElement("span");
    value.textContent = detail[0];
    location.append(label, value);
    const stepsLabel = document.createElement("strong");
    stepsLabel.className = "module-steps-label";
    stepsLabel.textContent = "HOW IT WORKS";
    const steps = document.createElement("ol");
    detail[1].forEach((text) => {
      const item = document.createElement("li");
      item.textContent = text;
      steps.appendChild(item);
    });
    info.append(location, stepsLabel, steps);
    copy.appendChild(info);
  }
  if (category === "Customer experience" && customerHighlights[title]) {
    const highlights = document.createElement("div");
    highlights.className = "customer-highlights";
    highlights.setAttribute("aria-label", "Feature highlights");
    customerHighlights[title].forEach((text) => {
      const item = document.createElement("span");
      item.className = "customer-highlight";
      item.textContent = text;
      highlights.appendChild(item);
    });
    copy.appendChild(highlights);
  }
  const shot = document.createElement("div");
  shot.className = "doc-shot";
  const img = document.createElement("img");
  img.alt = title + " screenshot";
  img.loading = "lazy";
  const placeholder = document.createElement("div");
  placeholder.className = "doc-placeholder";
  placeholder.hidden = true;
  const placeholderTitle = document.createElement("strong");
  placeholderTitle.textContent = "Screenshot coming soon";
  const placeholderName = document.createElement("small");
  placeholderName.textContent = category === "POS workspace" ? "Add img/" + image : title;
  placeholder.append(placeholderTitle, placeholderName);
  const preview = document.createElement("button");
  preview.type = "button";
  preview.className = "screenshot-open";
  preview.textContent = "View full screenshot ↗";
  preview.setAttribute("aria-label", "View full screenshot: " + title);
  preview.hidden = true;
  preview.addEventListener("click", () => {
    viewerTitle.textContent = title;
    viewerImage.src = img.src;
    viewerImage.alt = img.alt;
    viewer.showModal();
  });
  img.addEventListener("load", () => {
    img.hidden = false;
    placeholder.hidden = true;
    preview.hidden = false;
  });
  img.addEventListener("error", () => {
    img.hidden = true;
    placeholder.hidden = false;
  });
  img.src = "img/" + image;
  shot.append(img, placeholder, preview);
  article.append(copy, shot);
  list.appendChild(article);
});
if (
  !window.matchMedia("(prefers-reduced-motion: reduce)").matches &&
  "IntersectionObserver" in window
) {
  const observer = new IntersectionObserver(
    (entries) =>
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add("visible");
          observer.unobserve(entry.target);
        }
      }),
    { threshold: 0.08 },
  );
  document
    .querySelectorAll(".reveal")
    .forEach((item) => observer.observe(item));
} else {
  document
    .querySelectorAll(".reveal")
    .forEach((item) => item.classList.add("visible"));
}
