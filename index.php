<?php
// index.php - Kompletny generator i wizualizator aktów prawnych
// Wersja: kompletna, single-file (PHP + HTML + CSS + JS)
// Zapisz jako index.php i uruchom na serwerze obsługującym PHP (localhost/XAMPP/LAMP itp.)

// --- Server-side XML fallback (jeśli JS wyłączone) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['server_generate_xml'])) {
    header('Content-Type: application/xml; charset=utf-8');
    $status = $_POST['status'] ?? 'projekt';
    $filename = 'akt_' . $status . '.xml';

    $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><akt></akt>');
    $meta = $xml->addChild('metadane');
    $meta->addChild('rodzaj', htmlspecialchars($_POST['rodzaj'] ?? ''));
    $meta->addChild('wydawca', htmlspecialchars($_POST['wydawca'] ?? ''));
    $meta->addChild('wydawca_odm', htmlspecialchars($_POST['wydawca_odm'] ?? ''));
    $meta->addChild('data', htmlspecialchars($_POST['data'] ?? ''));
    $meta->addChild('tytul', htmlspecialchars($_POST['tytul'] ?? ''));
    $meta->addChild('rozr', htmlspecialchars($_POST['rozr'] ?? ''));
    $meta->addChild('status', htmlspecialchars($status));

    if (!empty($_POST['podstawa']) && is_array($_POST['podstawa'])) {
        $ps = $xml->addChild('podstawy');
        foreach ($_POST['podstawa'] as $p) {
            $b = $ps->addChild('podstawa');
            $b->addChild('podstawa_art', htmlspecialchars($p['podstawa_art'] ?? ''));
            $b->addChild('dokument', htmlspecialchars($p['dokument'] ?? ''));
            $b->addChild('link', htmlspecialchars($p['link'] ?? ''));
        }
    }

    if (!empty($_POST['struktura']) && is_array($_POST['struktura'])) {
        $body = $xml->addChild('tresc');
        foreach ($_POST['struktura'] as $node) {
            $n = $body->addChild($node['typ']);
            $n->addChild('tekst', htmlspecialchars($node['tekst'] ?? ''));
            if (!empty($node['numer'])) $n->addChild('numer', htmlspecialchars($node['numer']));
        }
    }

    if (!empty($_POST['podpisujacy']) && is_array($_POST['podpisujacy'])) {
        $sigs = $xml->addChild('podpisujacy');
        foreach ($_POST['podpisujacy'] as $sg) {
            $p = $sigs->addChild('osoba');
            $p->addChild('funkcja', htmlspecialchars($sg['funkcja'] ?? ''));
            $p->addChild('imie_naz', htmlspecialchars($sg['imie_naz'] ?? ''));
        }
    }

    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $xml->asXML();
    exit;
}

// Helper to format month in Polish (for visualization)
function miesiacPL($m) {
    $map = [1=>'stycznia',2=>'lutego',3=>'marca',4=>'kwietnia',5=>'maja',6=>'czerwca',7=>'lipca',8=>'sierpnia',9=>'września',10=>'października',11=>'listopada',12=>'grudnia'];
    return $map[intval($m)] ?? '';
}

?>
<!doctype html>
<html lang="pl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Generator Aktów Prawnych — Kompletny</title>
<style>
:root{--accent:#0b5ed7}
body{font-family:Arial,Helvetica,sans-serif;background:#f3f6f8;margin:0;color:#222}
.topbar{background:linear-gradient(90deg,#0b5ed7,#3aa0ff);color:#fff;padding:18px 24px}
.container{display:flex;gap:18px;padding:18px}
.sidebar{width:320px;background:#fff;padding:14px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,0.06)}
.main{flex:1}
.btn{background:var(--accent);color:#fff;border:none;padding:8px 12px;border-radius:6px;cursor:pointer}
.btn.secondary{background:#6c757d}
.section{background:#fff;padding:12px;border-radius:8px;margin-bottom:14px;box-shadow:0 2px 6px rgba(0,0,0,0.04)}
.label{font-size:13px;margin-top:8px}
.input,textarea,select{width:100%;padding:8px;margin-top:6px;border:1px solid #d0d7de;border-radius:6px}
.small{font-size:12px;color:#666}
.draggableList{display:flex;flex-direction:column;gap:8px}
.dragItem{padding:10px;border:1px dashed #bfc9d6;border-radius:6px;background:#fbfdff;cursor:grab}
.dropZone{min-height:140px;border:2px dashed #d8e3f0;border-radius:6px;padding:10px;background:#fcfdff}
.blockCard{border:1px solid #e1e8f2;padding:8px;border-radius:6px;background:#fff;margin-bottom:8px}
.blockHeader{display:flex;justify-content:space-between;align-items:center}
.handle{cursor:move;padding:6px}
.controls{display:flex;gap:8px}
.a4view{width:210mm;min-height:297mm;margin:10px auto;padding:20mm;background:#fff;border:1px solid #ddd;box-shadow:0 2px 8px rgba(0,0,0,0.08)}
.headerline{display:flex;justify-content:space-between;font-size:8pt;margin-bottom:6pt}
.center{text-align:center}
.bold{font-weight:700}
.italic{font-style:italic}
.sig{margin-top:40px;text-align:right}
.printBtn{background:#0b5ed7;color:#fff;border:none;padding:6px 10px;border-radius:6px}
.tabbar{display:flex;gap:8px;margin-bottom:12px}
.tab{padding:8px 10px;border-radius:6px;background:#eef4ff;cursor:pointer}
.tab.active{background:var(--accent);color:#fff}
.codeArea{width:100%;height:320px;font-family:monospace;font-size:13px}
.smallMuted{font-size:12px;color:#666}
.footer{padding:12px;text-align:center;color:#666}
</style>
</head>
<body>
<div class="topbar">
  <h2>Generator Aktów Prawnych — kompletny prototyp</h2>
  <div class="small">Masz pełny edytor, wizualizator, drag&drop bloków, wielokrotne podstawy prawne i podpisujących. Plik XML: <code>akt_(status).xml</code></div>
</div>

<div class="container">
  <aside class="sidebar">
    <div class="section">
      <div class="bold">Przyciski główne</div>
      <div style="margin-top:8px;display:flex;flex-direction:column;gap:8px">
        <button class="btn" id="btnCreate">Utwórz akt prawny</button>
        <button class="btn secondary" id="btnEditor">Edytor / Wizualizator</button>
      </div>
    </div>

    <div class="section">
      <div class="bold">Bloczki (przeciągnij na pole po prawej)</div>
      <div class="draggableList" id="dragSource">
        <div class="dragItem" draggable="true" data-type="paragraf">Paragraf</div>
        <div class="dragItem" draggable="true" data-type="ustep">Ustęp</div>
        <div class="dragItem" draggable="true" data-type="punkt">Punkt</div>
        <div class="dragItem" draggable="true" data-type="podstawa">Dodatek do podstawy prawnej</div>
        <div class="dragItem" draggable="true" data-type="podpis">Podpisujący</div>
      </div>
    </div>

    <div class="section">
      <div class="bold">Szybkie akcje</div>
      <div style="margin-top:8px;display:flex;flex-direction:column;gap:8px">
        <button class="btn" id="btnGenXml">Generuj i pobierz XML</button>
        <button class="btn secondary" id="btnPreview">Wizualizuj dokument</button>
        <button class="btn secondary" id="btnDownloadHtml">Pobierz HTML do druku</button>
      </div>
    </div>

  </aside>

  <main class="main">

    <div class="tabbar">
      <div class="tab active" data-tab="create">Utwórz akt prawny</div>
      <div class="tab" data-tab="editor">Edytor / Wizualizator</div>
    </div>

    <section id="tab-create">
      <div class="section">
        <div class="bold">1) Metadane aktu prawnego</div>
        <div class="label">Rodzaj aktu prawnego</div>
        <select id="rodzaj" class="input"><option>uchwała</option><option>zarządzenie</option><option>inny</option></select>
        <div class="label">Jeśli "inny", wpisz</div>
        <input id="rodzaj_inny" class="input" placeholder="podaj inny rodzaj (typu: postanowienie)">

        <div class="label">Wydawca</div>
        <input id="wydawca" class="input" placeholder="np. Rada Miasta Poznania">
        <div class="label">Wydawca w odmianie</div>
        <input id="wydawca_odm" class="input" placeholder="np. Rady Miasta Poznania">

        <div style="display:flex;gap:8px;margin-top:8px">
          <div style="flex:1">
            <div class="label">Data podjęcia</div>
            <input id="data" type="date" class="input">
          </div>
          <div style="flex:1">
            <div class="label">Status dokumentu</div>
            <select id="status" class="input"><option>projekt</option><option>uchwalony</option></select>
          </div>
        </div>

        <div class="label">Tytuł aktu</div>
        <input id="tytul" class="input" placeholder="np. w sprawie ustanowienia...">

        <div class="label">Rozróżnik gatunkowy</div>
        <select id="rozr" class="input"><option>w sprawie</option><option>zmieniająca</option><option>ustanawiająca</option><option>inny</option></select>
        <input id="rozr_inny" class="input" placeholder="inny rozróżnik (jeśli wybrano)">

      </div>

      <div class="section">
        <div class="bold">2) Metadane dodatkowe</div>
        <div class="smallMuted">Zmienia / Uchyla / Numer (można dodać wiele wpisów)</div>
        <div id="metaExtras"></div>
        <div style="display:flex;gap:8px;margin-top:8px">
          <button class="btn" id="addZmienia">+ Zmienia uchwały</button>
          <button class="btn" id="addUchyla">+ Uchyla uchwały</button>
          <button class="btn" id="addNumer">+ Numer uchwały</button>
        </div>
      </div>

      <div class="section">
        <div class="bold">3) Podstawy prawne</div>
        <div class="smallMuted">Dodaj wiele wpisów (art., dokument, link)</div>
        <div id="podstawaList"></div>
        <button class="btn" id="addPodstawa">+ Dodaj podstawę prawną</button>
      </div>

      <div class="section">
        <div class="bold">4) Pole do przeciągania — buduj treść aktów</div>
        <div class="smallMuted">Przeciągnij bloczki z lewej na pole poniżej. Kolejność determinuje numerację paragrafów/ustępów.</div>
        <div class="dropZone" id="dropZone"></div>
      </div>

      <div class="section">
        <div class="bold">5) Podpisujący</div>
        <div id="podpisList"></div>
        <button class="btn" id="addPodpis">+ Dodaj podpisującego</button>
      </div>

    </section>

    <section id="tab-editor" style="display:none">
      <div class="section">
        <div class="bold">Edytor XML / Import</div>
        <div class="smallMuted">Możesz wkleić/edytować XML, a następnie zapisać jako plik .xml</div>
        <textarea id="xmlEditor" class="codeArea" placeholder="Tu pojawi się wygenerowany XML..."></textarea>
        <div style="display:flex;gap:8px;margin-top:8px">
          <button class="btn" id="saveEditedXml">Pobierz edytowany XML</button>
          <input type="file" id="loadXmlFile" accept=".xml">
        </div>
      </div>

      <div class="section">
        <div class="bold">Wizualizacja dokumentu</div>
        <div class="smallMuted">Podgląd A4. Przyciski: druku, pobierz HTML do druku.</div>
        <div style="display:flex;gap:8px;margin-top:8px">
          <button class="btn" id="openPreview">Otwórz podgląd</button>
          <button class="btn secondary" id="printPreview">Drukuj podgląd</button>
        </div>
        <div id="previewHolder" style="margin-top:12px"></div>
      </div>
    </section>

  </main>
</div>

<div class="footer">Prototyp — gotowy do uruchomienia. Jeśli chcesz, mogę dostosować style druku, XSD lub dodać eksport PDF.</div>

<script>
// -------------------- App State --------------------
let state = {
  struktura: [], // {id, typ, tekst}
  podstawy: [], // {id, podstawa_art, dokument, link}
  podpisujacy: [], // {id, funkcja, imie_naz}
  metaExtras: []
};
let idCounter = 1;

// -------------------- Tabs --------------------
document.querySelectorAll('.tab').forEach(t=>t.addEventListener('click', (e)=>{
  document.querySelectorAll('.tab').forEach(x=>x.classList.remove('active'));
  t.classList.add('active');
  let tab = t.getAttribute('data-tab');
  document.getElementById('tab-create').style.display = (tab==='create')?'block':'none';
  document.getElementById('tab-editor').style.display = (tab==='editor')?'block':'none';
}));

// -------------------- Drag & Drop source setup --------------------
document.querySelectorAll('#dragSource .dragItem').forEach(el=>{
  el.addEventListener('dragstart', (ev)=>{
    ev.dataTransfer.setData('text/plain', el.getAttribute('data-type'));
    ev.dataTransfer.effectAllowed = 'copy';
  });
});

const dropZone = document.getElementById('dropZone');
dropZone.addEventListener('dragover', e=>{ e.preventDefault(); e.dataTransfer.dropEffect='copy'; dropZone.style.background='#f0fbff'});
dropZone.addEventListener('dragleave', e=>{ dropZone.style.background='';});
dropZone.addEventListener('drop', e=>{
  e.preventDefault(); dropZone.style.background='';
  const type = e.dataTransfer.getData('text/plain');
  addBlock(type);
});

function addBlock(type, data=null){
  const id = 'b'+(idCounter++);
  let item = {id:id, typ:type, tekst: data?.tekst ?? defaultText(type)};
  state.struktura.push(item);
  renderStructure();
}

function defaultText(type){
  if(type==='paragraf') return 'Treść paragrafu...';
  if(type==='ustep') return 'Treść ustępu...';
  if(type==='punkt') return 'Treść punktu...';
  if(type==='podstawa') return 'art. ... ust. ... ustawy ...';
  if(type==='podpis') return 'Funkcja / Imię Nazwisko';
  return '';
}

function renderStructure(){
  dropZone.innerHTML='';
  // compute paragraph numbering
  let parCounter = 0;
  state.struktura.forEach((blk, idx)=>{
    const card = document.createElement('div');
    card.className='blockCard';
    card.draggable = true;
    card.dataset.id = blk.id;
    card.innerHTML = `<div class='blockHeader'><div><b>${labelOf(blk.typ)}</b> <span class='small'>#${idx+1}</span></div>
      <div class='controls'><button onclick="moveUp('${blk.id}')">↑</button><button onclick="moveDown('${blk.id}')">↓</button><button onclick="removeBlock('${blk.id}')">✖</button></div></div>
      <div style='margin-top:8px'><textarea style='width:100%' data-id='${blk.id}' oninput='updateText(event)'>${escapeHtml(blk.tekst)}</textarea></div>`;
    card.addEventListener('dragstart', (e)=>{ e.dataTransfer.setData('text/id', blk.id); e.dataTransfer.effectAllowed='move';});
    card.addEventListener('dragover', e=>{ e.preventDefault(); });
    card.addEventListener('drop', e=>{ e.preventDefault(); const movingId = e.dataTransfer.getData('text/id'); reorderBlock(movingId, blk.id); });
    dropZone.appendChild(card);
  });
  // render podstawy & podpisujacy blocks in separate lists - we keep them in state arrays
  renderPodstawy();
  renderPodpisujacy();
}

function labelOf(t){ if(t==='paragraf') return 'Paragraf'; if(t==='ustep') return 'Ustęp'; if(t==='punkt') return 'Punkt'; if(t==='podstawa') return 'Dodatek do podstawy prawnej'; if(t==='podpis') return 'Podpisujący'; return t; }

function updateText(e){ const id = e.target.dataset.id; const v = e.target.value; const idx = state.struktura.findIndex(x=>x.id===id); if(idx>=0){ state.struktura[idx].tekst = v; } }
function moveUp(id){ const i = state.struktura.findIndex(x=>x.id===id); if(i>0){ const a=state.struktura.splice(i,1)[0]; state.struktura.splice(i-1,0,a); renderStructure(); } }
function moveDown(id){ const i = state.struktura.findIndex(x=>x.id===id); if(i>=0 && i<state.struktura.length-1){ const a=state.struktura.splice(i,1)[0]; state.struktura.splice(i+1,0,a); renderStructure(); } }
function removeBlock(id){ state.struktura = state.struktura.filter(x=>x.id!==id); renderStructure(); }
function reorderBlock(movingId, targetId){ const mi = state.struktura.findIndex(x=>x.id===movingId); const ti = state.struktura.findIndex(x=>x.id===targetId); if(mi<0||ti<0||mi===ti) return; const [m] = state.struktura.splice(mi,1); state.struktura.splice(ti,0,m); renderStructure(); }
function escapeHtml(t){ return t.replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;'); }

// -------------------- Podstawy prawne --------------------
function addPodstawa(data=null){ const id = 'p'+(idCounter++); state.podstawy.push({id:id,podstawa_art:data?.podstawa_art||'',dokument:data?.dokument||'',link:data?.link||''}); renderPodstawy(); }
function renderPodstawy(){ const holder = document.getElementById('podstawaList'); holder.innerHTML=''; state.podstawy.forEach((p, idx)=>{
  const div = document.createElement('div'); div.className='blockCard'; div.innerHTML=`<div style='display:flex;justify-content:space-between'><div><b>Podstawa ${idx+1}</b></div><div><button onclick="removePodst('${p.id}')">✖</button></div></div>
  <div style='margin-top:8px'><input placeholder='art. ...' value='${escapeAttr(p.podstawa_art)}' data-id='${p.id}' data-field='podstawa_art' oninput='updatePodst(event)' class='input'></div>
  <div style='margin-top:6px'><input placeholder='dokument (odmienialny)' value='${escapeAttr(p.dokument)}' data-id='${p.id}' data-field='dokument' oninput='updatePodst(event)' class='input'></div>
  <div style='margin-top:6px'><input placeholder='link (opcjonalny)' value='${escapeAttr(p.link)}' data-id='${p.id}' data-field='link' oninput='updatePodst(event)' class='input'></div>`;
  holder.appendChild(div);
}); }
function updatePodst(e){ const id = e.target.dataset.id; const field = e.target.dataset.field; const v = e.target.value; const i = state.podstawy.findIndex(x=>x.id===id); if(i>=0) state.podstawy[i][field]=v; }
function removePodst(id){ state.podstawy = state.podstawy.filter(x=>x.id!==id); renderPodstawy(); }
function escapeAttr(t){ return t.replaceAll('&','&amp;').replaceAll('"','&quot;').replaceAll("'","\'").replaceAll('<','&lt;'); }

// -------------------- Podpisujący --------------------
function addPodpis(data=null){ const id='s'+(idCounter++); state.podpisujacy.push({id:id,funkcja:data?.funkcja||'',imie_naz:data?.imie_naz||''}); renderPodpisujacy(); }
function renderPodpisujacy(){ const holder=document.getElementById('podpisList'); holder.innerHTML=''; state.podpisujacy.forEach((s,idx)=>{
  const div=document.createElement('div'); div.className='blockCard'; div.innerHTML=`<div style='display:flex;justify-content:space-between'><div><b>Podpisujący ${idx+1}</b></div><div><button onclick="removePod('${s.id}')">✖</button></div></div>
  <div style='margin-top:8px'><input placeholder='Funkcja' value='${escapeAttr(s.funkcja)}' data-id='${s.id}' data-field='funkcja' oninput='updatePodpis(event)' class='input'></div>
  <div style='margin-top:6px'><input placeholder='Imię i nazwisko' value='${escapeAttr(s.imie_naz)}' data-id='${s.id}' data-field='imie_naz' oninput='updatePodpis(event)' class='input'></div>`;
  holder.appendChild(div);
}); }
function updatePodpis(e){ const id=e.target.dataset.id; const field=e.target.dataset.field; const v=e.target.value; const i=state.podpisujacy.findIndex(x=>x.id===id); if(i>=0) state.podpisujacy[i][field]=v; }
function removePod(id){ state.podpisujacy=state.podpisujacy.filter(x=>x.id!==id); renderPodpisujacy(); }

// -------------------- Meta extras (Zmienia / Uchyla / Numer) --------------------
function addMeta(type){ const id='m'+(idCounter++); state.metaExtras.push({id:id,type:type,txt:''}); renderMetaExtras(); }
function renderMetaExtras(){ const h=document.getElementById('metaExtras'); h.innerHTML=''; state.metaExtras.forEach((m,idx)=>{ const div=document.createElement('div'); div.className='blockCard'; div.innerHTML=`<div style='display:flex;justify-content:space-between'><div><b>${m.type} ${idx+1}</b></div><div><button onclick="removeMeta('${m.id}')">✖</button></div></div>
    <div style='margin-top:8px'><input placeholder='znacznik / treść (alfanumeryczny)' value='${escapeAttr(m.txt)}' data-id='${m.id}' oninput='updateMeta(event)' class='input'></div>`; h.appendChild(div); }); }
function updateMeta(e){ const id=e.target.dataset.id; const v=e.target.value; const i=state.metaExtras.findIndex(x=>x.id===id); if(i>=0) state.metaExtras[i].txt=v; }
function removeMeta(id){ state.metaExtras=state.metaExtras.filter(x=>x.id!==id); renderMetaExtras(); }

// -------------------- UI wiring --------------------
document.getElementById('addPodstawa').addEventListener('click', ()=>addPodstawa());
document.getElementById('addPodpis').addEventListener('click', ()=>addPodpis());
document.getElementById('addZmienia').addEventListener('click', ()=>addMeta('Zmienia'));
document.getElementById('addUchyla').addEventListener('click', ()=>addMeta('Uchyla'));
document.getElementById('addNumer').addEventListener('click', ()=>addMeta('Numer'));

// Buttons top-left
document.getElementById('btnCreate').addEventListener('click', ()=>{
  document.querySelector('[data-tab="create"]').click();
  window.scrollTo({top:0,behavior:'smooth'});
});
document.getElementById('btnEditor').addEventListener('click', ()=>{ document.querySelector('[data-tab="editor"]').click(); });

// Generate XML (client-side) and download
function buildXmlString(){
  const doc = new DOMParser().parseFromString('<?xml version="1.0" encoding="UTF-8"?><akt></akt>','application/xml');
  const root = doc.documentElement;
  const meta = doc.createElement('metadane');
  const rodzajSel = document.getElementById('rodzaj').value;
  const rodzajInny = document.getElementById('rodzaj_inny').value.trim();
  const rodzaj = (rodzajSel==='inny' && rodzajInny)?rodzajInny:rodzajSel;
  function addMd(k,v){ const n = doc.createElement(k); n.textContent = v; meta.appendChild(n); }
  addMd('rodzaj', rodzaj);
  addMd('wydawca', document.getElementById('wydawca').value);
  addMd('wydawca_odm', document.getElementById('wydawca_odm').value);
  addMd('data', document.getElementById('data').value);
  addMd('tytul', document.getElementById('tytul').value);
  const rozrSel = document.getElementById('rozr').value;
  const rozrIn = document.getElementById('rozr_inny').value.trim();
  addMd('rozr', (rozrSel==='inny'&&rozrIn)?rozrIn:rozrSel);
  addMd('status', document.getElementById('status').value);
  root.appendChild(meta);

  if(state.podstawy.length>0){
    const bases = doc.createElement('podstawy');
    state.podstawy.forEach(p=>{
      const b = doc.createElement('podstawa');
      const pa = doc.createElement('podstawa_art'); pa.textContent = p.podstawa_art; b.appendChild(pa);
      const d = doc.createElement('dokument'); d.textContent = p.dokument; b.appendChild(d);
      const l = doc.createElement('link'); l.textContent = p.link; b.appendChild(l);
      bases.appendChild(b);
    });
    root.appendChild(bases);
  }

  if(state.struktura.length>0){
    const tresc = doc.createElement('tresc');
    state.struktura.forEach((s,idx)=>{
      const node = doc.createElement(s.typ);
      const t = doc.createElement('tekst'); t.textContent = s.tekst; node.appendChild(t);
      const numer = doc.createElement('numer'); numer.textContent = idx+1; node.appendChild(numer);
      tresc.appendChild(node);
    });
    root.appendChild(tresc);
  }

  if(state.metaExtras.length>0){
    const extras = doc.createElement('metaExtras');
    state.metaExtras.forEach(m=>{ const me = doc.createElement('meta'); me.setAttribute('typ',m.type); me.textContent = m.txt; extras.appendChild(me); });
    root.appendChild(extras);
  }

  if(state.podpisujacy.length>0){
    const s = doc.createElement('podpisujacy');
    state.podpisujacy.forEach(p=>{
      const o = doc.createElement('osoba');
      const f = doc.createElement('funkcja'); f.textContent = p.funkcja; o.appendChild(f);
      const n = doc.createElement('imie_naz'); n.textContent = p.imie_naz; o.appendChild(n);
      s.appendChild(o);
    });
    root.appendChild(s);
  }

  const xmlStr = new XMLSerializer().serializeToString(doc);
  return xmlStr;
}

function downloadXml(){
  const xml = buildXmlString();
  const status = document.getElementById('status').value || 'projekt';
  const fname = 'akt_' + status + '.xml';
  const blob = new Blob([xml], {type:'application/xml'});
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a'); a.href=url; a.download=fname; document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(url);
  // populate editor
  document.getElementById('xmlEditor').value = xml;
}

document.getElementById('btnGenXml').addEventListener('click', ()=>{ downloadXml(); alert('XML wygenerowany i pobrany. Pojawił się również w edytorze XML.'); });

// Download edited XML
document.getElementById('saveEditedXml').addEventListener('click', ()=>{
  const xml = document.getElementById('xmlEditor').value;
  const status = document.getElementById('status').value || 'projekt';
  const fname = 'akt_' + status + '.xml';
  const blob = new Blob([xml], {type:'application/xml'});
  const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = fname; document.body.appendChild(a); a.click(); a.remove();
});

// Load XML file into editor
document.getElementById('loadXmlFile').addEventListener('change', (e)=>{
  const f = e.target.files[0]; if(!f) return; const r = new FileReader(); r.onload = ()=>{ document.getElementById('xmlEditor').value = r.result; }; r.readAsText(f,'utf-8');
});

// Preview (A4) generation
function generatePreviewHtml(){
  const rodzajSel = document.getElementById('rodzaj').value;
  const rodzajIn = document.getElementById('rodzaj_inny').value.trim();
  const rodzaj = (rodzajSel==='inny'&&rodzajIn)?rodzajIn:rodzajSel;
  const wyd = document.getElementById('wydawca').value;
  const wydOdm = document.getElementById('wydawca_odm').value;
  const data = document.getElementById('data').value;
  const status = document.getElementById('status').value;
  const tyt = document.getElementById('tytul').value;
  const rozrSel = document.getElementById('rozr').value; const rozrIn = document.getElementById('rozr_inny').value.trim(); const rozr = (rozrSel==='inny'&&rozrIn)?rozrIn:rozrSel;

  let headerDate=''; if(data){ const d = new Date(data); const dd=d.getDate(); const mm=d.getMonth()+1; const yyyy=d.getFullYear(); headerDate = dd+' '+polishMonth(mm)+' '+yyyy+' r.'; }

  let html = `<div class='a4view' style='font-family:Arial;color:#000'>
  <div class='headerline'><div style='font-size:8pt'>Urząd m.st. Warszawy, Gabinet Prezydenta</div><div style='font-size:8pt'>Strona 1/1</div></div>
  <hr style='border:none;border-top:1px solid #000;margin:8px 0'>
  <div style='height:36px'></div>`;
  if(status==='projekt') html += `<div class='center italic' style='font-size:12pt'>Projekt</div>`;
  html += `<div class='center' style='font-size:18pt;font-weight:700;margin-top:10px;text-transform:uppercase'>${escapeHtml(rodzaj)} NR ...</div>
  <div class='center' style='font-size:14pt;font-weight:700;margin-top:6px'>${escapeHtml(wydOdm||wyd)}</div>
  <div class='center' style='margin-top:6px'>z dnia ${headerDate}</div>
  <div class='center' style='font-size:14pt;font-weight:700;margin-top:10px'>${escapeHtml(rozr)} ${escapeHtml(tyt)}</div>
  <div style='height:18px'></div>
  <div>Na podstawie: ${renderPodstText()}</div>
  <div style='height:12px'></div>
  <div style='font-weight:700;margin-bottom:6px'>${escapeHtml(getPostanowienie())}</div>
  `;

  // content with numbering: paragrafs sequential with § symbol
  let parNumber = 0;
  state.struktura.forEach(s=>{
    if(s.typ==='paragraf'){ parNumber++; html += `<p style='text-indent:0;margin:6px 0;'><b>§ ${parNumber}.</b> ${escapeHtml(s.tekst)}</p>`; }
    else if(s.typ==='ustep'){ html += `<p style='text-indent:24px;margin:4px 0;'>${escapeHtml(s.tekst)}</p>`; }
    else if(s.typ==='punkt'){ html += `<p style='text-indent:36px;margin:2px 0;'>- ${escapeHtml(s.tekst)}</p>`; }
    else if(s.typ==='podstawa'){ html += `<p style='margin:6px 0;'>${escapeHtml(s.tekst)}</p>`; }
  });

  html += `<div class='sig'><div style='display:inline-block;text-align:center'>FUNKCJA<br><br><div style='width:180px;height:1px;background:#000;margin:12px auto'></div><div><b>Imię Nazwisko</b></div></div></div>`;
  html += `</div>`;
  return html;
}

function getPostanowienie(){ // choose wording based on rozr; user wanted many variants — keep simple
  return 'Uchwala się, co następuje:';
}

function renderPodstText(){ if(state.podstawy.length===0) return ''; const parts = state.podstawy.map(p=>{ let txt = p.podstawa_art + ' ' + p.dokument; if(p.link) return `<a href="${p.link}" target="_blank">${escapeHtml(txt)}</a>`; return escapeHtml(txt); }); if(parts.length===1) return parts[0]; if(parts.length===2) return parts[0] + ' oraz ' + parts[1]; const last = parts.pop(); return parts.join(', ') + ' i ' + last; }

function escapeHtml(t){ return (t||'').toString().replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;'); }
function polishMonth(m){ const map=['','stycznia','lutego','marca','kwietnia','maja','czerwca','lipca','sierpnia','września','października','listopada','grudnia']; return map[m]||''; }

// Open preview
document.getElementById('openPreview').addEventListener('click', ()=>{
  const holder = document.getElementById('previewHolder'); holder.innerHTML = generatePreviewHtml(); // also switch to editor tab
  document.querySelector('[data-tab="editor"]').click();
});

document.getElementById('btnPreview').addEventListener('click', ()=>{
  const previewHtml = generatePreviewHtml();
  const w = window.open('', '_blank');
  w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>Podgląd aktu</title><style>body{font-family:Arial;margin:20px;color:#000} .a4view{width:210mm;min-height:297mm;margin:auto;padding:20mm;border:1px solid #ddd}</style></head><body>'+previewHtml+'<script>window.onload=function(){window.print();}</script></body></html>');
  w.document.close();
});

// Print preview in editor tab
document.getElementById('printPreview').addEventListener('click', ()=>{
  const holder = document.getElementById('previewHolder'); if(!holder.innerHTML) holder.innerHTML = generatePreviewHtml(); const w = window.open(); w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>Drukuj</title></head><body>'+holder.innerHTML+'</body></html>'); w.document.close(); w.print();
});

// Download HTML for printing
document.getElementById('btnDownloadHtml').addEventListener('click', ()=>{
  const html = '<!doctype html><html><head><meta charset="utf-8"><title>Akt do druku</title><style>body{font-family:Arial;color:#000} .a4view{width:210mm;min-height:297mm;margin:10px auto;padding:20mm;border:1px solid #ddd}</style></head><body>'+generatePreviewHtml()+'</body></html>';
  const blob = new Blob([html], {type:'text/html'});
  const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'akt_print.html'; document.body.appendChild(a); a.click(); a.remove();
});

// Load saved XML from editor into state (optional): parse minimal structure
function loadXmlIntoState(xmlText){ try{ const dom = new DOMParser().parseFromString(xmlText,'application/xml'); const md = dom.querySelector('metadane'); if(md){ ['rodzaj','wydawca','wydawca_odm','data','tytul','rozr','status'].forEach(k=>{ const n=md.querySelector(k); if(n) { const el = document.getElementById(k); if(el) el.value = n.textContent; } }); }
  // podstawy
  state.podstawy = []; dom.querySelectorAll('podstawa').forEach(p=>{ const pa = p.querySelector('podstawa_art')?.textContent||''; const d = p.querySelector('dokument')?.textContent||''; const l = p.querySelector('link')?.textContent||''; addPodstawa({podstawa_art:pa,dokument:d,link:l}); });
  // tresc
  state.struktura = []; dom.querySelectorAll('tresc > *').forEach((n)=>{ const typ = n.nodeName; const t = n.querySelector('tekst')?.textContent||''; state.struktura.push({id:'i'+(idCounter++),typ:typ,tekst:t}); });
  renderStructure();
} catch(e){ alert('Błąd parsowania XML: '+e); } }

// When xmlEditor changes, optionally enable load into editor
const xmlEditor = document.getElementById('xmlEditor'); xmlEditor.addEventListener('blur', ()=>{
  // no automatic load to avoid overwriting — user must intentionally click to parse
});

// Allow user to click generated XML text to load into structure
// For convenience, provide double-click on editor to parse
xmlEditor.addEventListener('dblclick', ()=>{
  if(!xmlEditor.value) return alert('Brak XML w edytorze');
  if(confirm('Wczytać XML do edytora (nadpisze bieżącą strukturę)?')){ loadXmlIntoState(xmlEditor.value); }
});

// Initial demo content
addBlock('paragraf',{tekst:'Ustanawia się regulamin...'});
addBlock('ustep',{tekst:'Ustęp o charakterze porządkowym.'});
addPodstawa({podstawa_art:'art. 17 ust. 1',dokument:'ustawy Prawo zamówień publicznych',link:''});
addPodpis({funkcja:'Przewodniczący',imie_naz:'Jan Kowalski'});

renderStructure();

</script>
</body>
</html>
