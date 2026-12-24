document.getElementById('year').textContent = new Date().getFullYear();
const docs = [
['Customer experience','Product discovery','Browse categories, subcategories, brands and products; search the catalogue and open product details and reviews.','customer-catalogue'],
['Customer experience','Cart & checkout','Add or remove items from the cart, manage delivery addresses, select payment methods and place orders.','customer-checkout'],
['Customer experience','Account & orders','Register and sign in, manage profile and addresses, review orders, track progress, access invoices and submit ratings.','customer-orders'],
['Customer experience','Wallet, loyalty & offers','View wallet and loyalty points, redeem available balances, explore offers and manage available cards and pay-later applications.','customer-wallet'],
['Admin panel','Dashboard & reports','Review operational summaries, wallet and stock views, and transaction reporting from the central admin workspace.','admin-overview'],
['Admin panel','Categories, brands & products','Create and maintain categories, subcategories, brands and products. Manage visibility, ordering, galleries, similar products and product imports.','admin-products'],
['Admin panel','Variants, stock & barcodes','Maintain attributes, values and variants, update stock, configure store product settings and print product barcodes.','admin-stock'],
['Admin panel','Stores & POS users','Maintain store details and galleries, create POS users, review their orders and access store order details and invoices.','admin-stores'],
['Admin panel','Online & store orders','Review orders, update statuses, assign delivery staff, manage store orders and access invoices and barcodes.','admin-orders'],
['Admin panel','Customers, suppliers & buyers','Review customer accounts, carts and orders; maintain supplier and buyer records and their assigned roles.','admin-people'],
['Admin panel','Offers & merchandising','Configure discounts, offers, sliders, promotional sections, recommended products and display positions.','admin-offers'],
['Admin panel','Content, leads & support','Manage CMS content, FAQs, policies, email templates and leads; update lead status and review available details.','admin-content'],
['Admin panel','Masters & settings','Maintain locations, tax, order statuses, roles, payment methods, card types, courier and platform settings.','admin-settings'],
['Admin panel','Cafe, tables & bookings','Maintain cafe types, product combinations and tables, and review submitted party bookings.','admin-cafe'],
['POS workspace','Dashboard & sales','View order counts for today, this week and this month, with date-filtered revenue, average sale and pending orders.','pos-overview'],
['POS workspace','Counter orders & billing','Search products, create orders, update order items, review bills and record payments, including the available Razorpay flow.','pos-billing'],
['POS workspace','Kitchen & customer orders','Kitchen users can review orders and mark them delivered. Store staff can review customer orders, delivery status and receipts.','pos-kitchen'],
['POS workspace','Products & store stock','Review store products and stock, place store product orders, view order history and download available bills.','pos-stock'],
['POS workspace','Staff, tasks & salary','Manage staff profiles, tasks, salary advances and salary lists; generate offer letters and use available salary email actions.','pos-staff'],
['POS workspace','Leave, policies & bookings','Submit and review leave requests, access policies and review party bookings from the POS workspace.','pos-leave'],
['Customer experience','Self-order & booking','Customers can choose a store, browse its menu, place a self-order and access a receipt. A separate public flow accepts party and event enquiries.','customer-self-order']
];
const list = document.getElementById('documentation-list');
let group = '';
docs.sort((a,b) => ['Customer experience','Admin panel','POS workspace'].indexOf(a[0]) - ['Customer experience','Admin panel','POS workspace'].indexOf(b[0]));
docs.forEach(([category,title,description,image],index) => {
  if (category !== group) { group = category; const heading = document.createElement('h3'); heading.className = 'doc-group'; heading.textContent = category; list.appendChild(heading); }
  const article = document.createElement('article'); article.className = 'doc-module reveal';
  const copy = document.createElement('div'); copy.className = 'doc-copy';
  const number = document.createElement('span'); number.className = 'doc-number'; number.textContent = String(index + 1).padStart(2,'0') + ' / ' + category;
  const heading = document.createElement('h4'); heading.textContent = title;
  const paragraph = document.createElement('p'); paragraph.textContent = description;
  copy.append(number,heading,paragraph);
  const shot = document.createElement('div'); shot.className = 'doc-shot';
  const img = document.createElement('img'); img.src = 'img/' + image + '.png'; img.alt = title + ' screenshot'; img.loading = 'lazy';
  const placeholder = document.createElement('div'); placeholder.className = 'doc-placeholder'; placeholder.innerHTML = '<span aria-hidden="true">▧</span><strong>Screenshot coming soon</strong><small>' + title + '</small>';
  img.addEventListener('load', () => { placeholder.hidden = true; }); img.addEventListener('error', () => { img.hidden = true; });
  shot.append(img,placeholder); article.append(copy,shot); list.appendChild(article);
});
if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && 'IntersectionObserver' in window) { const observer = new IntersectionObserver((entries) => entries.forEach((entry) => { if (entry.isIntersecting) { entry.target.classList.add('visible'); observer.unobserve(entry.target); } }), { threshold: .08 }); document.querySelectorAll('.reveal').forEach((item) => observer.observe(item)); } else { document.querySelectorAll('.reveal').forEach((item) => item.classList.add('visible')); }
