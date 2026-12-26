document.addEventListener('click', function (event) {
    const button = event.target.closest('[data-password-target]');
    if (!button) return;
    const input = document.getElementById(button.dataset.passwordTarget);
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.textContent = show ? 'Hide' : 'Show';
    button.setAttribute('aria-pressed', String(show));
    button.setAttribute('aria-label', (show ? 'Hide ' : 'Show ') + 'password');
});

// Recheck authentication if a browser restores an old page from its back/forward cache.
window.addEventListener('pageshow', function (event) {
    if (event.persisted) window.location.reload();
});


// Public menu and status use small same-origin fetch requests, without a frontend framework.
const liveMenu = document.querySelector('[data-live-menu]');
if (liveMenu) setInterval(async () => {
    if (document.hidden) return;
    try {
        const response = await fetch(liveMenu.dataset.liveMenu, {headers: {'Accept':'application/json'}});
        if (response.ok) { const data = await response.json(); liveMenu.innerHTML = data.html; }
    } catch (_) { /* Retain the last visible menu during a connection interruption. */ }
}, 5000);
const liveOrder = document.querySelector('[data-order-live]');
if (liveOrder) {
    const timer = setInterval(async () => {
        if (document.hidden) return;
        try {
            const response = await fetch(liveOrder.dataset.orderLive, {headers: {'Accept':'application/json'}});
            if (!response.ok) return;
            const data = await response.json();
            const receipt = document.querySelector('[data-walk-in-receipt]');
            if (receipt) receipt.hidden = data.payment_status !== 'paid';
            document.getElementById('tracking-status').textContent = data.status.charAt(0).toUpperCase()+data.status.slice(1);
            document.getElementById('tracking-payment').textContent = data.payment_status.charAt(0).toUpperCase()+data.payment_status.slice(1);
            document.getElementById('tracking-refresh').textContent = 'Last checked: '+data.updated_at+' (Dhaka time)';
            if (['completed','cancelled'].includes(data.status)) clearInterval(timer);
        } catch (_) { document.getElementById('tracking-refresh').textContent = 'Connection interrupted. Retrying automatically.'; }
    }, 5000);
}
const builder = document.getElementById('order-builder');
if (builder) {
    const catalog = JSON.parse(document.getElementById('order-catalog').textContent);
    const initial = JSON.parse(document.getElementById('order-initial').textContent);
    const holder = document.getElementById('order-lines');
    let serial = 0;
    const el = (tag, cls, text) => { const node=document.createElement(tag); if(cls)node.className=cls;if(text!==undefined)node.textContent=text;return node; };
    const input = (name,type,value) => {const node=el('input','form-control');node.name=name;node.type=type;node.value=value??'';return node;};
    function row(data={}) {
        const i=serial++, box=el('section','card p-4 mb-3 order-line');
        const top=el('div','d-flex justify-content-between align-items-center mb-3');top.append(el('h2','h5 mb-0','Choose your item'));
        const remove=el('button','btn btn-sm btn-outline-danger','Remove');remove.type='button';remove.addEventListener('click',()=>box.remove());top.append(remove);box.append(top);
        const select=el('select','form-select mb-3');select.name=`items[${i}][menu_item_id]`;select.id=`item-${i}`;select.required=true;
        const label=el('label','form-label','Menu item');label.htmlFor=select.id;box.append(label);
        const placeholder=el('option','','Choose an item');placeholder.value='';select.append(placeholder);
        for(const product of catalog){const option=el('option','',`${product.name} — BDT ${product.price} + ${product.vat_rate}% VAT${product.available?'':' (sold out)'}`);option.value=product.id;option.disabled=!product.available;option.selected=String(product.id)===String(data.menu_item_id);select.append(option);}
        box.append(select);
        const qty=input(`items[${i}][quantity]`,'number',data.quantity??1);qty.min='1';qty.max='50';qty.required=true;qty.id=`qty-${i}`;
        const qtyLabel=el('label','form-label','Quantity');qtyLabel.htmlFor=qty.id;box.append(qtyLabel,qty);
        const note=input(`items[${i}][note]`,'text',data.note??'');note.maxLength=300;note.id=`note-${i}`;
        const noteLabel=el('label','form-label mt-3','Preparation note (optional)');noteLabel.htmlFor=note.id;box.append(noteLabel,note);
        const extras=el('fieldset','mt-3');box.append(extras);
        function addons(saved=[]) {
            extras.replaceChildren();
            const product=catalog.find(p=>String(p.id)===select.value);
            if(!product||!product.addons.length)return;
            extras.append(el('legend','h6','Add-ons per item'));
            product.addons.forEach((a,j)=>{
                const selected=saved.find(v=>String(v.add_on_id)===String(a.id));
                const wrap=el('div','addon-option d-flex align-items-center gap-3 mb-2');
                const check=input('','checkbox','1');check.className='form-check-input mt-0';check.removeAttribute('name');check.id=`addon-${i}-${j}`;check.disabled=!a.available;check.checked=!!selected&&a.available;
                const lab=el('label','flex-grow-1',`${a.name} (+ BDT ${a.price})${a.available?'':' — unavailable'}`);lab.htmlFor=check.id;
                const hidden=input(`items[${i}][addons][${j}][add_on_id]`,'hidden',a.id);
                const count=input(`items[${i}][addons][${j}][quantity]`,'number',selected?.quantity??1);count.min='1';count.max='5';count.style.width='80px';count.setAttribute('aria-label',a.name+' quantity per item');
                const toggle=()=>{hidden.disabled=!check.checked;count.disabled=!check.checked;};check.addEventListener('change',toggle);toggle();wrap.append(check,lab,count,hidden);extras.append(wrap);
            });
        }
        select.addEventListener('change',()=>addons());addons(data.addons?Object.values(data.addons):[]);holder.append(box);
    }
    Object.values(initial).forEach(row);
    document.getElementById('add-order-line').addEventListener('click',()=>row());
    const type=builder.querySelector('[name="order_type"]'),pickup=builder.querySelector('[name="pickup_at"]');
    const pickupState=()=>{pickup.required=type.value==='pickup';};type.addEventListener('change',pickupState);pickupState();
    document.getElementById('quote-order').addEventListener('click',async()=>{
        const output=document.getElementById('quote-output');output.textContent='Calculating…';
        const data=new FormData(builder);data.delete('_method');
        try {
            const response=await fetch(builder.dataset.quoteUrl,{method:'POST',headers:{'Accept':'application/json'},body:data});
            const result=await response.json();
            if(!response.ok){output.textContent=Object.values(result.errors??{}).flat().join(' ')||'Please refresh, check your entries and try again.';return;}
            output.replaceChildren();
            for(const [key,label] of [['subtotal','Subtotal'],['discount_amount','Discount'],['vat_amount','VAT after discount'],['total','Total']])output.append(el('p','mb-1',`${label}: BDT ${result[key]}`));
            output.append(el('p','mt-2 mb-0',result.promotion?'Applied: '+result.promotion.name:'No promotion applied.'));
        } catch (_) {output.textContent='Could not calculate. Check your connection and login, then try again.';}
    });
    builder.addEventListener('submit',()=>{const button=builder.querySelector('[type="submit"]');button.disabled=true;button.textContent='Saving order…';});
}

document.querySelector('[data-print-receipt]')?.addEventListener('click', () => window.print());
