<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>EduAdmin — Question Bank & Paper Generator</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css">
  <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.min.js"></script>
  <style>
    :root { --primary: #2563eb; --dark: #0f172a; --bg: #f1f5f9; --border: #e2e8f0; }
    * { box-sizing: border-box; font-family: 'Segoe UI', system-ui, sans-serif; }
    body { margin: 0; background: var(--bg); color: #1e293b; display: flex; min-height: 100vh; }

    /* Sidebar */
    .sidebar { width: 240px; background: var(--dark); color: #fff; padding: 20px 14px; display: flex; flex-direction: column; flex-shrink: 0; }
    .brand { font-size: 18px; font-weight: 700; padding: 8px 12px 20px; border-bottom: 1px solid #1e293b; margin-bottom: 16px; color: #60a5fa; }
    .nav-btn { display: block; width: 100%; text-align: left; padding: 11px 14px; margin-bottom: 6px; border: none; border-radius: 8px; background: transparent; color: #cbd5e1; font-size: 14px; font-weight: 600; cursor: pointer; }
    .nav-btn:hover { background: #1e293b; color: #fff; }
    .nav-btn.active { background: var(--primary); color: #fff; }

    /* Main */
    .main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
    .topbar { background: #fff; padding: 14px 24px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
    .topbar h2 { margin: 0; font-size: 18px; }
    .content { padding: 20px 24px; flex: 1; }
    .section { display: none; }
    .section.active { display: block; }

    /* Controls & Cards */
    .toolbar { background: #fff; padding: 14px 18px; border-radius: 10px; border: 1px solid var(--border); display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 18px; }
    select, input, textarea { padding: 8px 11px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13px; background: #fff; }
    button.btn { padding: 8px 14px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 13px; }
    .btn-primary { background: var(--primary); color: #fff; }
    .btn-success { background: #16a34a; color: #fff; }
    .btn-danger { background: #dc2626; color: #fff; }
    .btn-edit { background: #f59e0b; color: #fff; }

    .card { background: #fff; border-radius: 10px; padding: 16px 20px; margin-bottom: 14px; border: 1px solid var(--border); }
    .q-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; font-size: 12px; color: #64748b; }
    .q-text { font-size: 15px; font-weight: 600; margin-bottom: 10px; white-space: pre-wrap; line-height: 1.5; }
    .q-img { max-height: 200px; border: 1px solid var(--border); border-radius: 6px; margin-bottom: 10px; display: block; }
    .opts { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 8px; }
    .opt { padding: 8px 10px; border: 1px solid var(--border); border-radius: 6px; font-size: 13px; background: #f8fafc; }
    .opt.correct { background: #dcfce7; border-color: #22c55e; font-weight: 600; color: #14532d; }

    /* Paper Sheet + Watermark */
    .paper-sheet { position: relative; max-width: 820px; margin: 0 auto; background: #fff; padding: 36px 44px; border: 1px solid var(--border); border-radius: 8px; overflow: hidden; }
    .watermark { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-35deg); font-size: 64px; font-weight: 800; color: rgba(15, 23, 42, 0.06); pointer-events: none; z-index: 0; white-space: nowrap; user-select: none; display: none; }
    .paper-content { position: relative; z-index: 1; }
    .paper-header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 20px; }
    .paper-header h2 { margin: 0 0 4px; font-size: 22px; text-transform: uppercase; }
    .paper-meta { display: flex; justify-content: space-between; font-size: 13px; font-weight: 600; margin-top: 8px; }
    .q-item { margin-bottom: 16px; page-break-inside: avoid; }
    .ans-key { margin-top: 32px; border-top: 2px dashed #64748b; padding-top: 16px; page-break-before: always; }

    /* Modal */
    .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 50; align-items: center; justify-content: center; }
    .modal.open { display: flex; }
    .modal-box { background: #fff; width: 95%; max-width: 650px; border-radius: 10px; padding: 20px; max-height: 90vh; overflow-y: auto; }
    .fg { margin-bottom: 12px; }
    .fg label { display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px; }
    .fg input, .fg textarea, .fg select { width: 100%; }

    @media print {
      .sidebar, .topbar, .toolbar { display: none !important; }
      body { background: #fff; display: block; }
      .content { padding: 0; }
      .paper-sheet { border: none; padding: 0; max-width: 100%; }
      .watermark { display: block !important; }
    }
  </style>
</head>
<body>
  <aside class="sidebar">
    <div class="brand">EduAdmin Panel</div>
    <button class="nav-btn active" onclick="switchTab('qb', this)">Question Bank (CRUD)</button>
    <button class="nav-btn" onclick="switchTab('pg', this)">Paper Generator (PDF)</button>
  </aside>

  <div class="main">
    <div class="topbar">
      <h2 id="pageTitle">Question Bank Management</h2>
      <span style="font-size:13px; color:#64748b;">2,39,232 Questions | 32,878 Diagrams</span>
    </div>

    <div class="content">
      <!-- SECTION 1: QUESTION BANK CRUD -->
      <div id="tab-qb" class="section active">
        <div class="toolbar">
          <select id="qbStd"><option value="">Standard</option></select>
          <select id="qbSub"><option value="">Subject</option></select>
          <select id="qbCh"><option value="">Chapter</option></select>
          <select id="qbTopic"><option value="">Topic</option></select>
          <select id="qbLang"><option value="en">English</option><option value="gu">ગુજરાતી</option><option value="hi">हिन्दी</option></select>
          <input type="text" id="qbSearch" placeholder="Search question or ID..." />
          <button class="btn btn-primary" onclick="loadQuestions(1)">Load</button>
          <button class="btn btn-success" onclick="openAddModal()">+ Add Question</button>
        </div>
        <div id="qbList"><div class="card" style="text-align:center; color:#64748b;">Select Topic and click <b>Load</b>.</div></div>
      </div>

      <!-- SECTION 2: PAPER GENERATOR WITH WATERMARK -->
      <div id="tab-pg" class="section">
        <div class="toolbar">
          <input type="text" id="pgSchool" value="My Coaching Institute" placeholder="School / Institute Name" />
          <input type="text" id="pgWatermark" value="CONFIDENTIAL" placeholder="Watermark Text" />
          <input type="text" id="pgTime" value="1 Hour" placeholder="Time (e.g. 1 Hour)" style="width:100px;" />
          <select id="pgStd"><option value="">Standard</option></select>
          <select id="pgSub"><option value="">Subject</option></select>
          <select id="pgCh"><option value="">Chapter</option></select>
          <select id="pgTopic"><option value="">Topic</option></select>
          <select id="pgLang"><option value="en">English</option><option value="gu">ગુજરાતી</option><option value="hi">हिन्दी</option></select>
          <input type="number" id="pgCount" value="20" min="1" max="100" style="width:70px;" title="Questions" />
          <button class="btn btn-primary" onclick="generatePaper()">Generate Paper</button>
          <button class="btn btn-success" onclick="window.print()">Print / Save PDF</button>
        </div>

        <div class="watermark" id="wmText">CONFIDENTIAL</div>
        <div class="paper-sheet" id="paperSheet">
          <div style="text-align:center; color:#64748b; padding:40px 0;">Configure details above and click <b>Generate Paper</b>.</div>
        </div>
      </div>
    </div>
  </div>

  <!-- ADD / EDIT MODAL -->
  <div class="modal" id="qModal">
    <div class="modal-box">
      <h3 id="modalTitle" style="margin-top:0;">Edit Question</h3>
      <input type="hidden" id="editId" />
      <div class="fg"><label>Question</label><textarea id="fQuestion" rows="3"></textarea></div>
      <div class="opts">
        <div class="fg"><label>Option A</label><input id="fOptA" /></div>
        <div class="fg"><label>Option B</label><input id="fOptB" /></div>
        <div class="fg"><label>Option C</label><input id="fOptC" /></div>
        <div class="fg"><label>Option D</label><input id="fOptD" /></div>
      </div>
      <div class="opts">
        <div class="fg"><label>Correct Answer</label>
          <select id="fAns"><option value="que_a">Option A</option><option value="que_b">Option B</option><option value="que_c">Option C</option><option value="que_d">Option D</option></select>
        </div>
        <div class="fg"><label>Difficulty</label>
          <select id="fLevel"><option value="1">1 (Easy)</option><option value="2">2 (Medium)</option><option value="3">3 (Hard)</option></select>
        </div>
      </div>
      <div class="fg"><label>Solution</label><textarea id="fSol" rows="3"></textarea></div>
      <div style="display:flex; gap:10px; justify-content:flex-end;">
        <button class="btn" onclick="closeModal()">Cancel</button>
        <button class="btn btn-primary" onclick="saveQuestion()">Save</button>
      </div>
    </div>
  </div>

  <script>
    let currentQuestions = [];
    async function api(url, opts = {}) { return (await fetch(url, opts)).json(); }
    function esc(s) { return (s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

    function switchTab(tab, btn) {
      document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
      document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
      document.getElementById('tab-' + tab).classList.add('active');
      btn.classList.add('active');
      document.getElementById('pageTitle').innerText = tab === 'qb' ? 'Question Bank Management' : 'Paper Generator (with Watermark)';
    }

    function bindCascade(prefix) {
      const std = document.getElementById(prefix + 'Std');
      const sub = document.getElementById(prefix + 'Sub');
      const ch = document.getElementById(prefix + 'Ch');
      const top = document.getElementById(prefix + 'Topic');

      std.onchange = async () => {
        sub.innerHTML = '<option value="">Subject</option>'; ch.innerHTML = '<option value="">Chapter</option>'; top.innerHTML = '<option value="">Topic</option>';
        if (!std.value) return;
        (await api('/api/subjects?standard_id=' + std.value)).data.forEach(x => sub.add(new Option(x.name, x.id)));
      };
      sub.onchange = async () => {
        ch.innerHTML = '<option value="">Chapter</option>'; top.innerHTML = '<option value="">Topic</option>';
        if (!sub.value) return;
        (await api('/api/chapters?subject_id=' + sub.value)).data.forEach(x => ch.add(new Option((x.chapter_number ? 'Ch ' + x.chapter_number + ': ' : '') + x.name, x.id)));
      };
      ch.onchange = async () => {
        top.innerHTML = '<option value="">Topic</option>';
        if (!ch.value) return;
        (await api('/api/topics?chapter_id=' + ch.value)).data.forEach(x => top.add(new Option(`${x.name} (${x.collected_questions})`, x.id)));
      };
    }

    async function init() {
      const res = await api('/api/standards');
      ['qbStd', 'pgStd'].forEach(id => {
        const sel = document.getElementById(id);
        res.data.forEach(s => sel.add(new Option(s.name, s.id)));
      });
      bindCascade('qb');
      bindCascade('pg');
    }

    async function loadQuestions(page = 1) {
      const topicId = document.getElementById('qbTopic').value;
      if (!topicId) return alert('Select a topic first');
      const lang = document.getElementById('qbLang').value;
      const search = encodeURIComponent(document.getElementById('qbSearch').value.trim());
      const res = await api(`/api/questions?topic_id=${topicId}&lang=${lang}&page=${page}&search=${search}`);
      currentQuestions = res.data;

      const list = document.getElementById('qbList');
      list.innerHTML = `<div style="margin-bottom:10px; font-size:13px; color:#475569;">Total Found: <b>${res.total}</b></div>`;
      res.data.forEach((q, idx) => {
        const card = document.createElement('div');
        card.className = 'card';
        card.innerHTML = `
          <div class="q-top">
            <span><b>#${q.id}</b> (Source: ${q.source_qid}) | Level: ${q.level || '-'}</span>
            <div>
              <button class="btn btn-edit" onclick="openEditModal(${idx})">Edit</button>
              <button class="btn btn-danger" onclick="deleteQuestion(${q.id})">Delete</button>
            </div>
          </div>
          <div class="q-text">${esc(q.question)}</div>
          ${q.q_img ? `<img class="q-img" src="/${q.q_img}" />` : ''}
          <div class="opts">
            <div class="opt ${q.correct_answer === 'que_a' ? 'correct' : ''}">A) ${esc(q.opt_a)}</div>
            <div class="opt ${q.correct_answer === 'que_b' ? 'correct' : ''}">B) ${esc(q.opt_b)}</div>
            <div class="opt ${q.correct_answer === 'que_c' ? 'correct' : ''}">C) ${esc(q.opt_c)}</div>
            <div class="opt ${q.correct_answer === 'que_d' ? 'correct' : ''}">D) ${esc(q.opt_d)}</div>
          </div>`;
        list.appendChild(card);
      });
      if (window.renderMathInElement) renderMathInElement(list, { delimiters: [{left:'$$',right:'$$',display:true},{left:'$',right:'$',display:false}], throwOnError: false });
    }

    async function generatePaper() {
      const topicId = document.getElementById('pgTopic').value;
      if (!topicId) return alert('Select a topic first');
      const count = parseInt(document.getElementById('pgCount').value) || 20;
      const lang = document.getElementById('pgLang').value;
      const wm = document.getElementById('pgWatermark').value.trim();
      const wmEl = document.getElementById('wmText');
      wmEl.innerText = wm;
      wmEl.style.display = wm ? 'block' : 'none';

      const res = await api('/api/generate-paper', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ topic_ids: [topicId], count, lang })
      });

      const school = document.getElementById('pgSchool').value || 'Question Paper';
      const timeTxt = document.getElementById('pgTime').value || '1 Hour';
      const stdText = document.getElementById('pgStd').selectedOptions[0]?.text || '';
      const subText = document.getElementById('pgSub').selectedOptions[0]?.text || '';

      let html = `<div class="paper-content">
        <div class="paper-header">
          <h2>${esc(school)}</h2>
          <div class="paper-meta"><span>${esc(stdText)} | ${esc(subText)}</span><span>Time: ${esc(timeTxt)} | Marks: ${res.data.length}</span></div>
        </div>`;
      let ansList = [];
      res.data.forEach((q, idx) => {
        const n = idx + 1;
        ansList.push(`<b>${n}.</b> ${(q.correct_answer || '').replace('que_', '').toUpperCase()}`);
        html += `<div class="q-item">
          <div class="q-text" style="font-size:14px;">Q.${n}) ${esc(q.question)}</div>
          ${q.q_img ? `<img class="q-img" src="/${q.q_img}" />` : ''}
          <div class="opts"><div>(A) ${esc(q.opt_a)}</div><div>(B) ${esc(q.opt_b)}</div><div>(C) ${esc(q.opt_c)}</div><div>(D) ${esc(q.opt_d)}</div></div>
        </div>`;
      });
      html += `<div class="ans-key"><h3 style="margin-top:0;">Answer Key</h3><div style="display:flex; flex-wrap:wrap; gap:14px; font-size:13px;">${ansList.join('')}</div></div></div>`;

      const sheet = document.getElementById('paperSheet');
      sheet.innerHTML = html;
      if (window.renderMathInElement) renderMathInElement(sheet, { delimiters: [{left:'$$',right:'$$',display:true},{left:'$',right:'$',display:false}], throwOnError: false });
    }

    function openAddModal() {
      if (!document.getElementById('qbTopic').value) return alert('Select a topic first');
      document.getElementById('modalTitle').innerText = 'Add New Question';
      document.getElementById('editId').value = '';
      ['fQuestion','fOptA','fOptB','fOptC','fOptD','fSol'].forEach(id => document.getElementById(id).value = '');
      document.getElementById('qModal').classList.add('open');
    }
    function openEditModal(idx) {
      const q = currentQuestions[idx];
      document.getElementById('modalTitle').innerText = 'Edit Question #' + q.id;
      document.getElementById('editId').value = q.id;
      document.getElementById('fQuestion').value = q.question || '';
      document.getElementById('fOptA').value = q.opt_a || ''; document.getElementById('fOptB').value = q.opt_b || '';
      document.getElementById('fOptC').value = q.opt_c || ''; document.getElementById('fOptD').value = q.opt_d || '';
      document.getElementById('fAns').value = q.correct_answer || 'que_a';
      document.getElementById('fLevel').value = q.level || '1';
      document.getElementById('fSol').value = q.solution || '';
      document.getElementById('qModal').classList.add('open');
    }
    function closeModal() { document.getElementById('qModal').classList.remove('open'); }
    async function saveQuestion() {
      const id = document.getElementById('editId').value, lang = document.getElementById('qbLang').value, topicId = document.getElementById('qbTopic').value;
      if (id) {
        await api(`/api/admin/questions/${id}`, { method: 'PUT', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ lang, level: fLevel.value, correct_answer: fAns.value, question: fQuestion.value, opt_a: fOptA.value, opt_b: fOptB.value, opt_c: fOptC.value, opt_d: fOptD.value, solution: fSol.value }) });
      } else {
        const p = lang === 'gu' ? 'gu' : (lang === 'hi' ? 'hi' : 'en');
        const body = { topic_id: topicId, level: fLevel.value, correct_answer: fAns.value };
        body[`${p}_question`] = fQuestion.value; body[`${p}_opt_a`] = fOptA.value; body[`${p}_opt_b`] = fOptB.value; body[`${p}_opt_c`] = fOptC.value; body[`${p}_opt_d`] = fOptD.value; body[`${p}_solution`] = fSol.value;
        await api('/api/admin/questions', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(body) });
      }
      closeModal(); loadQuestions(1);
    }
    async function deleteQuestion(id) {
      if (!confirm('Delete question #' + id + '?')) return;
      await api(`/api/admin/questions/${id}`, { method: 'DELETE' });
      loadQuestions(1);
    }
    init();
  </script>
</body>
</html>
