const STORE_KEY = 'mindlink.counselling.requests.v1';
const RECORDS_KEY = 'mindlink.records.v1';
const ROLE_KEY = 'mindlink.role.v1';
const STUDENT = { name: 'Ava Chen', id: 'STU-1042' };
const initialRequests = [
  { id: 'ML-2048', studentName: 'Ava Chen', studentId: 'STU-1042', topic: 'Managing study stress', priority: 'Follow-up', createdAt: '2026-10-28', status: 'Ongoing', counsellor: 'Maya Thompson', history: [{ status: 'Pending', date: '2026-10-28' }, { status: 'Scheduled', date: '2026-10-29' }, { status: 'Ongoing', date: '2026-10-31' }] },
  { id: 'ML-2041', studentName: 'Ava Chen', studentId: 'STU-1042', topic: 'Finding a better balance', priority: 'New', createdAt: '2026-10-25', status: 'Completed', counsellor: 'Maya Thompson', history: [{ status: 'Pending', date: '2026-10-25' }, { status: 'Scheduled', date: '2026-10-26' }, { status: 'Ongoing', date: '2026-10-29' }, { status: 'Completed', date: '2026-11-01' }] },
  { id: 'ML-2037', studentName: 'Jordan Lee', studentId: 'STU-1088', topic: 'Building confidence', priority: 'High', createdAt: '2026-10-24', status: 'Scheduled', counsellor: 'Sam Rivera', history: [{ status: 'Pending', date: '2026-10-24' }, { status: 'Scheduled', date: '2026-10-27' }] },
  { id: 'ML-2030', studentName: 'Priya Nair', studentId: 'STU-1126', topic: 'Support with homesickness', priority: 'New', createdAt: '2026-10-20', status: 'Pending', counsellor: 'Sam Rivera', history: [{ status: 'Pending', date: '2026-10-20' }] }
];
const initialRecords = [
  {
    id: 'REC-1003',
    requestId: 'ML-2048',
    studentName: 'Ava Chen',
    studentId: 'STU-1042',
    sessionDate: '2026-11-03',
    findings: 'Experiencing heightened exam-week anxiety and difficulty winding down in the evenings.',
    notes: 'Reviewed grounding techniques and started a structured weekly study-rest schedule. Student responded well to breaking assignments into 25-minute blocks.',
    followUp: 'Check in on sleep consistency and workload pacing next Tuesday.',
    status: 'Draft',
    referralPrepared: false,
    referralSummary: ''
  },
  {
    id: 'REC-1002',
    requestId: 'ML-2041',
    studentName: 'Ava Chen',
    studentId: 'STU-1042',
    sessionDate: '2026-11-01',
    findings: 'Overcommitted across coursework and part-time shifts, leading to fatigue and persistent worry.',
    notes: 'Completed time-audit exercise and identified two non-essential commitments to pause. Practised cognitive reframing for perfectionist thoughts.',
    followUp: 'Continue weekly reflection log; consider referral to academic skills advisor if workload stress persists.',
    status: 'Saved',
    referralPrepared: true,
    referralSummary: 'Student: Ava Chen (STU-1042)\nSessions: Nov 1, 2026\nKey concerns: Overcommitted across coursework and part-time shifts, leading to fatigue and persistent worry.\nActions taken: Completed time-audit exercise and identified two non-essential commitments to pause. Practised cognitive reframing for perfectionist thoughts.\nFollow-up: Continue weekly reflection log; consider referral to academic skills advisor if workload stress persists.'
  },
  {
    id: 'REC-1001',
    requestId: 'ML-2037',
    studentName: 'Jordan Lee',
    studentId: 'STU-1088',
    sessionDate: '2026-10-28',
    findings: 'Avoidance of seminar participation due to fear of negative peer evaluation.',
    notes: 'Explored gradual exposure goals starting with one prepared question per tutorial. Discussed strengths and recent positive feedback from lab partner.',
    followUp: 'Review tutorial participation experience at next scheduled session.',
    status: 'Saved',
    referralPrepared: false,
    referralSummary: ''
  }
];
const statuses = ['Pending', 'Scheduled', 'Ongoing', 'Completed', 'Cancelled'];
const responseCopy = { Pending: 'Your request is waiting for counsellor review. We’ll update you when there is progress.', Scheduled: 'Your session has been scheduled. Your counsellor will share any next steps with you.', Ongoing: 'Your counselling is in progress. You can check this page for updates at any time.', Completed: 'Your counselling has been completed. We hope the support was helpful.', Cancelled: 'This request has been cancelled. You can submit a new request whenever you are ready.' };
const icons = { Dashboard: '⌂', Learn: '◉', Wellbeing: '♡', Counselling: '✳', Notifications: '○', Workspace: '⌂', Requests: '▤', Records: '✎', Overview: '⌂', Users: '●', Content: '◇', Schedules: '◷', Reports: '▥' };
let requests = loadRequests();
let records = loadRecords();
let role = localStorage.getItem(ROLE_KEY) || 'Student';
let page = role === 'Student' ? 'Dashboard' : role === 'Counsellor' ? 'Workspace' : 'Overview';
let selectedId = null;
let filter = 'All';
let recordFilters = { studentId: 'All', fromDate: '', toDate: '', status: 'All' };
let editingRecordId = null;
let referralRecordId = null;
let confirmDeleteId = null;
let toastTimer;
const content = document.getElementById('content');

function loadRequests() { try { const saved = localStorage.getItem(STORE_KEY); return saved ? JSON.parse(saved) : structuredClone(initialRequests); } catch { return structuredClone(initialRequests); } }
function saveRequests() { localStorage.setItem(STORE_KEY, JSON.stringify(requests)); }
function loadRecords() { try { const saved = localStorage.getItem(RECORDS_KEY); return saved ? JSON.parse(saved) : structuredClone(initialRecords); } catch { return structuredClone(initialRecords); } }
function saveRecords() { try { localStorage.setItem(RECORDS_KEY, JSON.stringify(records)); } catch {} }
function esc(value) { return String(value).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); }
function prettyDate(date) { return new Date(`${date}T12:00:00`).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }); }
function shortDate(date) { return new Date(`${date}T12:00:00`).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }); }
function ownRequests() { return requests.filter(r => r.studentId === STUDENT.id); }
function statusClass(status) { return `status-${status.toLowerCase()}`; }
function badge(status) { return `<span class="status-badge ${statusClass(status)}">${esc(status)}</span>`; }
function priorityBadge(priority) { return `<span class="priority-badge priority-${priority.toLowerCase().replace(/\s+/g, '-')}">${esc(priority)}</span>`; }
function topicIcon(topic) { return /stress|balance/i.test(topic) ? '☼' : /confidence/i.test(topic) ? '◇' : '♡'; }
function navItems() { return role === 'Student' ? ['Dashboard', 'Learn', 'Wellbeing', 'Counselling', 'Notifications'] : role === 'Counsellor' ? ['Workspace', 'Requests', 'Records'] : ['Overview', 'Users', 'Content', 'Schedules', 'Reports']; }
function renderNav() {
  document.getElementById('main-nav').innerHTML = navItems().map(item => `<button type="button" class="nav-item ${page === item || (item === 'Counselling' && ['Request detail','Request support'].includes(page)) || (item === 'Records' && ['Record form','Referral summary'].includes(page)) ? 'active' : ''}" data-page="${item}"><span class="nav-icon" aria-hidden="true">${icons[item]}</span><span>${item}</span></button>`).join('');
  document.querySelectorAll('.nav-item').forEach(button => button.addEventListener('click', () => { page = button.dataset.page; selectedId = null; editingRecordId = null; referralRecordId = null; confirmDeleteId = null; render(); }));
}
function updateChrome() {
  const display = role === 'Counsellor' ? { name: 'Maya Thompson', account: 'Counsellor account', avatar: 'M' } : role === 'Admin' ? { name: 'Admin', account: 'Admin account', avatar: 'A' } : { name: STUDENT.name, account: 'Student account', avatar: 'A' };
  document.getElementById('portal-label').textContent = `${role} portal`;
  document.getElementById('page-crumb').textContent = page;
  document.getElementById('profile-name').textContent = display.name;
  document.getElementById('profile-role').textContent = display.account;
  document.getElementById('profile-avatar').textContent = display.avatar;
  renderNav();
}
function heading(title, subtitle, date = false) { return `<div class="page-heading"><div><div class="eyebrow">${role === 'Student' ? 'YOUR WELLBEING, YOUR PACE' : role === 'Admin' ? 'ADMINISTRATION OVERVIEW' : 'COUNSELLOR WORKSPACE'}</div><h1>${title}</h1><p>${subtitle}</p></div>${date ? `<div class="date-label">${new Date().toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' })}</div>` : ''}</div>`; }
function statCard(label, value, icon) { return `<div class="stat-card"><div class="stat-copy"><span>${label}</span><strong>${value}</strong></div><span class="stat-icon" aria-hidden="true">${icon}</span></div>`; }
function studentRow(r) { return `<div class="request-row"><span class="topic-icon" aria-hidden="true">${topicIcon(r.topic)}</span><div class="request-main"><strong>${esc(r.topic)}</strong><small>${esc(r.id)} · ${esc(r.counsellor)}</small></div><div class="row-right">${badge(r.status)}<span class="row-date">${shortDate(r.createdAt)}</span></div></div>`; }
function requestCard(r) { return `<article class="request-card"><span class="topic-icon" aria-hidden="true">${topicIcon(r.topic)}</span><div class="request-main"><strong>${esc(r.topic)}</strong><div class="request-meta"><small>${esc(r.id)} · Submitted ${shortDate(r.createdAt)}</small>${priorityBadge(r.priority)}</div></div><div class="request-card-actions">${badge(r.status)}<button class="open-button" type="button" data-open="${esc(r.id)}">View details&nbsp; →</button></div></article>`; }
function emptyState(title, message) { return `<div class="empty-state"><div class="empty-illustration" aria-hidden="true">✳</div><h3>${title}</h3><p>${message}</p></div>`; }
function renderDashboard() {
  const own = ownRequests(); const active = own.filter(r => !['Completed', 'Cancelled'].includes(r.status)); const completed = own.filter(r => r.status === 'Completed');
  return `${heading('Good morning, Ava', 'A calm space to check in on your support journey.', true)}<div class="stats-grid">${statCard('Active requests', active.length, '◷')}${statCard('Completed', completed.length, '✓')}${statCard('All requests', own.length, '▤')}</div><section class="section-card"><div class="section-title"><div><h2>Your recent requests</h2><p>Only you can see your counselling requests.</p></div><button class="text-link" type="button" data-go="Counselling">View all&nbsp; →</button></div>${own.length ? own.slice().sort((a,b) => b.createdAt.localeCompare(a.createdAt)).map(studentRow).join('') : emptyState('No requests yet', 'When you submit a counselling request, it will appear here.')}</section><section class="urgent-card"><span class="urgent-icon" aria-hidden="true">✧</span><div class="urgent-copy"><strong>Need urgent help?</strong><p>If you may be in immediate danger, contact your local emergency services.</p></div><a href="https://findahelpline.com/" target="_blank" rel="noreferrer">Find support&nbsp; ↗</a></section><p class="notice">MindLink is not an emergency service.</p>`;
}
function renderCounselling() {
  const own = ownRequests(); const active = own.filter(r => !['Completed', 'Cancelled'].includes(r.status)); const completed = own.filter(r => r.status === 'Completed');
  const filtered = own.filter(r => filter === 'All' || (filter === 'Active' && !['Completed','Cancelled'].includes(r.status)) || (filter === 'Completed' && r.status === 'Completed'));
  return `${heading('Your counselling requests', 'Track each request and see updates from your counsellor.')}<div class="request-hero"><div><h2>Request private support</h2><p>Choose a time that feels right. You can review everything before sending.</p></div><button type="button" class="primary-button" data-go="Request support">New request&nbsp; +</button></div><div class="stats-grid">${statCard('Active', active.length, '◷')}${statCard('Completed', completed.length, '✓')}${statCard('Total requests', own.length, '▤')}</div><div class="controls-row"><div class="filter-tabs" role="tablist" aria-label="Filter requests">${['All','Active','Completed'].map(f => `<button type="button" role="tab" aria-selected="${filter === f}" class="filter-tab ${filter === f ? 'active' : ''}" data-filter="${f}">${f}</button>`).join('')}</div></div><div class="list-grid">${filtered.length ? filtered.slice().sort((a,b) => b.createdAt.localeCompare(a.createdAt)).map(requestCard).join('') : emptyState(filter === 'All' ? 'No requests yet' : `No ${filter.toLowerCase()} requests`, filter === 'All' ? 'Your requests will show here when you submit them.' : `You don’t have any ${filter.toLowerCase()} requests right now.`)}</div>`;
}
function renderRequestSupport() {
  return `${heading('Counselling request', 'Complete the few steps below to request private support.')}<div class="stepper"><span class="current">1 <small>Concern</small></span><i></i><span>2 <small>Consent</small></span><i></i><span>3 <small>Schedule</small></span><i></i><span>4 <small>Review</small></span></div><div class="request-form-grid"><section class="detail-card"><h2 class="form-title">Choose an available time</h2><p class="form-subtitle">Your counsellor will confirm the session after reviewing your request.</p><label class="field-label">Counsellor<select><option>Maya · Student wellbeing</option><option>Sam · Student wellbeing</option></select></label><p class="field-label">Wednesday, 21 October 2026</p><div class="slot-grid">${['09:00','10:20','12:30','15:00'].map((slot,index) => `<button type="button" class="slot-button ${index === 1 ? 'selected' : ''}" data-slot="${slot}">${slot}</button>`).join('')}</div><button type="button" class="secondary-button">In person</button><button type="button" class="primary-button form-submit" data-submit-request>Continue</button></section><aside class="detail-card request-summary"><h2 class="form-title">Your request</h2><div class="summary-row"><span>Concern</span><strong>Academic pressure and anxiety</strong></div><div class="summary-row"><span>Consent</span><strong>Accepted</strong></div><div class="summary-row"><span>Scheduled</span><strong>21 October 2026, 10:20</strong></div><div class="summary-note">Private - only visible to your counsellor.</div></aside></div>`;
}
function renderLearn() {
  const cards = [
    ['ANXIETY', 'Understanding anxious thoughts', 'How small, safe steps can help you notice anxious thoughts without judgement.', '☼'],
    ['ACADEMIC STRESS', 'Planning during a difficult week', 'A practical way to break study pressure into smaller, more manageable actions.', '◇'],
    ['SLEEP', 'A practical sleep routine', 'Simple evening habits that support a calmer and more consistent night.', '♡']
  ];
  return `${heading('Mental health literacy', 'Find clear, practical information for your everyday wellbeing.')}<div class="learn-intro"><div><h2>Find clear, practical information</h2><p>Articles are educational and do not replace professional assessment.</p></div><div class="search-row"><input aria-label="Search articles" placeholder="Search articles, topics, or keywords" data-search-input><button class="primary-button" type="button" data-search>Search</button></div></div><div class="topic-pills"><span class="active">All topics</span><span>Anxiety</span><span>Sleep</span><span>Academic stress</span><span>Relationships</span></div><div class="learn-grid">${cards.map(([tag,title,copy,icon]) => `<article class="learn-card"><div class="learn-art">${icon}</div><small>${tag}</small><h3>${title}</h3><p>${copy}</p><button class="text-link" type="button" data-learn-title="${esc(title)}">Read article&nbsp; →</button></article>`).join('')}</div>`;
}
function renderWellbeing() {
  const choices = ['Not at all', 'Somewhat', 'More than half the days', 'Nearly every day'];
  return `${heading('Wellbeing check in', 'A short reflection to help you notice how you have been feeling.')}<div class="wellbeing-card"><div class="progress-meta"><span>A short reflection</span><span>1 of 5</span></div><div class="progress-track"><span style="width:20%"></span></div><div class="question-kicker">OVER THE PAST TWO WEEKS</div><h2>How often have you found it difficult to concentrate on study or daily activities?</h2><div class="choice-list">${choices.map((choice,index) => `<button type="button" class="choice-button ${index === 1 ? 'selected' : ''}" data-choice="${esc(choice)}"><span class="choice-dot"></span>${choice}</button>`).join('')}</div><div class="wellbeing-actions"><button type="button" class="secondary-button" data-go="Dashboard">Back</button><button type="button" class="primary-button" data-next-checkin>Continue</button></div></div>`;
}
function renderNotifications() {
  return `${heading('Notifications', 'Updates from your wellbeing and support journey.')}<div class="notification-list"><article class="notification-card unread"><span class="notification-icon">✳</span><div><strong>Your counselling request is ongoing</strong><p>Maya Thompson shared an update on your request ML-2048.</p><small>Today · 9:40 AM</small></div></article><article class="notification-card"><span class="notification-icon">✓</span><div><strong>Take a moment to check in</strong><p>Your weekly wellbeing reflection is ready whenever you are.</p><small>Yesterday</small></div></article></div>`;
}
function renderAdmin() {
  return `${heading('Administrative dashboard', 'Monitor content, accounts, and aggregate service activity.', true)}<div class="report-pill">Reporting period · October</div><div class="stats-grid admin-stats">${statCard('Registered students', '438', '♙')}${statCard('Counselling requests', '64', '▤')}${statCard('Sessions completed', '41', '✓')}</div><div class="admin-grid"><section class="detail-card chart-card"><h2 class="form-title">Weekly request activity</h2><p class="form-subtitle">Aggregate counts; no personal counselling notes are shown.</p><div class="bar-chart">${[6,12,10,19,16].map((v,i) => `<div class="bar-col"><span style="height:${v*5}px"></span><small>W${i+1}</small></div>`).join('')}</div></section><section class="detail-card"><h2 class="form-title">Content status</h2><div class="admin-list"><div>Published resources <b>24</b></div><div>Draft resources <b>5</b></div><div>Awaiting review <b>2</b></div></div><div class="policy-card"><strong>PRIVACY BOUNDARY</strong><p>Administration sees service data, not counselling notes.</p></div></section></div>`;
}
function renderCounsellor() {
  const active = requests.filter(r => !['Completed','Cancelled'].includes(r.status)); const completed = requests.filter(r => r.status === 'Completed');
  return `${heading('Welcome back, Maya', 'Here is the current picture of your counselling queue.', true)}<div class="stats-grid">${statCard('Active requests', active.length, '◷')}${statCard('Awaiting review', requests.filter(r => r.status === 'Pending').length, '○')}${statCard('Completed', completed.length, '✓')}</div><div class="section-title"><div><h2>Request queue</h2><p>Status changes are shared with the student immediately.</p></div></div><div class="queue-grid">${requests.slice().sort((a,b) => b.createdAt.localeCompare(a.createdAt)).map(r => `<article class="queue-card"><div class="student-info"><strong>${esc(r.studentName)}</strong><small>${esc(r.studentId)} · ${esc(r.id)}</small></div><div class="queue-topic">${esc(r.topic)}<br>${priorityBadge(r.priority)}</div><div>${badge(r.status)}</div><div class="queue-status"><label for="status-${esc(r.id)}">Update status</label><select id="status-${esc(r.id)}" data-status-id="${esc(r.id)}" aria-label="Update status for ${esc(r.studentName)} — ${esc(r.topic)}">${statuses.map(s => `<option ${r.status === s ? 'selected' : ''} value="${s}">${s}</option>`).join('')}</select></div></article>`).join('')}</div>`;
}
function renderQueue() { return renderCounsellor(); }
function uniqueStudents() {
  const seen = new Map();
  requests.forEach(r => { if (!seen.has(r.studentId)) seen.set(r.studentId, r.studentName); });
  records.forEach(r => { if (!seen.has(r.studentId)) seen.set(r.studentId, r.studentName); });
  return Array.from(seen.entries()).map(([studentId, studentName]) => ({ studentId, studentName })).sort((a, b) => a.studentName.localeCompare(b.studentName));
}
function filteredRecords() {
  return records
    .filter(r => recordFilters.studentId === 'All' || r.studentId === recordFilters.studentId)
    .filter(r => !recordFilters.fromDate || r.sessionDate >= recordFilters.fromDate)
    .filter(r => !recordFilters.toDate || r.sessionDate <= recordFilters.toDate)
    .filter(r => recordFilters.status === 'All' || r.status === recordFilters.status)
    .slice()
    .sort((a, b) => b.sessionDate.localeCompare(a.sessionDate) || b.id.localeCompare(a.id));
}
function renderRecordCard(r) {
  const rawPreview = (r.notes || r.findings || '').trim();
  const preview = rawPreview.length > 140 ? `${rawPreview.slice(0, 140)}…` : rawPreview;
  const isConfirming = confirmDeleteId === r.id;
  return `<article class="record-card">
    <div class="record-card-head">
      <div class="record-card-title">
        <strong>${esc(r.studentName)} · ${esc(r.studentId)}</strong>
        <small>${esc(r.requestId)} · ${prettyDate(r.sessionDate)}</small>
      </div>
      <div class="record-tags">
        <span class="status-badge ${r.status === 'Draft' ? 'tag-draft' : 'tag-saved'}">${esc(r.status)}</span>
        ${r.referralPrepared ? '<span class="priority-badge tag-referral">Referral prepared</span>' : ''}
      </div>
    </div>
    <p class="record-preview">${esc(preview || 'No session notes yet.')}</p>
    <div class="record-card-actions">
      <button type="button" class="secondary-button" data-edit-record="${esc(r.id)}">Edit</button>
      <button type="button" class="secondary-button" data-referral-record="${esc(r.id)}">Prepare referral summary</button>
      <button type="button" class="danger-button ${isConfirming ? 'confirming' : ''}" data-delete-record="${esc(r.id)}">${isConfirming ? 'Confirm delete?' : 'Delete'}</button>
    </div>
  </article>`;
}
function renderRecords() {
  if (role !== 'Counsellor') return renderPlaceholder();
  const list = filteredRecords();
  const drafts = records.filter(r => r.status === 'Draft').length;
  const referrals = records.filter(r => r.referralPrepared).length;
  const students = uniqueStudents();
  return `${heading('Counselling records', 'Document session notes, filter past records, and prepare referral summaries.')}
    <div class="privacy-banner" role="note"><span class="privacy-banner-icon" aria-hidden="true">🔒</span><span>Counselling records are confidential and visible only to authorised counsellors.</span></div>
    <div class="records-toolbar">
      <div class="section-title" style="margin:0"><div><h2>Session records</h2><p>Sorted by newest session date first.</p></div></div>
      <button type="button" class="primary-button" data-new-record>+ New record</button>
    </div>
    <div class="stats-grid">${statCard('Total records', records.length, '▤')}${statCard('Drafts', drafts, '✎')}${statCard('Referral prepared', referrals, '✓')}</div>
    <section class="filter-bar" aria-label="Filter counselling records">
      <div class="filter-field">
        <label for="filter-student">Student</label>
        <select id="filter-student">
          <option value="All">All students</option>
          ${students.map(s => `<option value="${esc(s.studentId)}" ${recordFilters.studentId === s.studentId ? 'selected' : ''}>${esc(s.studentName)} (${esc(s.studentId)})</option>`).join('')}
        </select>
      </div>
      <div class="filter-field">
        <label for="filter-from">From date</label>
        <input id="filter-from" type="date" value="${esc(recordFilters.fromDate)}">
      </div>
      <div class="filter-field">
        <label for="filter-to">To date</label>
        <input id="filter-to" type="date" value="${esc(recordFilters.toDate)}">
      </div>
      <div class="filter-field">
        <label for="filter-status">Status</label>
        <select id="filter-status">
          ${['All', 'Draft', 'Saved'].map(s => `<option value="${s}" ${recordFilters.status === s ? 'selected' : ''}>${s}</option>`).join('')}
        </select>
      </div>
      <button type="button" class="secondary-button" data-clear-filters>Clear filters</button>
    </section>
    <div class="records-grid">${list.length ? list.map(renderRecordCard).join('') : emptyState('No records match your filters', 'Try adjusting the student, date range, or status filters, or clear them to view all records.')}</div>`;
}
function renderRecordForm() {
  if (role !== 'Counsellor') return renderPlaceholder();
  const rec = editingRecordId ? records.find(r => r.id === editingRecordId) : null;
  const today = new Date().toISOString().slice(0, 10);
  const selectedReqId = rec ? rec.requestId : (requests[0]?.id || '');
  return `<button class="back-button" type="button" data-go="Records">←&nbsp; Back to records</button>
    ${heading(rec ? 'Edit counselling record' : 'New counselling record', rec ? `Editing ${esc(rec.id)} · ${esc(rec.studentName)} (${esc(rec.studentId)})` : 'Document assessment findings, session notes, and follow-up plans.')}
    <section class="record-form-card">
      <div class="record-form-grid">
        <div class="form-field">
          <label for="record-request">Counselling request</label>
          <select id="record-request" ${rec ? 'disabled' : ''}>
            ${requests.map(req => `<option value="${esc(req.id)}" ${selectedReqId === req.id ? 'selected' : ''}>${esc(req.id)} — ${esc(req.studentName)} (${esc(req.studentId)}) · ${esc(req.topic)}</option>`).join('')}
          </select>
        </div>
        <div class="form-field">
          <label for="record-date">Session date</label>
          <input id="record-date" type="date" value="${esc(rec ? rec.sessionDate : today)}">
        </div>
      </div>
      <div class="form-field">
        <label for="record-findings">Assessment findings</label>
        <textarea id="record-findings" placeholder="Key observations, presenting concerns, and assessment notes...">${esc(rec ? rec.findings : '')}</textarea>
      </div>
      <div class="form-field">
        <label for="record-notes">Session notes</label>
        <textarea id="record-notes" placeholder="Interventions discussed, student response, and session summary...">${esc(rec ? rec.notes : '')}</textarea>
      </div>
      <div class="form-field">
        <label for="record-followup">Follow-up plan (optional)</label>
        <textarea id="record-followup" placeholder="Next steps, recommended check-ins, or homework...">${esc(rec ? rec.followUp : '')}</textarea>
      </div>
      <div class="form-actions">
        <button type="button" class="primary-button" data-save-record="Saved">Save record</button>
        <button type="button" class="secondary-button" data-save-record="Draft">Save draft</button>
        <button type="button" class="secondary-button" data-go="Records">Cancel</button>
      </div>
    </section>`;
}
function buildReferralTemplate(rec) {
  const savedForStudent = records
    .filter(r => r.studentId === rec.studentId && r.status === 'Saved')
    .sort((a, b) => a.sessionDate.localeCompare(b.sessionDate));
  const source = savedForStudent.length ? savedForStudent : [rec];
  const sessionsText = source.length === 1
    ? prettyDate(source[0].sessionDate)
    : `${prettyDate(source[0].sessionDate)} – ${prettyDate(source[source.length - 1].sessionDate)} (${source.length} sessions)`;
  const concerns = source.map(r => r.findings.trim()).filter(Boolean).join(' ') || 'Not recorded';
  const actions = source.map(r => r.notes.trim()).filter(Boolean).join(' ') || 'Not recorded';
  const followUp = source.map(r => r.followUp.trim()).filter(Boolean).join(' ') || 'None specified';
  return `Student: ${rec.studentName} (${rec.studentId})\nSessions: ${sessionsText}\nKey concerns: ${concerns}\nActions taken: ${actions}\nFollow-up: ${followUp}`;
}
function renderReferralSummary() {
  if (role !== 'Counsellor') return renderPlaceholder();
  const rec = records.find(r => r.id === referralRecordId);
  if (!rec) { page = 'Records'; return renderRecords(); }
  const summaryText = rec.referralSummary && rec.referralSummary.trim() ? rec.referralSummary : buildReferralTemplate(rec);
  return `<button class="back-button" type="button" data-go="Records">←&nbsp; Back to records</button>
    ${heading('Prepare referral summary', `Concise summary for ${esc(rec.studentName)} (${esc(rec.studentId)}) · ${esc(rec.requestId)}`)}
    <section class="referral-card">
      <div class="form-field">
        <label for="referral-summary-text">Referral summary</label>
        <textarea id="referral-summary-text" class="referral-textarea">${esc(summaryText)}</textarea>
      </div>
      <div class="referral-actions">
        <button type="button" class="primary-button" data-save-referral>Save and mark referral prepared</button>
        <button type="button" class="secondary-button" data-copy-referral>Copy summary</button>
        <button type="button" class="secondary-button" data-go="Records">Back to records</button>
      </div>
    </section>`;
}
function renderPlaceholder() { return `${heading(page, 'This area will be available in a future MindLink update.')}<div class="empty-state"><div class="empty-illustration" aria-hidden="true">✳</div><h3>Coming soon</h3><p>For now, you can check your counselling requests and status updates.</p><button class="primary-button" type="button" data-go="${role === 'Student' ? 'Counselling' : 'Requests'}" style="margin-top:14px">${role === 'Student' ? 'View my requests' : 'Open request queue'}</button></div>`; }
function renderDetail() {
  const r = requests.find(item => item.id === selectedId && (role === 'Counsellor' || item.studentId === STUDENT.id));
  if (!r) { selectedId = null; page = role === 'Student' ? 'Counselling' : 'Requests'; return ''; }
  const stepIndex = ['Pending','Scheduled','Ongoing','Completed'].indexOf(r.status);
  const timeline = r.status === 'Cancelled' ? ['Pending','Scheduled','Ongoing','Completed'].map((s,i) => `<div class="timeline-step ${i === 0 ? 'done' : ''} ${i === 0 ? 'cancelled-step' : ''}"><div class="timeline-dot"></div>${s === 'Pending' ? 'Submitted' : s}</div>`).join('') : ['Pending','Scheduled','Ongoing','Completed'].map((s,i) => `<div class="timeline-step ${i < stepIndex ? 'done' : ''} ${i === stepIndex ? 'current' : ''}"><div class="timeline-dot"></div>${s === 'Pending' ? 'Submitted' : s}</div>`).join('');
  const cancelButton = role === 'Student' && r.status === 'Pending' ? `<button type="button" class="danger-button" data-cancel="${esc(r.id)}">Cancel request</button>` : '';
  return `<button class="back-button" type="button" data-go="${role === 'Student' ? 'Counselling' : 'Requests'}">←&nbsp; Back to ${role === 'Student' ? 'my requests' : 'request queue'}</button>${heading('Request details', `${esc(r.id)} · Submitted ${prettyDate(r.createdAt)}`)}<div class="detail-layout"><section class="detail-card"><div class="detail-status-top"><div><h2 class="detail-topic">${esc(r.topic)}</h2><p class="detail-sub">Counselling request · ${esc(r.id)}</p></div>${badge(r.status)}</div><div class="response-box"><span class="response-icon" aria-hidden="true">✳</span><div><strong>What happens next</strong><p>${responseCopy[r.status]}</p></div></div><div class="section-title"><div><h2>Progress</h2><p>Your request journey so far</p></div></div><div class="timeline" aria-label="Request progress: ${esc(r.status)}">${timeline}</div><h3 class="small-heading">Status history</h3><ul class="history-list">${r.history.slice().reverse().map(h => `<li><span>${badge(h.status)}</span><time class="history-date" datetime="${esc(h.date)}">${prettyDate(h.date)}</time></li>`).join('')}</ul><div class="detail-actions">${cancelButton}</div></section><aside class="detail-side"><section class="detail-card"><div class="side-row"><div class="side-label">Current status</div><div class="side-value">${esc(r.status)}</div></div><div class="side-row"><div class="side-label">Priority</div><div>${priorityBadge(r.priority)}</div></div><div class="side-row"><div class="side-label">Counsellor</div><div class="side-value">${esc(r.counsellor)}</div></div></section><section class="detail-card"><div class="side-label">A gentle reminder</div><div class="side-value" style="font-weight:500;line-height:1.6">Your wellbeing is personal. Take things one step at a time.</div></section></aside></div>`;
}
function render() {
  updateChrome();
  if (page === 'Request detail') { content.innerHTML = renderDetail(); if (!selectedId) return render(); }
  else if (role === 'Student' && page === 'Dashboard') content.innerHTML = renderDashboard();
  else if (role === 'Student' && page === 'Counselling') content.innerHTML = renderCounselling();
  else if (role === 'Student' && page === 'Request support') content.innerHTML = renderRequestSupport();
  else if (role === 'Student' && page === 'Learn') content.innerHTML = renderLearn();
  else if (role === 'Student' && page === 'Wellbeing') content.innerHTML = renderWellbeing();
  else if (role === 'Student' && page === 'Notifications') content.innerHTML = renderNotifications();
  else if (role === 'Counsellor' && page === 'Requests') content.innerHTML = renderQueue();
  else if (role === 'Counsellor' && page === 'Workspace') content.innerHTML = renderCounsellor();
  else if (role === 'Counsellor' && page === 'Records') content.innerHTML = renderRecords();
  else if (role === 'Counsellor' && page === 'Record form') content.innerHTML = renderRecordForm();
  else if (role === 'Counsellor' && page === 'Referral summary') content.innerHTML = renderReferralSummary();
  else if (role === 'Admin' && page === 'Overview') content.innerHTML = renderAdmin();
  else content.innerHTML = renderPlaceholder();
  bindContent();
}
function bindContent() {
  content.querySelectorAll('[data-go]').forEach(el => el.addEventListener('click', () => { page = el.dataset.go; selectedId = null; editingRecordId = null; referralRecordId = null; confirmDeleteId = null; render(); }));
  content.querySelectorAll('[data-filter]').forEach(el => el.addEventListener('click', () => { filter = el.dataset.filter; render(); }));
  content.querySelectorAll('[data-open]').forEach(el => el.addEventListener('click', () => { selectedId = el.dataset.open; page = 'Request detail'; render(); content.focus(); }));
  content.querySelectorAll('[data-status-id]').forEach(select => select.addEventListener('change', () => updateStatus(select.dataset.statusId, select.value)));
  content.querySelectorAll('[data-cancel]').forEach(button => button.addEventListener('click', () => updateStatus(button.dataset.cancel, 'Cancelled')));
  content.querySelectorAll('[data-choice]').forEach(button => button.addEventListener('click', () => { content.querySelectorAll('[data-choice]').forEach(item => item.classList.remove('selected')); button.classList.add('selected'); }));
  content.querySelectorAll('[data-slot]').forEach(button => button.addEventListener('click', () => { content.querySelectorAll('[data-slot]').forEach(item => item.classList.remove('selected')); button.classList.add('selected'); }));
  content.querySelectorAll('[data-submit-request]').forEach(button => button.addEventListener('click', () => { showToast('Your counselling request is ready for review.'); page = 'Counselling'; render(); }));
  content.querySelectorAll('[data-next-checkin]').forEach(button => button.addEventListener('click', () => { showToast('Your reflection has been saved.'); page = 'Dashboard'; render(); }));
  content.querySelectorAll('[data-learn-title]').forEach(button => button.addEventListener('click', () => showToast(`${button.dataset.learnTitle} opened.`)));
  content.querySelectorAll('[data-search]').forEach(button => button.addEventListener('click', () => showToast('Showing the most relevant articles.')));
  content.querySelectorAll('[data-new-record]').forEach(button => button.addEventListener('click', () => { editingRecordId = null; confirmDeleteId = null; page = 'Record form'; render(); content.focus(); }));
  content.querySelectorAll('[data-edit-record]').forEach(button => button.addEventListener('click', () => { editingRecordId = button.dataset.editRecord; confirmDeleteId = null; page = 'Record form'; render(); content.focus(); }));
  content.querySelectorAll('[data-referral-record]').forEach(button => button.addEventListener('click', () => { referralRecordId = button.dataset.referralRecord; confirmDeleteId = null; page = 'Referral summary'; render(); content.focus(); }));
  content.querySelectorAll('[data-delete-record]').forEach(button => button.addEventListener('click', () => deleteRecord(button.dataset.deleteRecord)));
  content.querySelectorAll('[data-save-record]').forEach(button => button.addEventListener('click', () => saveRecordFromForm(button.dataset.saveRecord)));
  content.querySelectorAll('[data-save-referral]').forEach(button => button.addEventListener('click', saveReferralSummary));
  content.querySelectorAll('[data-copy-referral]').forEach(button => button.addEventListener('click', copyReferralSummary));
  content.querySelectorAll('[data-clear-filters]').forEach(button => button.addEventListener('click', () => { recordFilters = { studentId: 'All', fromDate: '', toDate: '', status: 'All' }; confirmDeleteId = null; render(); }));
  const filterStudent = document.getElementById('filter-student');
  const filterFrom = document.getElementById('filter-from');
  const filterTo = document.getElementById('filter-to');
  const filterStatus = document.getElementById('filter-status');
  if (filterStudent) filterStudent.addEventListener('change', () => { recordFilters.studentId = filterStudent.value; confirmDeleteId = null; render(); });
  if (filterFrom) filterFrom.addEventListener('change', () => { recordFilters.fromDate = filterFrom.value; confirmDeleteId = null; render(); });
  if (filterTo) filterTo.addEventListener('change', () => { recordFilters.toDate = filterTo.value; confirmDeleteId = null; render(); });
  if (filterStatus) filterStatus.addEventListener('change', () => { recordFilters.status = filterStatus.value; confirmDeleteId = null; render(); });
}
function saveRecordFromForm(targetStatus) {
  if (role !== 'Counsellor') return;
  const requestSelect = document.getElementById('record-request');
  const dateInput = document.getElementById('record-date');
  const findingsInput = document.getElementById('record-findings');
  const notesInput = document.getElementById('record-notes');
  const followUpInput = document.getElementById('record-followup');
  if (!requestSelect || !dateInput || !findingsInput || !notesInput || !followUpInput) return;
  const findings = findingsInput.value;
  const notes = notesInput.value;
  const followUp = followUpInput.value;
  const sessionDate = dateInput.value || new Date().toISOString().slice(0, 10);
  if (targetStatus === 'Saved' && !notes.trim()) {
    showToast('Session notes are required to save a record.');
    notesInput.focus();
    return;
  }
  if (targetStatus === 'Draft' && !notes.trim() && !findings.trim()) {
    showToast('Add some notes before saving a draft.');
    notesInput.focus();
    return;
  }
  if (editingRecordId) {
    const rec = records.find(r => r.id === editingRecordId);
    if (!rec) return;
    rec.sessionDate = sessionDate;
    rec.findings = findings;
    rec.notes = notes;
    rec.followUp = followUp;
    rec.status = targetStatus;
  } else {
    const req = requests.find(r => r.id === requestSelect.value);
    if (!req) return;
    const maxNum = records.reduce((max, r) => Math.max(max, Number(String(r.id).replace(/\D/g, '')) || 1000), 1000);
    records.push({
      id: `REC-${maxNum + 1}`,
      requestId: req.id,
      studentName: req.studentName,
      studentId: req.studentId,
      sessionDate,
      findings,
      notes,
      followUp,
      status: targetStatus,
      referralPrepared: false,
      referralSummary: ''
    });
  }
  saveRecords();
  editingRecordId = null;
  page = 'Records';
  render();
  showToast(targetStatus === 'Saved' ? 'Record saved.' : 'Draft saved.');
}
function deleteRecord(id) {
  if (role !== 'Counsellor') return;
  if (confirmDeleteId !== id) {
    confirmDeleteId = id;
    render();
    return;
  }
  records = records.filter(r => r.id !== id);
  confirmDeleteId = null;
  saveRecords();
  render();
  showToast('Record deleted.');
}
function saveReferralSummary() {
  if (role !== 'Counsellor') return;
  const rec = records.find(r => r.id === referralRecordId);
  const textarea = document.getElementById('referral-summary-text');
  if (!rec || !textarea) return;
  rec.referralSummary = textarea.value;
  rec.referralPrepared = true;
  saveRecords();
  showToast('Referral summary saved and marked as prepared.');
}
function copyReferralSummary() {
  const textarea = document.getElementById('referral-summary-text');
  if (!textarea) return;
  const text = textarea.value;
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(text).then(
      () => showToast('Referral summary copied to clipboard.'),
      () => fallbackCopy(textarea)
    );
  } else {
    fallbackCopy(textarea);
  }
}
function fallbackCopy(textarea) {
  textarea.focus();
  textarea.select();
  try {
    document.execCommand('copy');
    showToast('Referral summary copied to clipboard.');
  } catch {
    showToast('Summary selected — press Ctrl+C to copy.');
  }
}
// Students can cancel only while Pending. Counsellors may cancel any state; other updates follow the forward lifecycle.
function updateStatus(id, next) {
  const item = requests.find(r => r.id === id); if (!item || !statuses.includes(next)) return;
  if (role === 'Student' && (item.studentId !== STUDENT.id || item.status !== 'Pending' || next !== 'Cancelled')) { showToast('Only your pending requests can be cancelled.'); render(); return; }
  if (role === 'Counsellor' && next !== 'Cancelled') {
    const order = ['Pending', 'Scheduled', 'Ongoing', 'Completed'];
    if (order.indexOf(next) !== order.indexOf(item.status) + 1) { showToast('Choose the next status in the request lifecycle.'); render(); return; }
  }
  if (item.status === next) return;
  item.status = next; item.history.push({ status: next, date: new Date().toISOString().slice(0,10) }); saveRequests(); render(); showToast(`Status updated to ${next}.`);
}
function showToast(message) { const toast = document.getElementById('toast'); toast.textContent = message; toast.classList.add('show'); clearTimeout(toastTimer); toastTimer = setTimeout(() => toast.classList.remove('show'), 2600); }
function switchRole() { role = role === 'Student' ? 'Counsellor' : role === 'Counsellor' ? 'Admin' : 'Student'; localStorage.setItem(ROLE_KEY, role); page = role === 'Student' ? 'Dashboard' : role === 'Counsellor' ? 'Workspace' : 'Overview'; selectedId = null; editingRecordId = null; referralRecordId = null; confirmDeleteId = null; render(); }
document.getElementById('role-switch').addEventListener('click', switchRole);
document.getElementById('mobile-role-switch').addEventListener('click', switchRole);
document.getElementById('theme-toggle').addEventListener('click', () => { const dark = document.body.classList.toggle('theme-dark'); localStorage.setItem('mindlink.theme.v1', dark ? 'dark' : 'light'); document.getElementById('theme-icon').textContent = dark ? '☀' : '☾'; });
if (localStorage.getItem('mindlink.theme.v1') === 'dark') { document.body.classList.add('theme-dark'); document.getElementById('theme-icon').textContent = '☀'; }
render();
