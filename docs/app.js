'use strict';

const statuses = ['Pending Review', 'Assigned', 'In Progress', 'Resolved', 'Rejected'];
const priorities = ['Low', 'Medium', 'High', 'Critical'];
const teams = [
  'Drain Clearing Crew Alpha', 'Drainage Response Team Alpha',
];
const storageKey = 'drainwatch-ui-v1';
const content = document.querySelector('#content');
const navigation = document.querySelector('#navigation');
let selectedPhotos = [];
let user = null;
let notice = '';

function initialData() {
  const accounts = [
    {id: 1, name: 'Ayesha Rahman', email: 'resident@example.test', role: 'Resident'},
    {id: 2, name: 'Nusrat Karim', email: 'staff@example.test', role: 'Staff'},
    {id: 3, name: teams[0], email: 'responder@example.test', role: 'Responder'},
  ];
  teams.slice(1).forEach((name, i) => accounts.push({
    id: i + 4, name, email: 'responder' + (i + 2) + '@example.test', role: 'Responder',
  }));
  const categories = ['Waterlogged Road', 'Blocked Drain', 'Overflowing Drain', 'Drainage Damage']
    .map((name, i) => ({id: i + 1, name}));
  const reports = statuses.map((status, i) => ({
    id: i + 1, owner: 1, category: i % 4 + 1, address: ['Mirpur', 'Badda', 'Rampura', 'Uttara', 'Dhanmondi'][i] + ', Dhaka',
    description: ['Standing water is blocking access to the road.', 'Waste has blocked the roadside drain.',
      'Drain water is overflowing onto the pavement.', 'A damaged drain cover needs replacement.',
      'This is a duplicate of an earlier blocked-drain report.'][i],
    incidentAt: '2026-11-29T08:30', severity: i === 0 ? 'Medium' : 'High',
    status, priority: i === 0 || i === 4 ? '' : 'High', reviewedBy: i ? 2 : null,
    reviewedAt: i ? '2026-11-29 09:00' : '', photos: [],
    assignments: i > 0 && i < 4 ? [{team: 3, by: 2, at: '2026-11-29 09:00', ended: i === 3 ? '2026-11-29 11:00' : ''}] : [],
    history: [{by: 1, at: '2026-11-29 08:40', status: 'Pending Review', note: 'Report submitted.'},
      ...(i ? [{by: 2, at: '2026-11-29 09:00', status, note: i === 4 ? 'Duplicate report rejected.' : 'Reviewed and response coordinated.'}] : [])],
  }));
  return {accounts, categories, reports};
}

let data;
try {
  data = JSON.parse(localStorage.getItem(storageKey)) || initialData();
  const id = Number(sessionStorage.getItem(storageKey));
  user = data.accounts.find(account => account.id === id) || null;
} catch {
  data = initialData();
  notice = 'Browser storage is unavailable. Enable it to save demo changes.';
}
function save() {
  try {
    localStorage.setItem(storageKey, JSON.stringify(data));
  } catch {
    throw new Error('Browser storage is full or unavailable. Remove some photos and try again.');
  }
}
function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, char => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[char]));
}
const e = escapeHtml;
const accountName = id => data.accounts.find(account => account.id === id)?.name || 'Unknown account';
function demoAccounts() {
  return data.accounts.filter(account => account.role !== 'Responder'
    || ['responder@example.test', 'responder2@example.test'].includes(account.email));
}
const categoryName = id => data.categories.find(category => category.id === id)?.name || 'Uncategorized';
const now = () => new Date().toLocaleString('sv-SE', {timeZone: 'Asia/Dhaka'});
const nextId = rows => Math.max(0, ...rows.map(row => row.id)) + 1;
const badge = (text, kind = 'status') => '<span class="badge" data-' + kind + '="' + e(text) + '">' + e(text || 'Not set') + '</span>';
const optionList = (values, selected) => values.map(value => {
  const id = typeof value === 'object' ? value.id : value;
  const label = typeof value === 'object' ? value.name : value;
  return '<option value="' + e(id) + '"' + (String(selected) === String(id) ? ' selected' : '') + '>' + e(label) + '</option>';
}).join('');
function canEdit(report) {
  return user?.role === 'Resident' && report.owner === user.id && report.status === 'Pending Review' && !report.reviewedBy;
}
function canSee(report) {
  return user && (user.role === 'Staff' || report.owner === user.id
    || (user.role === 'Responder' && report.assignments.some(item => item.team === user.id)));
}
function history(report, note) {
  report.history.push({by: user.id, at: now(), status: report.status, note});
}
function go(route) {
  if (location.hash === '#' + route) render();
  else location.hash = route;
}
function shell() {
  navigation.innerHTML = '<a class="brand" href="#reports"><span class="brand-mark" aria-hidden="true">≈</span>DrainWatch BD</a>'
    + (user ? '<nav aria-label="Main navigation"><a href="#reports">' + (user.role === 'Staff' ? 'Authority dashboard' : 'Dashboard') + '</a>'
      + (user.role === 'Resident' ? '<a href="#new">Submit report</a>' : '')
      + (user.role === 'Staff' ? '<a href="#categories">Categories</a><a href="#employees">Employees</a>' : '')
      + '<span class="account">' + e(user.name) + ' <small>' + e(user.role === 'Staff' ? 'Authority' : user.role) + '</small></span>'
      + '<button type="button" data-action="logout">Log out</button></nav>' : '');
}
function loginPage(register = false) {
  return '<div class="auth-layout"><aside class="auth-intro"><p class="eyebrow">Community drainage reporting</p>'
    + '<p class="auth-title">From first report<br> to resolution.</p><p>Report drainage problems and follow the response in one place.</p></aside>'
    + '<section class="panel auth-form"><h1>' + (register ? 'Resident registration' : 'Log in') + '</h1>'
    + (register ? '' : '<p>Choose an account for the classroom demonstration.</p><p class="demo-help">Demo password <strong>DrainWatchDemo123</strong></p>')
    + '<form id="' + (register ? 'register' : 'login') + '" class="stack">'
    + (register ? '<label>Full name<input name="name" required maxlength="100"></label>' : '<label>Demo account<select name="account">' + demoAccounts().map(account =>
      '<option value="' + account.id + '">' + e((account.role === 'Staff' ? 'Authority · Employee ID ' + account.id : account.role) + ' · ' + account.name) + '</option>').join('') + '</select></label>')
    + (register ? '<label>Email<input name="email" type="email" required maxlength="254"></label>' : '')
    + '<label>Password<input name="password" type="password" required minlength="8" autocomplete="' + (register ? 'new-password' : 'current-password') + '"></label>'
    + '<button>' + (register ? 'Create account' : 'Log in') + '</button></form>'
    + '<p><a href="#' + (register ? 'login' : 'register') + '">' + (register ? 'Back to login' : 'Register as a resident') + '</a></p>'
    + '<button class="secondary" type="button" data-action="reset">Reset demo data</button></section></div>';
}
function dashboard(params) {
  const scoped = data.reports.filter(canSee);
  const q = (params.get('q') || '').toLowerCase();
  const rows = scoped.filter(report => (!params.get('status') || report.status === params.get('status'))
    && (!params.get('priority') || report.priority === params.get('priority'))
    && (!params.get('category') || report.category === Number(params.get('category')))
    && (String(report.id) === q || (report.address + ' ' + report.description).toLowerCase().includes(q)));
  return '<section class="dashboard-hero"><p class="eyebrow">Incident management</p><h1>'
    + (user.role === 'Staff' ? 'Authority dashboard' : user.role === 'Resident' ? 'My reports' : 'My assignments')
    + '</h1><p>' + (user.role === 'Staff' ? 'Review incidents and coordinate response teams.' : 'Follow each incident through to resolution.') + '</p>'
    + (user.role === 'Resident' ? '<a href="#new">Submit a report</a>' : '') + '</section>'
    + '<div class="counts">' + statuses.map(status => '<div class="panel stat" data-status="' + status + '"><strong>'
      + scoped.filter(report => report.status === status).length + '</strong>' + status + '</div>').join('') + '</div>'
    + '<form id="filters" class="panel filters"><label>Search<input name="q" placeholder="ID, address or description" value="' + e(params.get('q')) + '"></label>'
    + '<label>Status<select name="status"><option value="">All</option>' + optionList(statuses, params.get('status')) + '</select></label>'
    + '<label>Category<select name="category"><option value="">All</option>' + optionList(data.categories, params.get('category')) + '</select></label>'
    + '<label>Priority<select name="priority"><option value="">All</option>' + optionList(priorities, params.get('priority')) + '</select></label><button>Filter</button><a href="#reports">Clear</a></form>'
    + '<section class="panel"><div class="list-heading"><h2>Incident reports</h2><p>' + rows.length + ' matching reports</p></div><div class="table-wrap"><table>'
    + '<thead><tr><th>Report</th><th>Category</th><th>Address</th><th>Priority</th><th>Status</th></tr></thead><tbody>'
    + rows.slice().reverse().map(report => '<tr><td><a href="#detail?id=' + report.id + '">#' + report.id + '</a></td><td>' + e(categoryName(report.category)) + '</td><td>' + e(report.address)
      + '</td><td>' + badge(report.priority, 'priority') + '</td><td>' + badge(report.status) + '</td></tr>').join('')
    + (!rows.length ? '<tr><td colspan="5" class="empty">No reports match these filters.</td></tr>' : '') + '</tbody></table></div></section>';
}
function photoPicker(report) {
  selectedPhotos = (report?.photos || []).slice();
  return '<fieldset><legend>Incident photos (optional)</legend><p>Up to 5 JPEG or PNG photos, 2 MB each.</p>'
    + '<div id="photo-preview" class="photo-gallery"></div><label class="upload-button">+ Add photos'
    + '<input id="photo-input" type="file" accept="image/jpeg,image/png" multiple></label><p id="photo-count" aria-live="polite"></p></fieldset>';
}
function reportForm(report) {
  return '<section class="panel narrow"><h1>' + (report ? 'Edit report #' + report.id : 'Submit an incident') + '</h1>'
    + '<form id="report-form" data-id="' + (report?.id || '') + '" class="stack">'
    + '<label>Category<select name="category" required><option value="">Choose a category</option>' + optionList(data.categories, report?.category) + '</select></label>'
    + '<label>Address<input name="address" required maxlength="255" value="' + e(report?.address) + '"></label>'
    + '<label>Incident date and time (Bangladesh)<input type="datetime-local" name="incidentAt" required value="' + e(report?.incidentAt) + '"></label>'
    + '<label>Observed severity<select name="severity">' + optionList(['Low', 'Medium', 'High'], report?.severity) + '</select></label>'
    + '<label>Description<textarea name="description" required maxlength="4000">' + e(report?.description) + '</textarea></label>'
    + photoPicker(report) + '<div class="actions"><button>' + (report ? 'Save changes' : 'Submit report') + '</button><a href="#reports">Cancel</a></div></form></section>';
}
function detail(report) {
  const active = report.assignments.filter(item => !item.ended);
  const closed = ['Resolved', 'Rejected'].includes(report.status);
  const canProgress = !closed && active.length && (user.role === 'Staff' || active.some(item => item.team === user.id));
  return '<p><a href="#reports">← Back to reports</a></p><h1>Report #' + report.id + ' · ' + e(categoryName(report.category)) + '</h1>'
    + (canEdit(report) ? '<p class="actions"><a href="#edit?id=' + report.id + '">Edit report</a><a href="#delete?id=' + report.id + '">Delete report</a></p>' : '')
    + '<section class="panel"><p class="actions">' + badge(report.status) + ' <span>Severity <strong>' + e(report.severity) + '</strong></span> ' + badge(report.priority, 'priority') + '</p>'
    + '<p><strong>Address</strong> ' + e(report.address) + '</p><p class="description">' + e(report.description) + '</p>'
    + '<p>Incident at ' + e(report.incidentAt.replace('T', ' ')) + ' · Reported by ' + e(accountName(report.owner)) + '</p>'
    + (report.reviewedBy ? '<p>Last reviewed by ' + e(accountName(report.reviewedBy)) + ' (Employee ID ' + report.reviewedBy + ') at ' + e(report.reviewedAt) + '</p>' : '')
    + '<div class="photo-gallery">' + report.photos.map((photo, index) => '<button class="photo-open" data-photo="' + index + '" data-report="' + report.id + '"><img class="incident-image" src="' + e(photo) + '" alt="Incident photo ' + (index + 1) + '"></button>').join('') + '</div></section>'
    + (user.role === 'Staff' && !closed ? '<form id="review" data-id="' + report.id + '" class="panel stack"><h2>Review and assign</h2>'
      + '<label>Priority<select name="priority"><option value="">Choose a priority</option>' + optionList(priorities, report.priority) + '</select></label>'
      + '<fieldset><legend>Response teams and contractors</legend><div class="responder-roster">'
      + demoAccounts().filter(account => account.role === 'Responder').map(team => '<label class="checkbox"><input name="teams" type="checkbox" value="' + team.id + '"'
        + (active.some(item => item.team === team.id) ? ' checked' : '') + '> ' + e(team.name) + '</label>').join('')
      + '</div></fieldset><label>Note (required for rejection)<textarea name="note" maxlength="2000"></textarea></label><div class="actions">'
      + '<button name="action" value="review">Save review</button><button name="action" value="assign">Save assignments</button><button class="secondary" name="action" value="reject">Reject report</button></div></form>' : '')
    + (canProgress ? '<form id="progress" data-id="' + report.id + '" class="panel stack"><h2>Update incident status</h2><label>Progress or resolution note<textarea name="note" maxlength="2000"></textarea></label><div class="actions">'
      + (report.status === 'Assigned' ? '<button name="action" value="start">Mark in progress</button>' : '')
      + '<button name="action" value="note">Add progress note</button>'
      + (report.status === 'In Progress' ? '<button name="action" value="resolve">Mark resolved</button>' : '') + '</div></form>' : '')
    + '<section class="panel"><h2>Assignments</h2>' + (report.assignments.length ? '<ul>' + report.assignments.map(item =>
      '<li>' + e(accountName(item.team)) + ' · Assigned by ' + e(accountName(item.by)) + ' (Employee ID ' + item.by + ') · ' + e(item.ended ? 'Ended ' + item.ended : 'Active') + '</li>').join('') + '</ul>' : '<p>No assignments yet.</p>') + '</section>'
    + '<section class="panel"><h2>Report history</h2><div class="table-wrap"><table><thead><tr><th>Time</th><th>By</th><th>Status</th><th>Note</th></tr></thead><tbody>'
    + report.history.map(item => '<tr><td>' + e(item.at) + '</td><td>' + e(accountName(item.by)) + (data.accounts.find(account => account.id === item.by)?.role === 'Staff' ? '<br>Employee ID ' + item.by : '')
      + '</td><td>' + badge(item.status) + '</td><td>' + e(item.note) + '</td></tr>').join('') + '</tbody></table></div></section>';
}
function employees() {
  return '<h1>Authority employees</h1><section class="panel narrow"><h2>Create employee account</h2><form id="employee" class="stack">'
    + '<label>Full name<input name="name" required maxlength="100"></label><label>Email<input type="email" name="email" required></label>'
    + '<label>Demo password<input type="password" name="password" required minlength="8"></label><button>Create employee</button></form></section>'
    + '<section class="panel"><h2>Employee directory</h2><div class="table-wrap"><table><thead><tr><th>Employee ID</th><th>Name</th><th>Email</th></tr></thead><tbody>'
    + data.accounts.filter(account => account.role === 'Staff').map(account => '<tr><td>' + account.id + '</td><td>' + e(account.name) + '</td><td>' + e(account.email) + '</td></tr>').join('') + '</tbody></table></div></section>';
}
function categories() {
  return '<h1>Report categories</h1>' + [...data.categories, {id: '', name: ''}].map(category =>
    '<form class="panel stack category" data-id="' + category.id + '"><label>' + (category.id ? 'Category name' : 'New category') + '<input name="name" required maxlength="100" value="' + e(category.name)
    + '"></label><div class="actions"><button name="action" value="save">Save</button>' + (category.id ? '<button name="action" value="delete" class="secondary" formnovalidate>Delete if unused</button>' : '') + '</div></form>').join('');
}
function render() {
  const [route, query = ''] = location.hash.slice(1).split('?');
  const params = new URLSearchParams(query);
  shell();
  let html;
  if (!user) html = loginPage(route === 'register');
  else if (route === 'new' && user.role === 'Resident') html = reportForm();
  else if (route === 'employees' && user.role === 'Staff') html = employees();
  else if (route === 'categories' && user.role === 'Staff') html = categories();
  else if (['detail', 'edit', 'delete'].includes(route)) {
    const report = data.reports.find(item => item.id === Number(params.get('id')));
    if (!report || !canSee(report)) html = '<h1>Report unavailable</h1><a href="#reports">Back to dashboard</a>';
    else if (route === 'edit' && canEdit(report)) html = reportForm(report);
    else if (route === 'delete' && canEdit(report)) html = '<section class="panel narrow"><h1>Delete report #' + report.id
      + '?</h1><p>This removes your report and its photos from this browser.</p><form id="delete" data-id="' + report.id + '" class="actions"><button class="secondary">Delete report</button><a href="#detail?id=' + report.id + '">Cancel</a></form></section>';
    else html = detail(report);
  } else html = dashboard(params);
  content.innerHTML = (notice ? '<p class="panel" role="status">' + e(notice) + '</p>' : '') + '<p id="error" class="error" role="alert" hidden></p>' + html;
  notice = '';
  if (document.querySelector('#photo-preview')) drawPhotos();
}
function showError(error) {
  const target = document.querySelector('#error');
  target.hidden = false;
  target.textContent = error.message;
  target.scrollIntoView({block: 'center'});
}
function drawPhotos() {
  document.querySelector('#photo-preview').innerHTML = selectedPhotos.map((photo, i) =>
    '<div><img class="incident-image" alt="Selected photo ' + (i + 1) + '" src="' + e(photo) + '"><button type="button" class="secondary" data-remove="' + i + '">Remove photo ' + (i + 1) + '</button></div>').join('');
  document.querySelector('#photo-count').textContent = selectedPhotos.length + ' of 5 photos selected';
}
document.addEventListener('change', async event => {
  if (event.target.id !== 'photo-input') return;
  const button = document.querySelector('#report-form button:not([type="button"])');
  button.disabled = true;
  try {
    const files = [...event.target.files];
    if (files.length + selectedPhotos.length > 5) throw new Error('Select up to five photos in total.');
    const photos = [];
    for (const file of files) {
      if (!['image/jpeg', 'image/png'].includes(file.type) || file.size > 2 * 1024 * 1024) throw new Error('Choose JPEG or PNG photos up to 2 MB each.');
      const photo = await new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result);
        reader.onerror = () => reject(new Error('Unable to read the photo.'));
        reader.readAsDataURL(file);
      });
      photos.push(photo);
    }
    selectedPhotos.push(...photos);
    drawPhotos();
  } catch (error) { showError(error); }
  finally { event.target.value = ''; button.disabled = false; }
});
document.addEventListener('click', event => {
  const remove = event.target.closest('[data-remove]');
  if (remove) { selectedPhotos.splice(Number(remove.dataset.remove), 1); drawPhotos(); }
  const photo = event.target.closest('[data-photo]');
  if (photo) {
    const report = data.reports.find(item => item.id === Number(photo.dataset.report));
    const dialog = document.createElement('dialog');
    dialog.innerHTML = '<form method="dialog"><button>Close photo</button></form><img alt="Incident photo" src="' + e(report.photos[Number(photo.dataset.photo)]) + '">';
    document.body.append(dialog);
    dialog.addEventListener('close', () => dialog.remove());
    dialog.showModal();
  }
  const action = event.target.closest('[data-action]')?.dataset.action;
  if (action === 'logout') {
    user = null; sessionStorage.removeItem(storageKey); go('login');
  }
  if (action === 'reset' && confirm('Reset all classroom demo accounts and reports in this browser?')) {
    data = initialData(); save(); sessionStorage.removeItem(storageKey); user = null; go('login');
  }
});
document.addEventListener('submit', event => {
  if (event.target.method === 'dialog') return;
  event.preventDefault();
  const form = event.target;
  const values = new FormData(form);
  const value = name => String(values.get(name) || '').trim();
  const action = event.submitter?.value;
  const snapshot = JSON.stringify(data);
  try {
    if (form.id === 'login') {
      const account = data.accounts.find(item => item.id === Number(value('account')));
      if (!account || value('password') !== (account.password || 'DrainWatchDemo123')) throw new Error('Demo account or password is incorrect.');
      user = account; sessionStorage.setItem(storageKey, String(user.id)); go('reports'); return;
    }
    if (form.id === 'register' || form.id === 'employee') {
      if (form.id === 'employee' && user?.role !== 'Staff') throw new Error('Authority access required.');
      if (!value('name') || value('password').length < 8) throw new Error('Enter a name and a password of at least 8 characters.');
      if (data.accounts.some(account => account.email.toLowerCase() === value('email').toLowerCase())) throw new Error('That email is already registered.');
      const id = nextId(data.accounts);
      data.accounts.push({id, name: value('name'), email: value('email'), password: value('password'), role: form.id === 'employee' ? 'Staff' : 'Resident'});
      save(); notice = form.id === 'employee' ? 'Employee created with ID ' + id + '.' : 'Account created. Select your name to sign in.';
      go(form.id === 'employee' ? 'employees' : 'login'); return;
    }
    if (!user) throw new Error('Please log in.');
    if (form.id === 'filters') { go('reports?' + new URLSearchParams(values)); return; }
    if (form.classList.contains('category')) {
      if (user.role !== 'Staff') throw new Error('Authority access required.');
      const id = Number(form.dataset.id);
      if (action === 'delete') {
        if (data.reports.some(report => report.category === id)) throw new Error('This category is used by a report.');
        data.categories = data.categories.filter(category => category.id !== id);
      } else {
        if (!value('name')) throw new Error('Enter a category name.');
        if (data.categories.some(category => category.id !== id && category.name.toLowerCase() === value('name').toLowerCase())) throw new Error('That category already exists.');
        const category = data.categories.find(item => item.id === id);
        if (category) category.name = value('name');
        else data.categories.push({id: nextId(data.categories), name: value('name')});
      }
      save(); go('categories'); return;
    }
    let report = data.reports.find(item => item.id === Number(form.dataset.id));
    if (form.id === 'report-form') {
      if (user.role !== 'Resident' || (report && !canEdit(report))) throw new Error('This report has already been reviewed.');
      const fields = {category: Number(value('category')), address: value('address'), description: value('description'),
        incidentAt: value('incidentAt'), severity: value('severity'), photos: selectedPhotos.slice()};
      if (!data.categories.some(category => category.id === fields.category) || !fields.address || !fields.description) throw new Error('Complete all report fields.');
      if (report) { Object.assign(report, fields); history(report, 'Resident edited the report.'); }
      else {
        report = {...fields, id: nextId(data.reports), owner: user.id, status: 'Pending Review', reviewedBy: null, reviewedAt: '', priority: '', assignments: [], history: []};
        history(report, 'Report submitted.'); data.reports.push(report);
      }
    } else {
      if (!report || !canSee(report)) throw new Error('Report unavailable.');
      if (form.id === 'delete') {
        if (!canEdit(report)) throw new Error('This report has already been reviewed.');
        data.reports = data.reports.filter(item => item.id !== report.id);
        save(); notice = 'Report deleted.'; go('reports'); return;
      }
      if (['Resolved', 'Rejected'].includes(report.status)) throw new Error('This report is already closed.');
      if (form.id === 'review' && user.role === 'Staff') {
        if (action === 'reject') {
          if (!value('note')) throw new Error('Enter a rejection reason.');
          report.status = 'Rejected';
        } else {
          if (!priorities.includes(value('priority'))) throw new Error('Select a priority.');
          report.priority = value('priority');
          if (action === 'assign') {
            const ids = values.getAll('teams').map(Number);
            if (!ids.length) throw new Error('Select at least one response team.');
            report.assignments.filter(item => !item.ended && !ids.includes(item.team)).forEach(item => { item.ended = now(); });
            for (const team of ids) {
              if (!report.assignments.some(item => item.team === team && !item.ended)) report.assignments.push({team, by: user.id, at: now(), ended: ''});
            }
            if (report.status === 'Pending Review') report.status = 'Assigned';
          }
        }
        report.reviewedBy = user.id; report.reviewedAt = now();
        history(report, (action === 'assign' ? 'Response team assignments updated. ' : action === 'review' ? 'Priority set to ' + report.priority + '. ' : '') + value('note'));
      } else if (form.id === 'progress' && (user.role === 'Staff' || report.assignments.some(item => item.team === user.id && !item.ended))) {
        if (action === 'start' && report.status === 'Assigned') report.status = 'In Progress';
        else if (action === 'resolve' && report.status === 'In Progress' && value('note')) report.status = 'Resolved';
        else if (!(action === 'note' && value('note'))) throw new Error('Add a note and choose a valid status update.');
        history(report, value('note') || 'Work started.');
      } else throw new Error('This action is unavailable.');
      if (['Resolved', 'Rejected'].includes(report.status)) report.assignments.filter(item => !item.ended).forEach(item => { item.ended = now(); });
    }
    save(); go('detail?id=' + report.id);
  } catch (error) {
    data = JSON.parse(snapshot);
    showError(error);
  }
});
window.addEventListener('hashchange', render);
render();
