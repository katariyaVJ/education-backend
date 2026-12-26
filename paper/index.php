<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Paper Generator - KaTeX PDF</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css">
  <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.min.js"></script>
  <style>
    * { box-sizing: border-box; font-family: 'Segoe UI', system-ui, sans-serif; }
    body { margin: 0; background: #f1f5f9; color: #0f172a; }
    header { background: #0f172a; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
    header a { color: #93c5fd; text-decoration: none; font-size: 14px; font-weight: 600; }
    .controls { background: #fff; padding: 16px 24px; border-bottom: 1px solid #e2e8f0; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
    select, input { padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; }
    button { padding: 8px 14px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 14px; }
    .btn-primary { background: #2563eb; color: #fff; }
    .btn-print { background: #16a34a; color: #fff; }
    .paper-sheet { max-width: 820px; margin: 24px auto; background: #fff; padding: 32px 40px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
    .paper-header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 20px; }
    .paper-header h2 { margin: 0 0 6px; font-size: 22px; text-transform: uppercase; }
    .paper-meta { display: flex; justify-content: space-between; font-size: 13px; font-weight: 600; margin-top: 8px; }
    .q-item { margin-bottom: 16px; page-break-inside: avoid; }
    .q-title { font-weight: 600; font-size: 14px; margin-bottom: 6px; white-space: pre-wrap; }
    .q-img { max-height: 180px; margin: 6px 0; display: block; }
    .opts { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 16px; font-size: 13px; padding-left: 16px; }
    .ans-key { margin-top: 32px; border-top: 2px dashed #64748b; padding-top: 16px; page-break-before: always; }
    @media print {
      header, .controls { display: none !important; }
      body { background: #fff; }
      .paper-sheet { box-shadow: none; margin: 0; padding: 0; max-width: 100%; }
    }
  </style>
</head>
<body>
  <header>
    <div><b>Paper Generator</b> — Instant KaTeX PDF</div>
    <a href="/admin">Open Admin Panel &rarr;</a>
  </header>

  <div class="controls">
    <input type="text" id="schoolName" value="My Coaching Institute" placeholder="School / Institute Name" />
    <select id="stdSel"><option value="">Standard</option></select>
    <select id="subSel"><option value="">Subject</option></select>
    <select id="chSel"><option value="">Chapter</option></select>
    <select id="topicSel"><option value="">Topic</option></select>
    <select id="langSel">
      <option value="en">English</option>
      <option value="gu">ગુજરાતી</option>
      <option value="hi">हिन्दी</option>
    </select>
    <input type="number" id="qCount" value="20" min="1" max="100" style="width:75px;" title="Questions" />
    <button class="btn-primary" onclick="generatePaper()">Generate Paper</button>
    <button class="btn-print" onclick="window.print()">Print / Save PDF</button>
  </div>

  <div class="paper-sheet" id="paperSheet">
    <div style="text-align:center; color:#64748b; padding:40px 0;">
      Select Standard, Subject, Chapter, Topic and click <b>Generate Paper</b>.
    </div>
  </div>

  <script>
    async function api(url, opts = {}) {
      const res = await fetch(url, opts);
      return res.json();
    }

    async function init() {
      const res = await api('/api/standards');
      const sel = document.getElementById('stdSel');
      res.data.forEach(s => sel.add(new Option(s.name, s.id)));
    }

    document.getElementById('stdSel').onchange = async (e) => {
      const s = document.getElementById('subSel');
      s.innerHTML = '<option value="">Subject</option>';
      if (!e.target.value) return;
      const res = await api('/api/subjects?standard_id=' + e.target.value);
      res.data.forEach(x => s.add(new Option(x.name, x.id)));
    };

    document.getElementById('subSel').onchange = async (e) => {
      const c = document.getElementById('chSel');
      c.innerHTML = '<option value="">Chapter</option>';
      if (!e.target.value) return;
      const res = await api('/api/chapters?subject_id=' + e.target.value);
      res.data.forEach(x => c.add(new Option((x.chapter_number ? 'Ch ' + x.chapter_number + ': ' : '') + x.name, x.id)));
    };

    document.getElementById('chSel').onchange = async (e) => {
      const t = document.getElementById('topicSel');
      t.innerHTML = '<option value="">Topic</option>';
      if (!e.target.value) return;
      const res = await api('/api/topics?chapter_id=' + e.target.value);
      res.data.forEach(x => t.add(new Option(`${x.name} (${x.collected_questions})`, x.id)));
    };

    async function generatePaper() {
      const topicId = document.getElementById('topicSel').value;
      if (!topicId) return alert('Please select a topic first.');
      const count = parseInt(document.getElementById('qCount').value) || 20;
      const lang = document.getElementById('langSel').value;

      const res = await api('/api/generate-paper', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ topic_ids: [topicId], count, lang })
      });

      const school = document.getElementById('schoolName').value || 'Question Paper';
      const stdText = document.getElementById('stdSel').selectedOptions[0]?.text || '';
      const subText = document.getElementById('subSel').selectedOptions[0]?.text || '';

      let html = `
        <div class="paper-header">
          <h2>${esc(school)}</h2>
          <div class="paper-meta">
            <span>${esc(stdText)} | ${esc(subText)}</span>
            <span>Total Marks: ${res.data.length}</span>
          </div>
        </div>
      `;

      let ansList = [];
      res.data.forEach((q, idx) => {
        const n = idx + 1;
        const ans = (q.correct_answer || '').replace('que_', '').toUpperCase();
        ansList.push(`<b>${n}.</b> ${ans}`);
        html += `
          <div class="q-item">
            <div class="q-title">Q.${n}) ${esc(q.question)}</div>
            ${q.q_img ? `<img class="q-img" src="/${q.q_img}" />` : ''}
            <div class="opts">
              <div>(A) ${esc(q.opt_a)}</div>
              <div>(B) ${esc(q.opt_b)}</div>
              <div>(C) ${esc(q.opt_c)}</div>
              <div>(D) ${esc(q.opt_d)}</div>
            </div>
          </div>
        `;
      });

      html += `
        <div class="ans-key">
          <h3 style="margin-top:0;">Answer Key</h3>
          <div style="display:flex; flex-wrap:wrap; gap:14px; font-size:13px;">${ansList.join('')}</div>
        </div>
      `;

      const sheet = document.getElementById('paperSheet');
      sheet.innerHTML = html;

      if (window.renderMathInElement) {
        renderMathInElement(sheet, { delimiters: [{left: '$$', right: '$$', display: true}, {left: '$', right: '$', display: false}], throwOnError: false });
      }
    }

    function esc(s) { return (s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
    init();
  </script>
</body>
</html>
