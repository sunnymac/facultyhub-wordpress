(() => {
  "use strict";
  let seq = Date.now();
  let dragged = null;
  document.addEventListener("click", (e) => {
    const b = e.target.closest("button");
    if (!b) return;
    if (b.matches(".fh-add-row")) {
      const p = b.closest(".fh-repeat");
      const t = p.querySelector("template");
      const row = document.createElement("div");
      row.innerHTML = t.innerHTML.replaceAll("__INDEX__", String(++seq));
      p.querySelector(".fh-repeat-rows").append(...row.children);
    }
    if (b.matches(".fh-remove-row")) b.closest(".fh-repeat-row").remove();
    if (b.matches(".fh-up,.fh-down")) {
      const r = b.closest(".fh-order-row");
      if (b.matches(".fh-up") && r.previousElementSibling)
        r.parentElement.insertBefore(r, r.previousElementSibling);
      if (b.matches(".fh-down") && r.nextElementSibling)
        r.parentElement.insertBefore(r.nextElementSibling, r);
    }
    if (b.matches(".fh-toggle-experience,.fh-show-experience"))
      b.closest("form")
        .querySelectorAll('input[name="hidden[]"]')
        .forEach((c) => {
          if (
            [
              "teaching",
              "industry",
              "research",
              "administrative",
              "institutional",
              "total",
            ].includes(c.value)
          )
            c.checked = b.matches(".fh-toggle-experience");
        });
    if (b.matches(".fh-media") && window.wp?.media) {
      const p = b.closest(".fh-photo-control");
      const frame = wp.media({
        title: "Select public faculty photograph",
        library: { type: "image" },
        multiple: false,
      });
      frame.on("select", () => {
        const a = frame.state().get("selection").first().toJSON();
        p.querySelector("input").value = a.id;
        const im = document.createElement("img");
        im.src = a.url;
        im.alt = "Selected photograph";
        p.querySelector(".fh-photo-preview").replaceChildren(im);
      });
      frame.open();
    }
  });
  document.addEventListener("dragstart", (e) => {
    dragged = e.target.closest(".fh-order-row");
    if (dragged) e.dataTransfer.setData("text/plain", "faculty-order");
  });
  document.addEventListener("dragover", (e) => {
    const r = e.target.closest(".fh-order-row");
    if (r && dragged && r !== dragged && r.parentNode === dragged.parentNode) {
      e.preventDefault();
      const box = r.getBoundingClientRect();
      r.parentNode.insertBefore(
        dragged,
        e.clientY < box.top + box.height / 2 ? r : r.nextSibling,
      );
    }
  });
  document.addEventListener("drop", (e) => {
    if (dragged) e.preventDefault();
    dragged = null;
  });
  document.addEventListener("dragend", () => (dragged = null));
})();
document.querySelector(".fh-filter")?.addEventListener("input", function () {
  this.form
    .querySelectorAll(".fh-check")
    .forEach(
      (row) =>
        (row.hidden = !row.textContent
          .toLowerCase()
          .includes(this.value.trim().toLowerCase())),
    );
});
document.querySelector(".fh-select")?.addEventListener("click", function () {
  this.form
    .querySelectorAll(".fh-check")
    .forEach((row) => (row.querySelector("input").checked = !row.hidden));
});
(() => {
  const frame = document.getElementById("fh-design-preview");
  if (!frame) return;
  const form = frame.closest("form");
  let timer,
    serial = 0;
  function refresh() {
    const current = ++serial;
    clearTimeout(timer);
    frame.style.width = document.getElementById("fh-width").value + "px";
    timer = setTimeout(async () => {
      const data = new FormData(form);
      data.set("action", "fh_preview");
      try {
        const response = await fetch(window.ajaxurl, {
          method: "POST",
          body: data,
        });
        const result = await response.json();
        if (current !== serial) return;
        if (!result.success) throw Error();
        const css = document.getElementById("fh-admin-preview-css").href;
        frame.srcdoc =
          '<link rel="stylesheet" href="' +
          css +
          '"><div class="fh-root" inert>' +
          result.data +
          "</div>";
      } catch {
        frame.srcdoc = "Preview unavailable. Reload the editor.";
      }
    }, 280);
  }
  form.addEventListener("input", refresh);
  form.addEventListener("change", refresh);
  form.addEventListener("click", e=>{if(e.target.closest(".fh-up,.fh-down")) refresh();});
  form.addEventListener("dragend",refresh);
  refresh();
})();
(() => {
  const frame = document.getElementById('fh-live-design-preview');
  if (!frame) return;
  const form = frame.closest('form');
  let timer, serial = 0;
  function refresh() {
    clearTimeout(timer);
    const current = ++serial;
    const width = {desktop:'1200px',tablet:'768px',mobile:'375px'}[form.elements.preview_width.value];
    frame.style.width = width || '100%';
    timer = setTimeout(async () => {
      const data = new FormData(form);
      data.set('action','fh_live_design_preview');
      try {
        const response = await fetch(window.ajaxurl,{method:'POST',body:data,credentials:'same-origin'});
        const result = await response.json();
        if (serial !== current) return;
        if (!result.success) throw Error();
        const links = ['fh-review-preview-css','fh-directory-design-preview-css'].map(id => document.getElementById(id)?.href).filter(Boolean).map(url => '<link rel="stylesheet" href="'+url.replace(/&/g,'&amp;').replace(/"/g,'&quot;')+'">').join('');
        frame.srcdoc = '<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1">'+links+'</head><body style="margin:0">'+result.data.html+'</body></html>';
        const diag=document.getElementById('fh-live-diagnostic');
        if (diag) {
          const title=document.createElement('strong'); title.textContent='Why fields appear or are missing';
          const summary=document.createElement('p'); summary.textContent=result.data.experience_verified?'Experience approval is current.':'Experience has not been approved or its inputs changed. Review the faculty record before publishing.';
          const list=document.createElement('ul');
          for(const entry of result.data.diagnostic){const li=document.createElement('li');li.textContent=entry.field+': '+entry.status;li.className=entry.status==='Included'?'is-included':'is-blocked';list.append(li);}
          diag.replaceChildren(title,summary,list);
          document.getElementById('fh-review-experience-link').href=result.data.edit_url;
          document.getElementById('fh-inspect-link').href=result.data.inspector_url;
        }
      } catch { if (serial === current) {frame.srcdoc = 'Preview unavailable. Reload the editor.';const diag=document.getElementById('fh-live-diagnostic');if(diag)diag.textContent='Preview unavailable. Reload to see current permissions.';} }
    },250);
  }
  form.addEventListener('input',refresh);
  form.addEventListener('change',refresh);
  form.addEventListener('click',e=>{if(e.target.closest('.fh-up,.fh-down')) refresh();});
  form.addEventListener('dragend',refresh);
  form.addEventListener('fh-display-change',refresh);
  document.getElementById('fh-refresh-preview')?.addEventListener('click',refresh);
  refresh();
})();
// One matrix, one save. Only explicit local choices are changed by quick actions.
(() => {
  const matrix=document.querySelector('.fh-vis-matrix');
  if(!matrix) return;
  const form=matrix.closest('form');
  const choices=Array.from(matrix.querySelectorAll('.fh-vis-choice'));
  const categories=['teaching','industry','research','administrative','institutional'];
  function refresh(){
    const denied={global:new Set(),department:new Set()};
    for(const choice of choices){
      choice.dataset.current=choice.value;
      if(choice.value==='hide') denied[choice.dataset.column].add(choice.closest('tr').dataset.field);
    }
    for(const row of matrix.querySelectorAll('tbody tr')){
      const key=row.dataset.field;
      const reasons=[];
      for(const [column,set] of Object.entries(denied)){
        const label=column==='global'?'Global':'Department';
        if(set.has(key)) reasons.push(label+' hides this field');
        else if(key==='total'&&categories.some(k=>set.has(k))) reasons.push(label+' hides an experience category');
        else if(key==='cv'&&[...categories,'total'].some(k=>set.has(k))) reasons.push(label+' hides experience (CV protection)');
      }
      if(row.dataset.private==='1') reasons.unshift('Private custom field');
      const state=row.querySelector('.fh-vis-state');
      state.textContent=reasons.length?'Hidden':'Allowed';
      state.classList.toggle('is-hidden',!!reasons.length);
      state.classList.toggle('is-allowed',!reasons.length);
      row.querySelector('.fh-vis-reason').textContent=reasons.join('; ')||'No restriction at these levels';
    }
    const changed=choices.filter(c=>c.value!==c.dataset.original).length;
    form.querySelector('.fh-vis-unsaved').textContent=changed?`${changed} unsaved choice${changed===1?'':'s'}. Save to apply.`:'No unsaved changes.';
  }
  form.addEventListener('change',refresh);
  form.addEventListener('click',e=>{
    const b=e.target.closest('button'); if(!b) return;
    if(b.hasAttribute('data-vis-reset')) choices.forEach(c=>c.value=c.dataset.original);
    else if(b.hasAttribute('data-vis-exp')) choices.filter(c=>c.dataset.column==='global'&&[...categories,'total'].includes(c.closest('tr').dataset.field)).forEach(c=>c.value=b.dataset.visExp);
    else return;
    refresh();
  });
  form.addEventListener('submit',e=>{
    const exposes=choices.some(c=>c.dataset.original==='hide'&&c.value!=='hide');
    if(exposes&&!form.elements.confirm_allow.checked){
      e.preventDefault(); form.elements.confirm_allow.focus();
      form.querySelector('.fh-vis-unsaved').textContent='Confirm approval for newly allowed fields before saving.';
    }
  });
  refresh();
})();

// Primary display matrix: permissions and all three views in one form.
(() => {
  const table=document.querySelector('.fh-display-matrix'); if(!table) return;
  const form=table.closest('form'); const global=Array.from(table.querySelectorAll('.fh-vis-choice'));
  const full=form.elements.full_all; const mode=form.elements.expanded; const initialMode=mode.value;
  const categories=['teaching','industry','research','administrative','institutional'];
  function paint(){
    table.classList.toggle('fh-full-auto',full.checked);
    const hidden=new Set(global.filter(c=>c.value==='hide').map(c=>c.closest('tr').dataset.field));
    const safe=['photo','designation','department','qualification','highest_qualification','interests','email'];
    for(const row of table.querySelectorAll('tbody tr')){
      const k=row.dataset.field;const policy=k==='highest_qualification'?'qualification':k;let why='';
      if(row.dataset.private==='1')why='Private custom field';
      else if(hidden.has(policy))why='Hidden globally';
      else if(k==='total'&&categories.some(x=>hidden.has(x)))why='Hidden: experience category restricted';
      else if(k==='cv'&&[...categories,'total'].some(x=>hidden.has(x)))why='Hidden: experience restricted';
      else if(mode.value==='0'&&!safe.includes(k))why='Basic-only mode';
      const label=row.querySelector('.fh-display-rule');label.textContent=why;
      row.classList.toggle('fh-display-blocked',!!why);
    }
  }
  form.addEventListener('change',paint);
  form.addEventListener('click',e=>{
    const b=e.target.closest('button');if(!b)return;
    if(b.hasAttribute('data-fh-recommended')){
      table.querySelectorAll('input[data-recommended]').forEach(c=>c.checked=c.dataset.recommended==='1');full.checked=true;
    }else if(b.hasAttribute('data-fh-global-exp')){
      global.filter(c=>[...categories,'total'].includes(c.closest('tr').dataset.field)).forEach(c=>c.value=b.dataset.fhGlobalExp);
    }else if(b.hasAttribute('data-fh-order-toggle')){
      const show=b.getAttribute('aria-expanded')!=='true';b.setAttribute('aria-expanded',String(show));b.textContent=show?'Hide field order':'Show field order';table.querySelectorAll('.fh-display-order').forEach(o=>o.hidden=!show);return;
    }else return;
    paint();form.dispatchEvent(new Event('fh-display-change'));
  });
  form.addEventListener('submit',e=>{
    const newlyAllowed=global.some(c=>c.dataset.original==='hide'&&c.value==='allow');
    if((newlyAllowed||(initialMode==='0'&&mode.value==='1'))&&!form.elements.confirm_allow.checked){e.preventDefault();form.elements.confirm_allow.focus();alert('Confirm newly allowed or expanded public information before saving.');}
  });
  paint();
})();
// Native radio choices remain part of the existing form, including hidden device panels.
(() => {
  const escapeAttr = s => s.replace(/&/g,'&amp;').replace(/"/g,'&quot;');
  const links = ['fh-review-preview-css','fh-directory-design-preview-css'].map(id => document.getElementById(id)?.href).filter(Boolean).map(url => '<link rel="stylesheet" href="'+escapeAttr(url)+'">').join('');
  for(const gallery of document.querySelectorAll('[data-fh-gallery]')) {
    const frame=gallery.querySelector('iframe');
    let device='desktop';
    function refresh() {
      const input=gallery.querySelector('input[type=radio][name="'+gallery.dataset.fhGallery+'['+device+']"]:checked');
      if(!input || !gallery.open) return;
      const sample=Array.from(gallery.querySelectorAll('template[data-fh-sample]')).find(t=>t.dataset.fhSample===input.value);
      if(!sample) return;
      frame.style.width=device==='mobile'?'375px':gallery.dataset.fhGallery==='card'?'800px':'940px';
      // Apply unsaved visual controls to fictional markup; never read actual faculty data here.
      const holder=document.createElement('div');holder.append(sample.content.cloneNode(true));
      const root=holder.querySelector('main'), profile=holder.querySelector('.fhr-card,.fhr-portfolio'), form=gallery.closest('form');
      const allowed={header:['template','solid','gradient','light'],shape:['template','circle','rounded','square'],highlights:['icons','numbers','text'],qualification:['template','timeline','table','list'],interests:['template','tags','plain'],sections:['template','single','two','adaptive'],platforms:['icons','text']};
      for(const [key,values] of Object.entries(allowed)) {
        const value=form.elements['visual['+key+']']?.value;
        if(values.includes(value)){values.forEach(v=>profile.classList.remove('fhr-opt-'+key+'-'+v));profile.classList.add('fhr-opt-'+key+'-'+value);}
      }
      const icons=form.elements['visual[section_icons]'];
      if(icons){profile.classList.toggle('fhr-opt-section-icons',icons.checked);profile.classList.toggle('fhr-opt-no-section-icons',!icons.checked);}
      const print=form.elements['visual[print]'];
      if(gallery.dataset.fhGallery==='full'&&print){const old=profile.querySelector('.fhr-print');if(!print.checked)old?.remove();else if(!old){const button=document.createElement('button');button.type='button';button.className='fhr-print';button.textContent='Print profile';profile.querySelector('.fhr-profile-header').append(button);}}
      for(const [name,css,min,max] of [['radius','--fhr-radius',0,32],['photo','--fhr-photo',60,150],['gap','--fhr-gap',8,32],['padding','--fhr-padding',10,32],['visual[desktop_photo]','--fhr-profile-photo',60,180],['visual[mobile_photo]','--fhr-profile-photo-mobile',60,180]]) {
        const value=form.elements[name]?.value;if(value!==''&&Number.isFinite(Number(value)))root.style.setProperty(css,Math.max(min,Math.min(max,Math.abs(Math.trunc(Number(value)))))+'px');
      }
      const accent=form.elements.accent?.value;if(/^#[0-9a-f]{6}$/i.test(accent||''))root.style.setProperty('--fhr-accent',accent);
      frame.srcdoc='<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1">'+links+'</head><body style="margin:0">'+holder.innerHTML+'</body></html>';
    }
    function switchDevice(next) {
      device=next;
      gallery.querySelectorAll('[data-fh-device]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.fhDevice===device)));
      gallery.querySelectorAll('[data-fh-device-panel]').forEach(panel=>panel.hidden=panel.dataset.fhDevicePanel!==device);
      refresh();
    }
    gallery.addEventListener('click',e=>{const b=e.target.closest('[data-fh-device]');if(b) switchDevice(b.dataset.fhDevice);});
    gallery.addEventListener('change',e=>{if(e.target.matches('input[type=radio]'))refresh();});
    gallery.addEventListener('toggle',e=>{if(e.target===gallery&&gallery.open)refresh();});
    let visualTimer; gallery.closest('form').addEventListener('input',e=>{if(/^(visual\[|accent$|radius$|photo$|gap$|padding$)/.test(e.target.name||'')){clearTimeout(visualTimer);visualTimer=setTimeout(refresh,120);}});
    switchDevice('desktop');
  }
})();
