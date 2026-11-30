const $ = (selector) => document.querySelector(selector);
const money = (value) => new Intl.NumberFormat('id-ID', {style:'currency',currency:'IDR',maximumFractionDigits:0}).format(value);
let products=[], activeCategory='Semua', cart={items:[],subtotal:0,count:0};

async function request(url, options={}) {
  const response=await fetch(url,{...options,headers:{'Content-Type':'application/json','X-CSRF-Token':window.PROBESTORE_CSRF||'',...(options.headers||{})}});
  const data=await response.json();
  if(!response.ok) throw new Error(data.error||'Terjadi kesalahan.');
  return data;
}
function showToast(message){
  const toast=$('#toast'); if(!toast)return;
  toast.textContent=message;toast.classList.add('show');
  window.clearTimeout(showToast.timer);showToast.timer=window.setTimeout(()=>toast.classList.remove('show'),2600);
}
function renderProducts(){
  const grid=$('#product-grid');if(!grid)return;
  const query=($('#search-input')?.value||'').trim().toLowerCase();
  const filtered=products.filter(p=>(activeCategory==='Semua'||p.category===activeCategory)&&`${p.name} ${p.description}`.toLowerCase().includes(query));
  grid.innerHTML=filtered.length?filtered.map(p=>`<article class="product-card"><div class="product-image-wrap"><img src="${p.image}" alt="${p.name}" loading="lazy">${p.tag?`<span class="product-tag">${p.tag}</span>`:''}<button class="quick-add" data-add="${p.id}" aria-label="Tambah ${p.name}">+</button></div><div class="product-info"><p class="product-category">${p.category}</p><h3>${p.name}</h3><p class="product-description">${p.description}</p><div class="price-row"><strong>${money(p.price)}</strong>${p.old_price?`<del>${money(p.old_price)}</del>`:''}</div></div></article>`).join(''):'<p class="empty-results">Produk tidak ditemukan.</p>';
}
function renderCart(){
  const count=$('#cart-count'),subtotal=$('#cart-subtotal'),total=$('#checkout-total'),items=$('#cart-items'),checkout=$('#checkout-button');
  if(count)count.textContent=cart.count;
  if(subtotal)subtotal.textContent=money(cart.subtotal);
  if(total)total.textContent=money(cart.subtotal);
  if(checkout)checkout.disabled=cart.count===0;
  if(items)items.innerHTML=cart.items.length?cart.items.map(item=>`<article class="cart-item"><img src="${item.image}" alt=""><div class="cart-item-info"><b>${item.name}</b><strong>${money(item.price)}</strong><div class="quantity-control"><button data-quantity="${item.id}" data-change="-1" aria-label="Kurangi">−</button><span>${item.quantity}</span><button data-quantity="${item.id}" data-change="1" aria-label="Tambah">+</button></div></div><button class="remove-item" data-remove="${item.id}" aria-label="Hapus ${item.name}">×</button></article>`).join(''):'<p class="empty-cart">Keranjangmu masih kosong.</p>';
}
async function refreshCart(){cart=await request('api/backend.php?action=cart');renderCart();}
function openCart(){ $('#overlay')?.classList.add('visible');$('#cart-drawer')?.classList.add('open');$('#cart-drawer')?.setAttribute('aria-hidden','false');}
function closeCart(){ $('#overlay')?.classList.remove('visible');$('#cart-drawer')?.classList.remove('open');$('#cart-drawer')?.setAttribute('aria-hidden','true');}

$('#category-filters')?.addEventListener('click',event=>{
 const button=event.target.closest('[data-category]');if(!button)return;
 activeCategory=button.dataset.category;
 document.querySelectorAll('.filter-chip').forEach(chip=>chip.classList.toggle('active',chip===button));renderProducts();
});
$('#search-input')?.addEventListener('input',renderProducts);
$('#product-grid')?.addEventListener('click',async event=>{
 const button=event.target.closest('[data-add]');if(!button)return;
 try{cart=await request('api/backend.php?action=add',{method:'POST',body:JSON.stringify({id:Number(button.dataset.add)})});renderCart();showToast('Produk ditambahkan ke keranjang');}
 catch(error){showToast(error.message);}
});
$('#cart-items')?.addEventListener('click',async event=>{
 const remove=event.target.closest('[data-remove]'),quantity=event.target.closest('[data-quantity]');
 try{
  if(remove)cart=await request('api/backend.php?action=update',{method:'POST',body:JSON.stringify({id:Number(remove.dataset.remove),quantity:0})});
  else if(quantity){const item=cart.items.find(entry=>entry.id===Number(quantity.dataset.quantity));const next=Math.max(0,item.quantity+Number(quantity.dataset.change));cart=await request('api/backend.php?action=update',{method:'POST',body:JSON.stringify({id:item.id,quantity:next})});}
  else return;renderCart();
 }catch(error){showToast(error.message);}
});
$('#open-cart')?.addEventListener('click',openCart);
$('#close-cart')?.addEventListener('click',closeCart);
$('#overlay')?.addEventListener('click',closeCart);
$('#checkout-button')?.addEventListener('click',()=>{closeCart();$('#checkout-modal')?.classList.add('visible');});
$('#close-checkout')?.addEventListener('click',()=>$('#checkout-modal')?.classList.remove('visible'));
$('#checkout-form')?.addEventListener('submit',async event=>{
 event.preventDefault();const form=event.currentTarget,button=form.querySelector('[type="submit"]'),message=$('#form-message');
 button.disabled=true;message.textContent='';
 try{const result=await request('api/backend.php?action=checkout',{method:'POST',body:JSON.stringify(Object.fromEntries(new FormData(form).entries()))});
 message.textContent=`Pesanan ${result.order_id} berhasil dibuat. Total ${money(result.total)}.`;message.className='form-message success';form.reset();await refreshCart();showToast('Pesanan berhasil dibuat');
 }catch(error){message.textContent=error.message;message.className='form-message error';}finally{button.disabled=false;}
});
$('#contact-form')?.addEventListener('submit',event=>{
 event.preventDefault();const message=$('#contact-message');message.textContent='Terima kasih! Pesan demo berhasil dikirim.';message.className='form-message success';event.currentTarget.reset();
});
async function init(){
 try{const data=await request('api/backend.php?action=init');window.PROBESTORE_CSRF=data.csrf;products=data.products;cart=data.cart;renderProducts();renderCart();}
 catch(error){const grid=$('#product-grid');if(grid)grid.innerHTML=`<p class="empty-results">${error.message}</p>`;}
}
init();
