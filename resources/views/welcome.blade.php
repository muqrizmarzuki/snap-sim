<html>
<head>
    <meta charset="UTF-8" />
    <link rel="preconnect" href="https://fonts.gstatic.com/" crossorigin="" />
    <link rel="stylesheet" as="style" onload="this.rel='stylesheet'"
        href="https://fonts.googleapis.com/css2?display=swap&family=Noto+Sans:wght@400;500;700;900&family=Space+Grotesk:wght@400;500;700" />
    <title>SNAP API Simulator</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <style>
        body { font-family: "Space Grotesk", "Noto Sans", sans-serif; }
        .sidebar-item { transition: background 0.15s; }
        .sidebar-item:hover { background: #29382f; }
        .sidebar-item.active { background: #1e6d3f; }
        .tab-btn.active { border-bottom: 3px solid white; color: white; }
        .tab-btn { border-bottom: 3px solid transparent; color: #9db8a9; }
        pre { white-space: pre-wrap; word-break: break-all; }
        .modal-backdrop { background: rgba(0,0,0,0.7); }
    </style>
</head>
<body class="bg-[#111814] text-white min-h-screen">

<!-- HEADER -->
<div class="flex items-center justify-between px-6 py-3 border-b border-[#3c5345]">
    <h1 class="text-lg font-bold tracking-wide">SNAP API Simulator</h1>
    <div class="flex items-center gap-3">
        <span class="text-[#9db8a9] text-sm">Merchant:</span>
        <select id="merchant-select" class="bg-[#29382f] text-white border-none rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]">
            <option value="">-- Select Profile --</option>
        </select>
        <button onclick="openProfileModal(null)" class="px-3 py-2 bg-[#29382f] hover:bg-[#3c5345] rounded-lg text-sm">+ New</button>
        <button onclick="editCurrentProfile()" class="px-3 py-2 bg-[#29382f] hover:bg-[#3c5345] rounded-lg text-sm">Edit</button>
        <button onclick="deleteCurrentProfile()" class="px-3 py-2 bg-red-900 hover:bg-red-800 rounded-lg text-sm">Delete</button>
    </div>
</div>

<!-- MAIN LAYOUT -->
<div class="flex h-[calc(100vh-57px)]">

    <!-- SIDEBAR -->
    <div class="w-72 flex-shrink-0 border-r border-[#3c5345] overflow-y-auto bg-[#0d1410]">
        <div id="collections-tree" class="p-3"></div>
        <div class="border-t border-[#3c5345] p-3">
            <p class="text-[#9db8a9] text-xs font-semibold uppercase tracking-wider mb-2">Saved Requests</p>
            <div id="saved-list"></div>
            <button onclick="saveCurrentRequest()" class="mt-2 w-full px-3 py-2 bg-[#29382f] hover:bg-[#14b758] hover:text-[#111814] rounded-lg text-sm transition-colors">
                + Save Current Request
            </button>
        </div>
    </div>

    <!-- MAIN PANEL -->
    <div class="flex-1 flex flex-col overflow-hidden">

        <!-- URL BAR -->
        <div class="flex items-center gap-3 px-6 py-3 border-b border-[#3c5345]">
            <span class="bg-[#14b758] text-[#111814] font-bold text-xs px-2 py-1 rounded">POST</span>
            <input id="request-url" type="text" placeholder="Enter request URL"
                class="flex-1 bg-[#29382f] text-white placeholder:text-[#9db8a9] rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
            <button onclick="sendRequest()" id="send-btn"
                class="px-5 py-2 bg-[#14b758] text-[#111814] font-bold text-sm rounded-lg hover:bg-[#10a04c] transition-colors">
                Send
            </button>
        </div>

        <!-- SIGNATURE TYPE ROW -->
        <div class="flex items-center gap-6 px-6 py-2 border-b border-[#3c5345] bg-[#0d1410]">
            <span class="text-[#9db8a9] text-xs font-semibold uppercase tracking-wider">Signature:</span>
            <label class="flex items-center gap-2 cursor-pointer text-sm">
                <input type="radio" name="sig-type" value="asymmetric" id="sig-asymmetric" class="accent-[#14b758]" />
                Asymmetric (RSA)
            </label>
            <label class="flex items-center gap-2 cursor-pointer text-sm">
                <input type="radio" name="sig-type" value="symmetric" id="sig-symmetric" class="accent-[#14b758]" checked />
                Symmetric (HMAC)
            </label>
            <div id="access-token-row" class="flex items-center gap-2 flex-1">
                <span class="text-[#9db8a9] text-xs">Access Token:</span>
                <input id="access-token-input" type="text" placeholder="Bearer token for symmetric signing"
                    class="flex-1 bg-[#29382f] text-white placeholder:text-[#9db8a9] rounded px-3 py-1 text-xs focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
            </div>
        </div>

        <!-- TABS -->
        <div class="flex border-b border-[#3c5345] px-6">
            <button class="tab-btn active px-4 py-3 text-sm font-medium" onclick="switchTab('body', this)">Body</button>
            <button class="tab-btn px-4 py-3 text-sm font-medium" onclick="switchTab('preview', this)">Preview</button>
            <button class="tab-btn px-4 py-3 text-sm font-medium" onclick="switchTab('response', this)">Response</button>
        </div>

        <!-- TAB PANELS -->
        <div class="flex-1 overflow-y-auto px-6 py-4">

            <!-- BODY TAB -->
            <div id="tab-body">
                <!-- form-fields mode (hardcoded endpoints) -->
                <div id="body-form-mode">
                    <div id="param-fields" class="grid grid-cols-2 gap-4"></div>
                </div>
                <!-- raw JSON mode (saved requests) -->
                <div id="body-raw-mode" class="hidden">
                    <textarea id="request-body" oninput="autoResize(this)" placeholder='{"key": "value"}'
                        class="w-full bg-[#29382f] text-white placeholder:text-[#9db8a9] rounded-xl p-4 font-mono text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758] min-h-48 resize-none"></textarea>
                </div>
            </div>

            <!-- PREVIEW TAB -->
            <div id="tab-preview" class="hidden">
                <div id="preview-status" class="text-[#9db8a9] text-sm mb-3"></div>
                <div id="preview-content" class="bg-[#29382f] rounded-xl p-4 font-mono text-sm"></div>
            </div>

            <!-- RESPONSE TAB -->
            <div id="tab-response" class="hidden">
                <div id="response-status" class="mb-2 text-sm"></div>
                <div id="response-body" class="bg-[#29382f] rounded-xl p-4 font-mono text-sm min-h-36 whitespace-pre-wrap break-words"></div>
            </div>
        </div>
    </div>
</div>

<!-- PROFILE MODAL -->
<div id="profile-modal" class="hidden fixed inset-0 modal-backdrop flex items-center justify-center z-50">
    <div class="bg-[#1a2b1f] rounded-2xl p-6 w-[560px] max-h-[90vh] overflow-y-auto border border-[#3c5345]">
        <h2 id="profile-modal-title" class="text-lg font-bold mb-4">New Merchant Profile</h2>
        <div class="flex flex-col gap-3">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-xs text-[#9db8a9] mb-1 block">Name *</label>
                    <input id="pm-name" type="text" class="w-full bg-[#29382f] text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
                </div>
                <div>
                    <label class="text-xs text-[#9db8a9] mb-1 block">API Version *</label>
                    <input id="pm-version" type="text" value="v1.0" class="w-full bg-[#29382f] text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
                </div>
            </div>
            <div>
                <label class="text-xs text-[#9db8a9] mb-1 block">Base URL *</label>
                <input id="pm-base-url" type="text" placeholder="https://api.sandbox.fiuu.com" class="w-full bg-[#29382f] text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-xs text-[#9db8a9] mb-1 block">Partner ID *</label>
                    <input id="pm-partner-id" type="text" class="w-full bg-[#29382f] text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
                </div>
                <div>
                    <label class="text-xs text-[#9db8a9] mb-1 block">Channel ID *</label>
                    <input id="pm-channel-id" type="text" class="w-full bg-[#29382f] text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
                </div>
            </div>
            <div>
                <label class="text-xs text-[#9db8a9] mb-1 block">Client Key (asymmetric)</label>
                <input id="pm-client-key" type="text" class="w-full bg-[#29382f] text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
            </div>
            <div>
                <label class="text-xs text-[#9db8a9] mb-1 block">Client Secret (symmetric)</label>
                <input id="pm-client-secret" type="text" class="w-full bg-[#29382f] text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
            </div>
            <div>
                <label class="text-xs text-[#9db8a9] mb-1 block">Private Key PEM (asymmetric)</label>
                <textarea id="pm-private-key" rows="5" placeholder="-----BEGIN PRIVATE KEY-----&#10;...&#10;-----END PRIVATE KEY-----"
                    class="w-full bg-[#29382f] text-white placeholder:text-[#9db8a9] rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-1 focus:ring-[#14b758] resize-none"></textarea>
            </div>
        </div>
        <div class="flex gap-3 mt-5 justify-end">
            <button onclick="closeProfileModal()" class="px-4 py-2 bg-[#29382f] hover:bg-[#3c5345] rounded-lg text-sm">Cancel</button>
            <button onclick="saveProfile()" class="px-4 py-2 bg-[#14b758] text-[#111814] font-bold rounded-lg text-sm hover:bg-[#10a04c]">Save Profile</button>
        </div>
    </div>
</div>

<!-- SAVE REQUEST MODAL -->
<div id="save-modal" class="hidden fixed inset-0 modal-backdrop flex items-center justify-center z-50">
    <div class="bg-[#1a2b1f] rounded-2xl p-6 w-80 border border-[#3c5345]">
        <h2 class="text-lg font-bold mb-4">Save Request</h2>
        <label class="text-xs text-[#9db8a9] mb-1 block">Request Name *</label>
        <input id="save-name" type="text" placeholder="e.g. Create QR - Staging"
            class="w-full bg-[#29382f] text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]" />
        <div class="flex gap-3 mt-4 justify-end">
            <button onclick="closeSaveModal()" class="px-4 py-2 bg-[#29382f] hover:bg-[#3c5345] rounded-lg text-sm">Cancel</button>
            <button onclick="confirmSave()" class="px-4 py-2 bg-[#14b758] text-[#111814] font-bold rounded-lg text-sm">Save</button>
        </div>
    </div>
</div>

<script>
// =====================================================================
// STATE
// =====================================================================
let state = {
    collections: [],
    profiles: [],
    savedRequests: [],
    activeProfileId: localStorage.getItem('activeProfileId') ? parseInt(localStorage.getItem('activeProfileId')) : null,
    activeEndpoint: null,   // { name, path, default_signature_type, params }
    isRawMode: false,
    editingProfileId: null,
};

// =====================================================================
// INIT
// =====================================================================
async function init() {
    await Promise.all([loadCollections(), loadProfiles(), loadSavedRequests()]);
    restoreLastState();
}

async function loadCollections() {
    const res = await fetch('/api/snap-collections');
    state.collections = await res.json();
    renderCollectionsTree();
}

async function loadProfiles() {
    const res = await fetch('/api/merchant-profiles');
    state.profiles = await res.json();
    renderProfileSelect();
}

async function loadSavedRequests() {
    const res = await fetch('/api/saved-requests');
    state.savedRequests = await res.json();
    renderSavedList();
}

function restoreLastState() {
    const lastUrl = localStorage.getItem('lastUrl');
    if (lastUrl) document.getElementById('request-url').value = lastUrl;
    const lastBody = localStorage.getItem('lastBody');
    if (lastBody) document.getElementById('request-body').value = lastBody;
    const lastSigType = localStorage.getItem('lastSigType') || 'symmetric';
    document.querySelector(`input[name="sig-type"][value="${lastSigType}"]`).checked = true;
    toggleAccessTokenRow(lastSigType);
    const lastToken = localStorage.getItem('lastAccessToken');
    if (lastToken) document.getElementById('access-token-input').value = lastToken;
}

// =====================================================================
// RENDER
// =====================================================================
function renderProfileSelect() {
    const sel = document.getElementById('merchant-select');
    sel.innerHTML = '<option value="">-- Select Profile --</option>';
    state.profiles.forEach(p => {
        const opt = document.createElement('option');
        opt.value = p.id;
        opt.textContent = p.name;
        if (p.id === state.activeProfileId) opt.selected = true;
        sel.appendChild(opt);
    });
    sel.addEventListener('change', () => {
        state.activeProfileId = parseInt(sel.value) || null;
        localStorage.setItem('activeProfileId', state.activeProfileId ?? '');
    });
}

function renderCollectionsTree() {
    const tree = document.getElementById('collections-tree');
    tree.innerHTML = '';
    state.collections.forEach(col => {
        const header = document.createElement('div');
        header.className = 'flex items-center justify-between px-2 py-1 cursor-pointer select-none';
        const colNameSpan = document.createElement('span');
        colNameSpan.className = 'text-[#9db8a9] text-xs font-semibold uppercase tracking-wider';
        colNameSpan.textContent = col.name;
        header.innerHTML = '<svg class="w-3 h-3 text-[#9db8a9] col-arrow transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>';
        header.prepend(colNameSpan);
        const list = document.createElement('div');
        list.className = 'mb-2';
        col.endpoints.forEach(ep => {
            const item = document.createElement('div');
            item.className = 'sidebar-item flex items-center gap-2 px-3 py-2 rounded-lg cursor-pointer text-sm';
            item.dataset.endpoint = JSON.stringify(ep);
            const postBadge = document.createElement('span');
            postBadge.className = 'text-[#14b758] text-xs font-bold w-8 shrink-0';
            postBadge.textContent = 'POST';
            const epNameSpan = document.createElement('span');
            epNameSpan.className = 'truncate';
            epNameSpan.textContent = ep.name;
            item.append(postBadge, epNameSpan);
            if (ep.service_code) {
                const scSpan = document.createElement('span');
                scSpan.className = 'ml-auto text-[#9db8a9] text-xs shrink-0';
                scSpan.textContent = 'SC:' + ep.service_code;
                item.appendChild(scSpan);
            }
            item.addEventListener('click', () => loadEndpoint(ep, item));
            list.appendChild(item);
        });
        header.addEventListener('click', () => list.classList.toggle('hidden'));
        tree.appendChild(header);
        tree.appendChild(list);
    });
}

function renderSavedList() {
    const el = document.getElementById('saved-list');
    el.innerHTML = '';
    if (state.savedRequests.length === 0) {
        el.innerHTML = '<p class="text-[#9db8a9] text-xs px-2 py-1">No saved requests</p>';
        return;
    }
    state.savedRequests.forEach(req => {
        const item = document.createElement('div');
        item.className = 'sidebar-item flex items-center justify-between px-3 py-2 rounded-lg cursor-pointer text-sm group';
        const nameSpan = document.createElement('span');
        nameSpan.className = 'truncate';
        nameSpan.textContent = req.name;
        const btn = document.createElement('button');
        btn.className = 'hidden group-hover:block text-red-400 hover:text-red-300 text-xs px-1';
        btn.textContent = '✕';
        btn.addEventListener('click', (e) => deleteSavedRequest(e, req.id));
        item.append(nameSpan, btn);
        item.addEventListener('click', (e) => { if (e.target !== btn) loadSavedRequest(req); });
        el.appendChild(item);
    });
}

// =====================================================================
// ENDPOINT LOADING
// =====================================================================
function loadEndpoint(ep, clickedEl) {
    state.activeEndpoint = ep;
    state.isRawMode = false;

    // update sidebar active state
    document.querySelectorAll('.sidebar-item').forEach(el => el.classList.remove('active'));
    clickedEl.classList.add('active');

    // set URL
    const profile = getActiveProfile();
    if (profile) {
        const path = ep.path.replace('{version}', profile.api_version);
        document.getElementById('request-url').value = profile.base_url.replace(/\/$/, '') + path;
    } else {
        document.getElementById('request-url').value = ep.path;
    }

    // set signature type
    document.querySelector(`input[name="sig-type"][value="${ep.default_signature_type}"]`).checked = true;
    toggleAccessTokenRow(ep.default_signature_type);

    // render form fields
    renderParamFields(ep.params);
    document.getElementById('body-form-mode').classList.remove('hidden');
    document.getElementById('body-raw-mode').classList.add('hidden');
    switchTab('body', document.querySelector('.tab-btn'));
    clearPreviewAndResponse();
}

function loadSavedRequest(req) {
    state.activeEndpoint = null;
    state.isRawMode = true;
    document.querySelectorAll('.sidebar-item').forEach(el => el.classList.remove('active'));
    document.getElementById('request-url').value = req.url;
    document.getElementById('request-body').value = JSON.stringify(req.body || {}, null, 2);
    document.querySelector(`input[name="sig-type"][value="${req.signature_type}"]`).checked = true;
    toggleAccessTokenRow(req.signature_type);
    if (req.access_token) document.getElementById('access-token-input').value = req.access_token;
    document.getElementById('body-form-mode').classList.add('hidden');
    document.getElementById('body-raw-mode').classList.remove('hidden');
    switchTab('body', document.querySelector('.tab-btn'));
    clearPreviewAndResponse();
}

function renderParamFields(params) {
    const container = document.getElementById('param-fields');
    container.innerHTML = '';
    params.forEach(param => {
        const wrapper = document.createElement('div');
        const label = document.createElement('label');
        label.className = 'text-xs text-[#9db8a9] mb-1 block';
        label.textContent = param.label;
        if (param.required) {
            const star = document.createElement('span');
            star.className = 'text-red-400';
            star.textContent = ' *';
            label.appendChild(star);
        }
        const input = document.createElement('input');
        input.type = 'text';
        input.dataset.paramKey = param.key;
        input.value = param.default || '';
        input.placeholder = param.default || param.label;
        input.className = 'w-full bg-[#29382f] text-white placeholder:text-[#9db8a9] rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-[#14b758]';
        wrapper.append(label, input);
        container.appendChild(wrapper);
    });
}

// =====================================================================
// BUILD BODY FROM FORM FIELDS
// =====================================================================
function getBodyFromFields() {
    if (state.isRawMode) {
        const raw = document.getElementById('request-body').value.trim();
        return raw ? JSON.parse(raw) : {};
    }
    const inputs = document.querySelectorAll('[data-param-key]');
    const body = {};
    inputs.forEach(input => {
        setNestedValue(body, input.dataset.paramKey, input.value);
    });
    return body;
}

function setNestedValue(obj, dotPath, value) {
    const parts = dotPath.split('.');
    let cur = obj;
    for (let i = 0; i < parts.length - 1; i++) {
        if (!cur[parts[i]]) cur[parts[i]] = {};
        cur = cur[parts[i]];
    }
    cur[parts[parts.length - 1]] = value;
}

// =====================================================================
// SEND REQUEST
// =====================================================================
async function sendRequest() {
    const profile = getActiveProfile();
    if (!profile) { alert('Please select a merchant profile first.'); return; }

    let body;
    try { body = getBodyFromFields(); } catch(e) { showError('response', 'Invalid JSON: ' + e.message); return; }

    const payload = buildPayload(body, profile);
    setStatus('response', 'Sending...', 'yellow');
    switchTab('response', document.querySelectorAll('.tab-btn')[2]);

    try {
        const res = await fetch('/api/request', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        setStatus('response', res.ok ? '&#x2705; Success' : '&#x274C; Error ' + res.status, res.ok ? 'green' : 'red');
        document.getElementById('response-body').innerHTML = highlightJSON(data);
        localStorage.setItem('lastUrl', document.getElementById('request-url').value);
        localStorage.setItem('lastSigType', getSignatureType());
        localStorage.setItem('lastAccessToken', document.getElementById('access-token-input').value);
    } catch(e) {
        showError('response', e.message);
    }
}

// =====================================================================
// PREVIEW
// =====================================================================
async function loadPreview() {
    const profile = getActiveProfile();
    if (!profile) {
        document.getElementById('preview-status').textContent = 'Select a merchant profile to preview';
        return;
    }
    let body;
    try { body = getBodyFromFields(); } catch(e) { document.getElementById('preview-status').textContent = 'Invalid JSON: ' + e.message; return; }

    document.getElementById('preview-status').textContent = 'Generating preview...';

    try {
        const payload = buildPayload(body, profile);
        const res = await fetch('/api/request/preview', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (data.error) { document.getElementById('preview-status').textContent = '&#x274C; ' + data.message; return; }
        document.getElementById('preview-status').textContent = '';
        renderPreview(data);
    } catch(e) {
        document.getElementById('preview-status').textContent = '&#x274C; ' + e.message;
    }
}

function renderPreview(data) {
    const el = document.getElementById('preview-content');
    const headerLines = Object.entries(data.headers).map(([k,v]) => `<span class="text-[#51b9fe]">${k}</span>: <span class="text-[#ac915c]">${escapeHTML(v)}</span>`).join('\n');
    el.innerHTML = `
        <div class="mb-3">
            <span class="text-[#9db8a9] text-xs uppercase tracking-wider">URL</span>
            <div class="text-[#14b758] mt-1">${escapeHTML(data.url)}</div>
        </div>
        <div class="mb-3">
            <span class="text-[#9db8a9] text-xs uppercase tracking-wider">Headers</span>
            <pre class="mt-1 text-xs">${headerLines}</pre>
        </div>
        <div>
            <span class="text-[#9db8a9] text-xs uppercase tracking-wider">Body</span>
            <pre class="mt-1 text-xs">${highlightJSON(data.body)}</pre>
        </div>`;
}

// =====================================================================
// TABS
// =====================================================================
function switchTab(name, btn) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    ['body','preview','response'].forEach(t => {
        document.getElementById('tab-' + t).classList.toggle('hidden', t !== name);
    });
    if (name === 'preview') loadPreview();
}

// =====================================================================
// PROFILE MODAL
// =====================================================================
function openProfileModal(profile) {
    state.editingProfileId = profile ? profile.id : null;
    document.getElementById('profile-modal-title').textContent = profile ? 'Edit Profile' : 'New Merchant Profile';
    document.getElementById('pm-name').value         = profile?.name         || '';
    document.getElementById('pm-base-url').value     = profile?.base_url     || '';
    document.getElementById('pm-version').value      = profile?.api_version  || 'v1.0';
    document.getElementById('pm-partner-id').value   = profile?.partner_id   || '';
    document.getElementById('pm-channel-id').value   = profile?.channel_id   || '';
    document.getElementById('pm-client-key').value   = profile?.client_key   || '';
    document.getElementById('pm-client-secret').value= profile?.client_secret|| '';
    document.getElementById('pm-private-key').value  = '';
    document.getElementById('profile-modal').classList.remove('hidden');
}

function closeProfileModal() {
    document.getElementById('profile-modal').classList.add('hidden');
}

function editCurrentProfile() {
    const profile = getActiveProfile();
    if (!profile) { alert('Select a profile to edit.'); return; }
    openProfileModal(profile);
}

async function deleteCurrentProfile() {
    const profile = getActiveProfile();
    if (!profile) { alert('Select a profile to delete.'); return; }
    if (!confirm(`Delete profile "${profile.name}"?`)) return;
    await fetch(`/api/merchant-profiles/${profile.id}`, { method: 'DELETE', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    state.activeProfileId = null;
    localStorage.removeItem('activeProfileId');
    await loadProfiles();
}

async function saveProfile() {
    const data = {
        name:          document.getElementById('pm-name').value.trim(),
        base_url:      document.getElementById('pm-base-url').value.trim(),
        api_version:   document.getElementById('pm-version').value.trim(),
        partner_id:    document.getElementById('pm-partner-id').value.trim(),
        channel_id:    document.getElementById('pm-channel-id').value.trim(),
        client_key:    document.getElementById('pm-client-key').value.trim(),
        client_secret: document.getElementById('pm-client-secret').value.trim(),
    };
    const pk = document.getElementById('pm-private-key').value.trim();
    if (pk) data.private_key = pk;

    const url    = state.editingProfileId ? `/api/merchant-profiles/${state.editingProfileId}` : '/api/merchant-profiles';
    const method = state.editingProfileId ? 'PUT' : 'POST';

    const res = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(data),
    });
    if (res.ok) {
        const saved = await res.json();
        if (!state.editingProfileId) state.activeProfileId = saved.id;
        closeProfileModal();
        await loadProfiles();
    } else {
        const err = await res.json();
        alert('Error: ' + JSON.stringify(err.errors || err.message));
    }
}

// =====================================================================
// SAVE REQUEST
// =====================================================================
function saveCurrentRequest() {
    document.getElementById('save-name').value = state.activeEndpoint?.name || '';
    document.getElementById('save-modal').classList.remove('hidden');
}

function closeSaveModal() {
    document.getElementById('save-modal').classList.add('hidden');
}

async function confirmSave() {
    const name = document.getElementById('save-name').value.trim();
    if (!name) { alert('Enter a name.'); return; }
    let body;
    try { body = getBodyFromFields(); } catch(e) { alert('Invalid JSON body.'); return; }

    const data = {
        name,
        url:                document.getElementById('request-url').value,
        body,
        signature_type:     getSignatureType(),
        access_token:       document.getElementById('access-token-input').value || null,
        merchant_profile_id: state.activeProfileId || null,
    };

    const res = await fetch('/api/saved-requests', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(data),
    });
    if (res.ok) { closeSaveModal(); await loadSavedRequests(); }
    else { const err = await res.json(); alert('Error: ' + JSON.stringify(err.errors || err.message)); }
}

async function deleteSavedRequest(e, id) {
    e.stopPropagation();
    if (!confirm('Delete this saved request?')) return;
    await fetch(`/api/saved-requests/${id}`, { method: 'DELETE', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    await loadSavedRequests();
}

// =====================================================================
// HELPERS
// =====================================================================
function getActiveProfile() {
    return state.profiles.find(p => p.id === state.activeProfileId) || null;
}

function getSignatureType() {
    return document.querySelector('input[name="sig-type"]:checked').value;
}

function buildPayload(body, profile) {
    const payload = {
        url:                 document.getElementById('request-url').value.trim(),
        body,
        signature_type:      getSignatureType(),
        merchant_profile_id: profile.id,
    };
    if (getSignatureType() === 'symmetric') {
        payload.access_token = document.getElementById('access-token-input').value.trim();
    }
    return payload;
}

function toggleAccessTokenRow(sigType) {
    document.getElementById('access-token-row').classList.toggle('hidden', sigType === 'asymmetric');
}

document.querySelectorAll('input[name="sig-type"]').forEach(radio => {
    radio.addEventListener('change', () => toggleAccessTokenRow(radio.value));
});

function clearPreviewAndResponse() {
    document.getElementById('preview-content').innerHTML = '';
    document.getElementById('preview-status').textContent = '';
    document.getElementById('response-body').innerHTML = '';
    document.getElementById('response-status').textContent = '';
}

function setStatus(tab, msg, color) {
    const el = document.getElementById(tab + '-status');
    el.innerHTML = msg;
    el.className = 'mb-2 text-sm ' + (color === 'green' ? 'text-green-400' : color === 'red' ? 'text-red-400' : 'text-yellow-400');
}

function showError(tab, msg) {
    setStatus(tab, '&#x274C; ' + msg, 'red');
    document.getElementById(tab + '-body').textContent = msg;
}

function autoResize(textarea) {
    textarea.style.height = 'auto';
    textarea.style.height = textarea.scrollHeight + 'px';
}

function escapeHTML(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function highlightJSON(json) {
    if (typeof json !== 'string') json = JSON.stringify(json, null, 2);
    json = escapeHTML(json);
    return json
        .replace(/(&quot;(.*?)&quot;)(?=\s*:)/g, '<span style="color:#51b9fe;">$1</span>')
        .replace(/:\s?&quot;(.*?)&quot;/g, ': <span style="color:#ac915c;">&quot;$1&quot;</span>')
        .replace(/:\s?(\d+\.?\d*)/g, ': <span style="color:#ac915c;">$1</span>')
        .replace(/:\s?(true|false|null)/g, ': <span style="color:#facc15;">$1</span>');
}

// =====================================================================
// BOOT
// =====================================================================
document.addEventListener('DOMContentLoaded', init);
</script>
</body>
</html>
