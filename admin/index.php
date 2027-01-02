<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>EduAdmin Pro — Question Bank, PYQ, Paper Generator & Live Exams</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css">
  <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.min.js"></script>
  <style>
    :root {
      --primary: #2563eb; --primary-hover: #1d4ed8; --primary-soft: #eff6ff;
      --dark: #0f172a; --sidebar: #0b1120; --bg: #f8fafc; --card: #ffffff;
      --border: #e2e8f0; --text: #1e293b; --muted: #64748b;
      --success: #16a34a; --danger: #dc2626; --warn: #d97706;
    }
    * { box-sizing: border-box; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; }
    body { margin: 0; background: var(--bg); color: var(--text); display: flex; min-height: 100vh; }

    /* Sidebar */
    .sidebar { width: 260px; background: var(--sidebar); color: #fff; padding: 22px 14px; display: flex; flex-direction: column; flex-shrink: 0; border-right: 1px solid #1e293b; }
    .brand { padding: 4px 12px 20px; border-bottom: 1px solid #1e293b; margin-bottom: 18px; }
    .brand-title { font-size: 19px; font-weight: 800; color: #fff; letter-spacing: -0.3px; }
    .brand-title span { color: #60a5fa; }
    .brand-sub { font-size: 11px; color: #94a3b8; margin-top: 3px; font-weight: 500; }
    .nav-label { font-size: 10px; text-transform: uppercase; letter-spacing: 0.8px; color: #64748b; font-weight: 700; padding: 8px 14px 6px; }
    .nav-btn { display: flex; align-items: center; gap: 10px; width: 100%; text-align: left; padding: 10px 14px; margin-bottom: 4px; border: none; border-radius: 8px; background: transparent; color: #cbd5e1; font-size: 13.5px; font-weight: 600; cursor: pointer; transition: all 0.15s ease; }
    .nav-btn:hover { background: #1e293b; color: #fff; }
    .nav-btn.active { background: var(--primary); color: #fff; box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35); }

    /* Main */
    .main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
    .topbar { background: var(--card); padding: 14px 28px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 20; }
    .topbar h2 { margin: 0; font-size: 18px; font-weight: 700; color: var(--dark); }
    .pill { font-size: 12px; background: var(--primary-soft); color: var(--primary); padding: 5px 12px; border-radius: 999px; font-weight: 600; border: 1px solid #bfdbfe; }
    .content { padding: 24px 28px; flex: 1; max-width: 1280px; width: 100%; margin: 0 auto; }
    .section { display: none; }
    .section.active { display: block; }

    /* Stats & Cards */
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 16px; margin-bottom: 24px; }
    .stat-card { background: var(--card); padding: 20px; border-radius: 12px; border: 1px solid var(--border); box-shadow: 0 1px 2px rgba(0,0,0,0.03); }
    .stat-card .lbl { font-size: 11.5px; color: var(--muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; }
    .stat-card .val { font-size: 28px; font-weight: 800; color: var(--dark); margin-top: 6px; }
    .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    @media (max-width: 960px) { .two-col { grid-template-columns: 1fr; } }

    .card { background: var(--card); border-radius: 12px; padding: 18px 22px; margin-bottom: 16px; border: 1px solid var(--border); box-shadow: 0 1px 2px rgba(0,0,0,0.03); }
    .card-title { margin: 0 0 14px; font-size: 15px; font-weight: 700; color: var(--dark); }

    /* Forms & Toolbars */
    .toolbar { background: var(--card); padding: 18px 20px; border-radius: 12px; border: 1px solid var(--border); display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; margin-bottom: 20px; box-shadow: 0 1px 2px rgba(0,0,0,0.03); }
    .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; width: 100%; }
    label.mini { display: block; font-size: 11.5px; font-weight: 600; color: #475569; margin-bottom: 5px; }
    select, input, textarea { padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 7px; font-size: 13px; background: #fff; color: var(--text); outline: none; transition: border-color 0.15s; }
    select:focus, input:focus, textarea:focus { border-color: var(--primary); }
    .check-wrap { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: var(--text); cursor: pointer; padding: 6px 0; }
    .check-wrap input { width: 16px; height: 16px; cursor: pointer; }

    button.btn { padding: 9px 16px; border: none; border-radius: 7px; cursor: pointer; font-weight: 600; font-size: 13px; transition: all 0.15s; display: inline-flex; align-items: center; gap: 6px; }
    .btn-primary { background: var(--primary); color: #fff; }
    .btn-primary:hover { background: var(--primary-hover); }
    .btn-success { background: var(--success); color: #fff; }
    .btn-danger { background: var(--danger); color: #fff; }
    .btn-edit { background: var(--warn); color: #fff; }
    .btn-outline { background: #fff; color: var(--text); border: 1px solid #cbd5e1 !important; }

    /* Questions UI */
    .q-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; font-size: 12px; color: var(--muted); padding-bottom: 8px; border-bottom: 1px solid #f1f5f9; }
    .q-text { font-size: 15px; font-weight: 600; margin-bottom: 12px; white-space: pre-wrap; line-height: 1.55; color: var(--dark); }
    .q-img { max-height: 220px; border: 1px solid var(--border); border-radius: 8px; margin-bottom: 12px; display: block; }
    .opts { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px; }
    @media (max-width: 640px) { .opts { grid-template-columns: 1fr; } }
    .opt { padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13.5px; background: #f8fafc; }
    .opt.correct { background: #dcfce7; border-color: #22c55e; font-weight: 600; color: #14532d; }
    .sol-box { background: #f0f9ff; border-left: 4px solid #0284c7; padding: 10px 14px; border-radius: 6px; font-size: 13px; margin-top: 8px; white-space: pre-wrap; }

    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { text-align: left; padding: 11px 12px; border-bottom: 1px solid var(--border); }
    th { background: #f8fafc; font-weight: 700; color: #475569; font-size: 12px; text-transform: uppercase; }

    /* Paper Sheet + Reference Watermark */
    .set-tabs { display: flex; gap: 8px; margin-bottom: 14px; }
    .set-tab { padding: 7px 16px; border-radius: 7px; border: 1px solid #cbd5e1; background: #fff; cursor: pointer; font-weight: 600; font-size: 13px; }
    .set-tab.active { background: var(--dark); color: #fff; border-color: var(--dark); }
    .paper-sheet { position: relative; max-width: 840px; margin: 0 auto; background: #fff; padding: 38px 46px; border: 1px solid var(--border); border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.04); }
    .watermark { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-52deg); font-size: clamp(44px, 7vw, 84px); font-weight: 700; letter-spacing: 1px; color: rgba(0, 0, 0, 0.13); pointer-events: none; z-index: 0; white-space: nowrap; user-select: none; display: none; }
    .paper-content { position: relative; z-index: 1; }
    .paper-header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 18px; }
    .paper-header img.inst-logo { max-height: 54px; margin-bottom: 6px; }
    .paper-header h2 { margin: 0 0 4px; font-size: 21px; text-transform: uppercase; }
    .paper-meta { display: flex; justify-content: space-between; font-size: 13px; font-weight: 600; margin-top: 8px; flex-wrap: wrap; gap: 8px; }
    .sec-heading { background: #f1f5f9; padding: 6px 12px; font-weight: 700; font-size: 14px; border-left: 4px solid #0f172a; margin: 16px 0 12px; }
    .q-item { margin-bottom: 14px; page-break-inside: avoid; }
    .ans-key-box { margin-top: 28px; border-top: 2px dashed #64748b; padding-top: 16px; page-break-before: always; }

    /* Modal */
    .modal { display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 50; align-items: center; justify-content: center; backdrop-filter: blur(2px); }
    .modal.open { display: flex; }
    .modal-box { background: #fff; width: 95%; max-width: 660px; border-radius: 12px; padding: 24px; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); }
    .fg { margin-bottom: 12px; }
    .fg label { display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px; color: #475569; }
    .fg input, .fg textarea, .fg select { width: 100%; }

    @media (max-width: 768px) {
      body { flex-direction: column; }
      .sidebar { width: 100%; padding: 12px; flex-direction: row; flex-wrap: wrap; align-items: center; gap: 6px; border-right: none; border-bottom: 1px solid #1e293b; }
      .brand { border-bottom: none; padding: 0 8px 0 0; margin-bottom: 0; }
      .brand-sub, .nav-label { display: none; }
      .nav-btn { width: auto; padding: 8px 12px; margin-bottom: 0; font-size: 12.5px; }
      .topbar { padding: 12px 16px; }
      .content { padding: 14px 16px; }
      .paper-sheet { padding: 20px 16px; }
    }

    @media print {
      .sidebar, .topbar, .toolbar, .set-tabs { display: none !important; }
      body { background: #fff; display: block; }
      .content { padding: 0; max-width: 100%; }
      .paper-sheet { border: none; box-shadow: none; padding: 0; max-width: 100%; }
      .watermark { position: fixed !important; display: block !important; font-size: 76px !important; }
    }
  </style>
</head>
<body>
  <aside class="sidebar">
    <div class="brand">
      <div class="brand-title">Edu<span>Admin</span> Pro</div>
      <div class="brand-sub">Question Bank &amp; Exam Suite</div>
    </div>
    <div class="nav-label">Management</div>
    <button class="nav-btn active" onclick="switchTab('dash', this)">Dashboard</button>
    <button class="nav-btn" onclick="switchTab('qb', this)">Question Bank (CRUD)</button>
    <button class="nav-btn" onclick="switchTab('pyq', this)">Old Question Papers</button>
    <div class="nav-label">Tools</div>
    <button class="nav-btn" onclick="switchTab('pg', this)">Paper Generator (PDF)</button>
    <button class="nav-btn" onclick="switchTab('live', this)">Live Exams</button>
    <div style="margin-top:auto; padding-top:16px; border-top:1px solid #1e293b;">
      <a href="/logout" class="nav-btn" style="text-decoration:none; color:#f87171;">Logout</a>
    </div>
  </aside>

  <div class="main">
    <div class="topbar">
      <h2 id="pageTitle">Dashboard Overview</h2>
      <span class="pill">EN / GU / HI | Classes 9–12 + PYQs</span>
    </div>

    <div class="content">
      <!-- 1. DASHBOARD -->
      <div id="tab-dash" class="section active">
        <div class="stats-grid" id="dashStats"></div>
        <div class="two-col">
          <div class="card">
            <h3 class="card-title">Recent Generated Papers</h3>
            <table><thead><tr><th>Title</th><th>Marks</th><th>Sets</th><th>Date</th></tr></thead><tbody id="recentPapersBody"></tbody></table>
          </div>
          <div class="card">
            <h3 class="card-title">Recent Admin Activity</h3>
            <table><thead><tr><th>Action</th><th>Details</th><th>Time</th></tr></thead><tbody id="recentActivityBody"></tbody></table>
          </div>
        </div>
      </div>

      <!-- 2. QUESTION BANK CRUD -->
      <div id="tab-qb" class="section">
        <div class="toolbar">
          <select id="qbStd"><option value="">Standard</option></select>
          <select id="qbSub"><option value="">Subject</option></select>
          <select id="qbCh"><option value="">Chapter</option></select>
          <select id="qbTopic"><option value="">Topic</option></select>
          <select id="qbLang"><option value="en">English</option><option value="gu">ગુજરાતી</option><option value="hi">हिन्दी</option></select>
          <select id="qbLevel"><option value="">All Levels</option><option value="1">Level 1</option><option value="2">Level 2</option><option value="3">Level 3</option></select>
          <input type="text" id="qbSearch" placeholder="Search question or ID..." />
          <button class="btn btn-primary" onclick="loadQuestions(1)">Load</button>
          <button class="btn btn-success" onclick="openAddModal()">+ Add Question</button>
        </div>
        <div id="qbList"><div class="card" style="text-align:center; color:var(--muted);">Select Standard, Subject, Chapter, Topic and click <b>Load</b>.</div></div>
        <div id="qbPagination" style="display:flex; justify-content:center; gap:12px; align-items:center; margin-top:16px;"></div>
      </div>

      <!-- 3. OLD QUESTION PAPERS (PYQ) -->
      <div id="tab-pyq" class="section">
        <div class="toolbar">
          <select id="pyqExam"><option value="">Select Exam</option></select>
          <select id="pyqYear"><option value="">Select Year</option></select>
          <select id="pyqPaper"><option value="">Select Subject Paper</option></select>
          <select id="pyqLang"><option value="en">English</option><option value="gu">ગુજરાતી</option><option value="hi">हिन्दी</option></select>
          <button class="btn btn-primary" onclick="loadPyqQuestions(1)">Load Paper</button>
        </div>
        <div id="pyqList"><div class="card" style="text-align:center; color:var(--muted);">Select Exam, Year, and Subject Paper to view Previous Year Questions.</div></div>
        <div id="pyqPagination" style="display:flex; justify-content:center; gap:12px; align-items:center; margin-top:16px;"></div>
      </div>

      <!-- 4. PAPER GENERATOR -->
      <div id="tab-pg" class="section">
        <div class="toolbar">
          <div class="form-grid">
            <div><label class="mini">Institute Name (Optional)</label><input id="pgSchool" value="My Coaching Institute" style="width:100%;" /></div>
            <div><label class="mini">Logo URL (Optional)</label><input id="pgLogo" placeholder="https://.../logo.png" style="width:100%;" /></div>
            <div><label class="mini">Exam Title (Optional)</label><input id="pgTitle" value="Unit Test - 1" style="width:100%;" /></div>
            <div><label class="mini">Date (Optional)</label><input type="date" id="pgDate" style="width:100%;" /></div>
            <div><label class="mini">Duration (Optional)</label><input id="pgTime" value="1 Hour" style="width:100%;" /></div>
            <div><label class="mini">Watermark Text (Optional)</label><input id="pgWatermark" placeholder="e.g. CONFIDENTIAL" style="width:100%;" /></div>
          </div>
          <div class="form-grid" style="margin-top:4px;">
            <div><label class="mini">Paper Source</label>
              <select id="pgSource" style="width:100%;" onchange="togglePgSource()">
                <option value="qb">Question Bank (9–12 &amp; Competitive)</option>
                <option value="pyq">Old Question Papers (PYQ)</option>
              </select>
            </div>
            <div class="pg-qb-field"><label class="mini">Standard for Paper</label><select id="pgStd" style="width:100%;"><option value="">Select Standard</option></select></div>
            <div class="pg-qb-field"><label class="mini">Subject for Paper</label><select id="pgSub" style="width:100%;"><option value="">Select Subject</option></select></div>
            <div class="pg-qb-field"><label class="mini">Chapter for Paper</label><select id="pgCh" style="width:100%;"><option value="">Select Chapter</option></select></div>
            <div class="pg-qb-field"><label class="mini">Topic for Paper</label><select id="pgTopic" style="width:100%;"><option value="">Select Topic</option></select></div>

            <div class="pg-pyq-field" style="display:none;"><label class="mini">Exam for Paper</label><select id="pgPyqExam" style="width:100%;"><option value="">Select Exam</option></select></div>
            <div class="pg-pyq-field" style="display:none;"><label class="mini">Year for Paper</label><select id="pgPyqYear" style="width:100%;"><option value="">Select Year</option></select></div>
            <div class="pg-pyq-field" style="display:none;"><label class="mini">Subject Paper</label><select id="pgPyqPaper" style="width:100%;"><option value="">Select Paper</option></select></div>

            <div><label class="mini">Medium</label><select id="pgLang" style="width:100%;"><option value="en">English</option><option value="gu">ગુજરાતી</option><option value="hi">हिन्दी</option></select></div>
            <div><label class="mini">Questions Count</label><input type="number" id="pgCount" value="20" min="1" max="150" style="width:100%;" /></div>
            <div><label class="mini">Sets (No-Repeat)</label><select id="pgSets" style="width:100%;"><option value="A">Set A Only</option><option value="A,B">Set A & B</option><option value="A,B,C,D">Set A, B, C, D</option></select></div>
          </div>
          <div style="display:flex; flex-wrap:wrap; gap:14px; align-items:center; width:100%; margin-top:6px;">
            <label class="check-wrap"><input type="checkbox" id="pgIncludeAns" /> Include Answer Key &amp; Solutions</label>
            <button class="btn btn-primary" onclick="generatePaper()">Generate Paper</button>
            <button class="btn btn-success" onclick="window.print()">Print / Save PDF</button>
          </div>
        </div>
        <div class="set-tabs" id="setTabs"></div>
        <div class="paper-sheet" id="paperSheet">
          <div class="watermark" id="wmText"></div>
          <div style="text-align:center; color:var(--muted); padding:40px 0;">Configure details above and click <b>Generate Paper</b>.</div>
        </div>
      </div>

      <!-- 5. LIVE EXAMS -->
      <div id="tab-live" class="section">
        <div class="toolbar">
          <div class="form-grid">
            <div><label class="mini">Exam Title</label><input id="leTitle" value="Live Practice Test" style="width:100%;" /></div>
            <div><label class="mini">Standard</label><select id="leStd" style="width:100%;"><option value="">Select</option></select></div>
            <div><label class="mini">Subject</label><select id="leSub" style="width:100%;"><option value="">Select</option></select></div>
            <div><label class="mini">Chapter</label><select id="leCh" style="width:100%;"><option value="">Select</option></select></div>
            <div><label class="mini">Topic</label><select id="leTopic" style="width:100%;"><option value="">Select</option></select></div>
            <div><label class="mini">Medium</label><select id="leLang" style="width:100%;"><option value="en">English</option><option value="gu">ગુજરાતી</option><option value="hi">हिन्दी</option></select></div>
            <div><label class="mini">Questions</label><input type="number" id="leCount" value="20" min="1" max="100" style="width:100%;" /></div>
            <div><label class="mini">Duration (Min)</label><input type="number" id="leDur" value="30" min="5" max="180" style="width:100%;" /></div>
            <div><label class="mini">Marks/Q</label><input type="number" id="leMarks" value="1" step="0.5" style="width:100%;" /></div>
            <div><label class="mini">Negative</label><input type="number" id="leNeg" value="0" step="0.25" style="width:100%;" /></div>
          </div>
          <button class="btn btn-primary" onclick="createLiveExam()">+ Create Live Exam</button>
        </div>
        <div class="card">
          <h3 class="card-title">Active Live Exams (Ready for Website &amp; Flutter App)</h3>
          <table><thead><tr><th>ID</th><th>Title</th><th>Lang</th><th>Qs</th><th>Duration</th><th>Marks</th><th>Created</th><th>Action</th></tr></thead><tbody id="liveExamsBody"></tbody></table>
        </div>
      </div>
    </div>
  </div>

  <!-- LEADERBOARD MODAL -->
  <div class="modal" id="lbModal">
    <div class="modal-box">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <h3 id="lbTitle" style="margin:0;">Exam Leaderboard</h3>
        <button class="btn btn-outline" onclick="lbModal.classList.remove('open')">Close</button>
      </div>
      <table><thead><tr><th>Rank</th><th>Student</th><th>Score</th><th>%</th><th>Correct / Wrong</th></tr></thead><tbody id="lbBody"></tbody></table>
    </div>
  </div>

  <!-- ADD / EDIT QUESTION MODAL -->
  <div class="modal" id="qModal">
    <div class="modal-box">
      <h3 id="modalTitle" style="margin-top:0;">Edit Question</h3>
      <input type="hidden" id="editId" />
      <div class="fg"><label>Question (Supports $LaTeX$ formulas)</label><textarea id="fQuestion" rows="3"></textarea></div>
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
        <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
        <button class="btn btn-primary" onclick="saveQuestion()">Save</button>
      </div>
    </div>
  </div>

  <script>
    let currentQuestions = [], generatedSetsData = {}, activeSet = 'A';
    document.getElementById('pgDate').valueAsDate = new Date();

    async function api(url, opts = {}) { return (await fetch(url, opts)).json(); }
    function esc(s) { return (s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
    function renderMath(el) { if (window.renderMathInElement) renderMathInElement(el, { delimiters: [{left:'$$',right:'$$',display:true},{left:'$',right:'$',display:false}], throwOnError: false }); }

    function switchTab(tab, btn) {
      document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
      document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
      document.getElementById('tab-' + tab).classList.add('active');
      btn.classList.add('active');
      const titles = { dash: 'Dashboard Overview', qb: 'Question Bank Management', pyq: 'Old Question Papers (PYQ)', pg: 'Paper Generator (PDF)', live: 'Live Exams Management' };
      document.getElementById('pageTitle').innerText = titles[tab];
      if (tab === 'dash') loadDashboard();
      if (tab === 'live') loadLiveExams();
    }

    async function loadDashboard() {
      const res = await api('/api/admin/dashboard');
      const s = res.stats;
      document.getElementById('dashStats').innerHTML = `
        <div class="stat-card"><div class="lbl">Question Bank</div><div class="val">${s.questions.toLocaleString()}</div></div>
        <div class="stat-card"><div class="lbl">Old Papers (PYQ)</div><div class="val">${(s.pyq_papers || 0).toLocaleString()} <span style="font-size:13px;color:var(--muted);font-weight:600;">(${(s.pyq_questions || 0).toLocaleString()} Qs)</span></div></div>
        <div class="stat-card"><div class="lbl">Standards / Subjects</div><div class="val">${s.standards} / ${s.subjects}</div></div>
        <div class="stat-card"><div class="lbl">Papers / Live Exams</div><div class="val">${s.papers} / ${s.live_exams || 0}</div></div>
      `;
      document.getElementById('recentPapersBody').innerHTML = res.recent_papers.map(p =>
        `<tr><td>${esc(p.title)}</td><td>${p.total_marks}</td><td>${p.sets_count}</td><td>${esc(p.exam_date)}</td></tr>`
      ).join('') || '<tr><td colspan="4">No papers generated yet.</td></tr>';
      document.getElementById('recentActivityBody').innerHTML = res.recent_activity.map(a =>
        `<tr><td><b>${esc(a.action)}</b></td><td>${esc(a.details)}</td><td>${a.created_at}</td></tr>`
      ).join('') || '<tr><td colspan="3">No activity yet.</td></tr>';
    }

    function bindCascade(prefix) {
      const std = document.getElementById(prefix + 'Std'), sub = document.getElementById(prefix + 'Sub'), ch = document.getElementById(prefix + 'Ch'), top = document.getElementById(prefix + 'Topic');
      std.onchange = async () => {
        sub.innerHTML = '<option value="">Select Subject</option>'; ch.innerHTML = '<option value="">Select Chapter</option>'; top.innerHTML = '<option value="">Select Topic</option>';
        if (std.value) (await api('/api/subjects?standard_id=' + std.value)).data.forEach(x => sub.add(new Option(x.name, x.id)));
      };
      sub.onchange = async () => {
        ch.innerHTML = '<option value="">Select Chapter</option>'; top.innerHTML = '<option value="">Select Topic</option>';
        if (sub.value) (await api('/api/chapters?subject_id=' + sub.value)).data.forEach(x => ch.add(new Option((x.chapter_number ? 'Ch ' + x.chapter_number + ': ' : '') + x.name, x.id)));
      };
      ch.onchange = async () => {
        top.innerHTML = '<option value="">Select Topic</option>';
        if (ch.value) (await api('/api/topics?chapter_id=' + ch.value)).data.forEach(x => top.add(new Option(`${x.name} (${x.collected_questions})`, x.id)));
      };
    }

    async function init() {
      const res = await api('/api/standards');
      ['qbStd', 'pgStd', 'leStd'].forEach(id => {
        const sel = document.getElementById(id);
        res.data.forEach(s => sel.add(new Option(s.name, s.id)));
      });
      bindCascade('qb'); bindCascade('pg'); bindCascade('le');

      // PYQ Cascade (for both PYQ Browser & Paper Generator)
      const pyqRes = await api('/api/pyq/exams');
      ['pyqExam', 'pgPyqExam'].forEach(id => {
        const sel = document.getElementById(id);
        pyqRes.data.forEach(e => sel.add(new Option(e.name, e.id)));
      });
      pyqExam.onchange = async () => {
        pyqYear.innerHTML = '<option value="">Select Year</option>'; pyqPaper.innerHTML = '<option value="">Select Subject Paper</option>';
        if (pyqExam.value) (await api('/api/pyq/years?exam_id=' + pyqExam.value)).data.forEach(x => pyqYear.add(new Option(x.year, x.id)));
      };
      pyqYear.onchange = async () => {
        pyqPaper.innerHTML = '<option value="">Select Subject Paper</option>';
        if (pyqYear.value) (await api('/api/pyq/papers?year_id=' + pyqYear.value)).data.forEach(x => pyqPaper.add(new Option(`${x.name} (${x.total_questions} Qs)`, x.id)));
      };
      pgPyqExam.onchange = async () => {
        pgPyqYear.innerHTML = '<option value="">Select Year</option>'; pgPyqPaper.innerHTML = '<option value="">Select Paper</option>';
        if (pgPyqExam.value) (await api('/api/pyq/years?exam_id=' + pgPyqExam.value)).data.forEach(x => pgPyqYear.add(new Option(x.year, x.id)));
      };
      pgPyqYear.onchange = async () => {
        pgPyqPaper.innerHTML = '<option value="">Select Paper</option>';
        if (pgPyqYear.value) (await api('/api/pyq/papers?year_id=' + pgPyqYear.value)).data.forEach(x => pgPyqPaper.add(new Option(`${x.name} (${x.total_questions} Qs)`, x.id)));
      };

      loadDashboard();
    }

    function renderQuestionCards(container, data, total, isCrud) {
      container.innerHTML = `<div style="margin-bottom:10px; font-size:13px; color:#475569;">Total Found: <b>${total}</b></div>`;
      data.forEach((q, idx) => {
        const card = document.createElement('div');
        card.className = 'card';
        card.innerHTML = `
          <div class="q-top">
            <span><b>#${q.id}</b> (Source: ${q.source_qid}) | Level: ${q.level || '-'}</span>
            ${isCrud ? `<div><button class="btn btn-edit" onclick="openEditModal(${idx})">Edit</button> <button class="btn btn-danger" onclick="deleteQuestion(${q.id})">Delete</button></div>` : ''}
          </div>
          <div class="q-text">${esc(q.question || '(Image-only question)')}</div>
          ${q.q_img ? `<img class="q-img" src="/${q.q_img}" />` : ''}
          <div class="opts">
            <div class="opt ${q.correct_answer === 'que_a' ? 'correct' : ''}">A) ${esc(q.opt_a)}</div>
            <div class="opt ${q.correct_answer === 'que_b' ? 'correct' : ''}">B) ${esc(q.opt_b)}</div>
            <div class="opt ${q.correct_answer === 'que_c' ? 'correct' : ''}">C) ${esc(q.opt_c)}</div>
            <div class="opt ${q.correct_answer === 'que_d' ? 'correct' : ''}">D) ${esc(q.opt_d)}</div>
          </div>
          ${q.solution ? `<div class="sol-box"><b>Solution:</b> ${esc(q.solution)}</div>` : ''}`;
        container.appendChild(card);
      });
      renderMath(container);
    }

    function renderPagination(elId, page, total, limit, fnName) {
      const totalPages = Math.max(1, Math.ceil(total / limit));
      const el = document.getElementById(elId);
      el.innerHTML = `
        <button class="btn btn-outline" ${page <= 1 ? 'disabled' : ''} onclick="${fnName}(${page - 1})">&larr; Previous</button>
        <span style="font-size:13px; font-weight:600; color:var(--muted);">Page ${page} of ${totalPages}</span>
        <button class="btn btn-outline" ${page >= totalPages ? 'disabled' : ''} onclick="${fnName}(${page + 1})">Next &rarr;</button>`;
    }

    async function loadQuestions(page = 1) {
      const topicId = document.getElementById('qbTopic').value;
      if (!topicId) return alert('Select a topic first');
      const res = await api(`/api/questions?topic_id=${topicId}&lang=${qbLang.value}&level=${qbLevel.value}&page=${page}&search=${encodeURIComponent(qbSearch.value.trim())}`);
      currentQuestions = res.data;
      renderQuestionCards(document.getElementById('qbList'), res.data, res.total, true);
      renderPagination('qbPagination', page, res.total, res.limit || 30, 'loadQuestions');
      window.scrollTo(0, 0);
    }

    async function loadPyqQuestions(page = 1) {
      const paperId = document.getElementById('pyqPaper').value;
      if (!paperId) return alert('Select a paper first');
      const res = await api(`/api/pyq/questions?paper_id=${paperId}&lang=${pyqLang.value}&page=${page}`);
      renderQuestionCards(document.getElementById('pyqList'), res.data, res.total, false);
      renderPagination('pyqPagination', page, res.total, res.limit || 50, 'loadPyqQuestions');
      window.scrollTo(0, 0);
    }

    function togglePgSource() {
      const isPyq = document.getElementById('pgSource').value === 'pyq';
      document.querySelectorAll('.pg-qb-field').forEach(el => el.style.display = isPyq ? 'none' : 'block');
      document.querySelectorAll('.pg-pyq-field').forEach(el => el.style.display = isPyq ? 'block' : 'none');
    }

    async function generatePaper() {
      const isPyq = document.getElementById('pgSource').value === 'pyq';
      const sets = document.getElementById('pgSets').value.split(',');
      let res;

      if (isPyq) {
        const paperId = document.getElementById('pgPyqPaper').value;
        if (!paperId) return alert('Select an Old Question Paper first');
        res = await api('/api/pyq/generate-paper', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({
            paper_id: paperId, count: parseInt(pgCount.value) || 20, lang: pgLang.value, sets,
            title: pgTitle.value.trim() || 'PYQ Practice Paper'
          })
        });
      } else {
        const topicId = document.getElementById('pgTopic').value;
        if (!topicId) return alert('Select a topic first');
        res = await api('/api/generate-paper', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({
            topic_ids: [topicId], count: parseInt(pgCount.value) || 20, lang: pgLang.value, sets,
            title: pgTitle.value.trim() || 'Question Paper', institute_name: pgSchool.value.trim(),
            standard_id: pgStd.value, subject_id: pgSub.value, duration: pgTime.value.trim(),
            exam_date: pgDate.value, watermark_text: pgWatermark.value.trim()
          })
        });
      }
      generatedSetsData = res.sets; activeSet = sets[0];
      renderSetTabs(sets); renderPaperSet(activeSet);
    }

    function renderSetTabs(sets) {
      document.getElementById('setTabs').innerHTML = sets.map(s =>
        `<button class="set-tab ${s === activeSet ? 'active' : ''}" onclick="activeSet='${s}'; renderSetTabs(['${sets.join("','")}']); renderPaperSet('${s}')">Set ${s}</button>`
      ).join('');
    }

    function renderPaperSet(setName) {
      const sections = generatedSetsData[setName] || [];
      const school = pgSchool.value.trim(), logo = pgLogo.value.trim(), title = pgTitle.value.trim();
      const timeTxt = pgTime.value.trim(), dateTxt = pgDate.value, includeAns = pgIncludeAns.checked;
      const stdText = pgStd.selectedOptions[0]?.text || '', subText = pgSub.selectedOptions[0]?.text || '';
      let totalMarks = 0; sections.forEach(s => totalMarks += s.questions.length * s.marks_per_q);
      const metaRight = [dateTxt ? `Date: ${esc(dateTxt)}` : '', timeTxt ? `Time: ${esc(timeTxt)}` : '', `Total Marks: ${totalMarks}`].filter(Boolean).join(' | ');

      let html = `<div class="paper-content"><div class="paper-header">
        ${logo ? `<img class="inst-logo" src="${esc(logo)}" />` : ''}
        ${school ? `<h2>${esc(school)}</h2>` : ''}
        <div style="font-size:14px; font-weight:600;">${title ? esc(title) + ' — ' : ''}Set ${esc(setName)}</div>
        <div class="paper-meta"><span>${esc(stdText)} | ${esc(subText)}</span><span>${metaRight}</span></div>
      </div><div class="questions-area">`;

      let qNum = 1, ansList = [];
      sections.forEach(sec => {
        html += `<div class="sec-heading">${esc(sec.name)} (${sec.questions.length} × ${sec.marks_per_q} = ${sec.questions.length * sec.marks_per_q} Marks)</div>`;
        sec.questions.forEach(q => {
          const ans = (q.correct_answer || '').replace('que_', '').toUpperCase();
          ansList.push(`<div style="margin-bottom:6px;"><b>Q.${qNum}: (${ans})</b> ${q.solution ? ' — ' + esc(q.solution) : ''}</div>`);
          html += `<div class="q-item"><div class="q-text" style="font-size:14px;">Q.${qNum}) ${esc(q.question)}</div>
            ${q.q_img ? `<img class="q-img" src="/${q.q_img}" />` : ''}
            <div class="opts"><div>(A) ${esc(q.opt_a)}</div><div>(B) ${esc(q.opt_b)}</div><div>(C) ${esc(q.opt_c)}</div><div>(D) ${esc(q.opt_d)}</div></div></div>`;
          qNum++;
        });
      });
      html += `</div>`;
      if (includeAns) html += `<div class="ans-key-box"><h3 style="margin-top:0;">Answer Key &amp; Solutions (Set ${esc(setName)})</h3><div style="font-size:13px;">${ansList.join('')}</div></div>`;
      html += `</div>`;

      const wm = pgWatermark.value.trim();
      const wmHtml = wm ? `<div class="watermark" id="wmText" style="display:block;">${esc(wm)}</div>` : '';
      const sheet = document.getElementById('paperSheet');
      sheet.innerHTML = wmHtml + html;
      renderMath(sheet);
    }

    async function createLiveExam() {
      if (!leTopic.value) return alert('Select a topic');
      await api('/api/exams', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
          title: leTitle.value, standard_id: leStd.value, subject_id: leSub.value,
          topic_ids: [leTopic.value], lang: leLang.value,
          total_questions: parseInt(leCount.value) || 20, duration_minutes: parseInt(leDur.value) || 30,
          marks_per_q: parseFloat(leMarks.value) || 1, negative_marks: parseFloat(leNeg.value) || 0
        })
      });
      loadLiveExams();
    }

    async function loadLiveExams() {
      const res = await api('/api/exams');
      document.getElementById('liveExamsBody').innerHTML = res.data.map(e =>
        `<tr><td>#${e.id}</td><td><b>${esc(e.title)}</b></td><td>${e.lang.toUpperCase()}</td><td>${e.total_questions}</td><td>${e.duration_minutes}m</td><td>+${e.marks_per_q} / -${e.negative_marks}</td><td>${e.created_at}</td><td><button class="btn btn-primary" onclick="viewLeaderboard(${e.id}, '${esc(e.title)}')">Leaderboard</button></td></tr>`
      ).join('') || '<tr><td colspan="8">No live exams yet.</td></tr>';
    }

    async function viewLeaderboard(examId, title) {
      lbTitle.innerText = 'Leaderboard: ' + title;
      const res = await api(`/api/exams/${examId}/leaderboard`);
      lbBody.innerHTML = res.data.map((r, i) =>
        `<tr><td><b>#${i + 1}</b></td><td>${esc(r.student_name)}</td><td><b>${r.score} / ${r.max_score}</b></td><td>${r.percentage}%</td><td>${r.correct_count} / ${r.wrong_count}</td></tr>`
      ).join('') || '<tr><td colspan="5">No student attempts submitted yet.</td></tr>';
      lbModal.classList.add('open');
    }

    function openAddModal() {
      if (!qbTopic.value) return alert('Select a topic first');
      modalTitle.innerText = 'Add New Question'; editId.value = '';
      ['fQuestion','fOptA','fOptB','fOptC','fOptD','fSol'].forEach(id => document.getElementById(id).value = '');
      qModal.classList.add('open');
    }
    function openEditModal(idx) {
      const q = currentQuestions[idx];
      modalTitle.innerText = 'Edit Question #' + q.id; editId.value = q.id;
      fQuestion.value = q.question || ''; fOptA.value = q.opt_a || ''; fOptB.value = q.opt_b || '';
      fOptC.value = q.opt_c || ''; fOptD.value = q.opt_d || ''; fAns.value = q.correct_answer || 'que_a';
      fLevel.value = q.level || '1'; fSol.value = q.solution || '';
      qModal.classList.add('open');
    }
    function closeModal() { qModal.classList.remove('open'); }
    async function saveQuestion() {
      const id = editId.value, lang = qbLang.value, topicId = qbTopic.value;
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
