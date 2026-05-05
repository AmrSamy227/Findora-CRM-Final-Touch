// ============================================================
//  JS/Profile.js  — Company Profile Page Logic
//  Admin-only page for managing company info and team members
// ============================================================

// ── State ────────────────────────────────────────────────────
let companyData = null;
let companyProfile = null;
let teamMembers = [];
let currentFilter = 'all';

// ── Bootstrap Modals ─────────────────────────────────────────
let addUserModal, editUserModal, deleteUserModal;

// ── DOM Ready ────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  addUserModal    = new bootstrap.Modal(document.getElementById('addUserModal'));
  editUserModal   = new bootstrap.Modal(document.getElementById('editUserModal'));
  deleteUserModal = new bootstrap.Modal(document.getElementById('deleteUserModal'));

  // Wait for auth-utils.js to finish its async init before we run
  setTimeout(() => {
    initProfile();
  }, 200);
});

// ── Initialize Profile ───────────────────────────────────────
async function initProfile() {
  const user = getCurrentUser();
  if (!user || user.role !== 'admin') {
    showError('Access denied. Admin only.');
    window.location.href = window.BASE_URL + '/dashbord.html';
    return;
  }

  setupTabs();
  setupEventListeners();
  handleHashNavigation();

  await Promise.all([
    loadCompanyData(),
    loadCompanyStats(),
    loadTeamMembers(),
  ]);
}

// ── Tab Navigation ───────────────────────────────────────────
function setupTabs() {
  const tabBtns = document.querySelectorAll('.tab-btn');

  tabBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      const tab = btn.dataset.tab;
      tabBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
      document.getElementById(`tab-${tab}`).classList.add('active');
      window.location.hash = tab;
    });
  });
}

function handleHashNavigation() {
  const hash = window.location.hash.replace('#', '');
  if (hash && ['overview', 'team', 'settings'].includes(hash)) {
    const tabBtn = document.querySelector(`.tab-btn[data-tab="${hash}"]`);
    if (tabBtn) tabBtn.click();
  }
}

// Allow the "Settings" navbar dropdown link (href="profile.html#settings")
// to open the settings tab even when already on the profile page
window.addEventListener('hashchange', () => {
  handleHashNavigation();
});

// ── Event Listeners ──────────────────────────────────────────
function setupEventListeners() {
  document.getElementById('logoUploadInput').addEventListener('change', handleLogoUpload);

  document.getElementById('addUserBtn').addEventListener('click', () => {
    document.getElementById('addUserForm').reset();
    addUserModal.show();
  });

  document.getElementById('addUserForm').addEventListener('submit', handleAddUser);
  document.getElementById('editUserForm').addEventListener('submit', handleEditUser);
  document.getElementById('confirmDeleteBtn').addEventListener('click', handleDeleteUser);
  document.getElementById('settingsForm').addEventListener('submit', handleSaveSettings);

  document.getElementById('cancelSettingsBtn').addEventListener('click', () => {
    populateSettingsForm();
  });

  document.querySelectorAll('.filter-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      currentFilter = btn.dataset.role;
      renderTeamGrid();
    });
  });

  document.getElementById('togglePasswordBtn').addEventListener('click', () => {
    const input = document.getElementById('newUserPassword');
    const icon  = document.querySelector('#togglePasswordBtn i');
    if (input.type === 'password') {
      input.type = 'text';
      icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
      input.type = 'password';
      icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
  });

  // Logout handled globally in auth-utils.js
}

// ── Load Company Data ────────────────────────────────────────
async function loadCompanyData() {
  try {
    const res = await fetchAPI('/api/company/profile.php');

    if (res && res.success && res.data) {
      companyData    = res.data.company;
      companyProfile = res.data.profile;

      renderCompanyHeader();
      renderOverviewInfo();
      populateSettingsForm();
    } else {
      showError((res && res.message) || 'Failed to load company data');
    }
  } catch (err) {
    console.error('Load company error:', err);
    showError('Failed to load company data');
  }
}

// ── Load Company Stats ───────────────────────────────────────
async function loadCompanyStats() {
  try {
    const res = await fetchAPI('/api/company/stats.php');
    if (res && res.success && res.data) {
      document.getElementById('totalUsers').textContent    = res.data.users    || 0;
      document.getElementById('totalProjects').textContent = res.data.projects || 0;
      document.getElementById('totalUnits').textContent    = res.data.units    || 0;
      document.getElementById('totalDeals').textContent    = res.data.deals    || 0;
    }
  } catch (err) {
    console.error('Load stats error:', err);
  }
}

// ── Load Team Members ────────────────────────────────────────
async function loadTeamMembers() {
  try {
    const res = await fetchAPI('/api/users/list.php');
    if (res && res.success && res.data) {
      teamMembers = res.data;
      renderTeamGrid();
    } else {
      showError((res && res.message) || 'Failed to load team members');
    }
  } catch (err) {
    console.error('Load team error:', err);
  }
}

// ── Render Company Header ────────────────────────────────────
// Uses logo_url returned directly by the API (absolute URL) so
// the logo survives page refreshes without any path construction.
function renderCompanyHeader() {
  if (!companyData) return;

  document.getElementById('companyName').textContent = companyData.name || 'Company Name';

  // Email: update the inner text span so the envelope icon stays intact
  const emailTextEl = document.getElementById('companyEmailText');
  if (emailTextEl) {
    emailTextEl.textContent = companyData.email || '—';
  } else {
    // Fallback: older HTML that uses full innerHTML
    document.getElementById('companyEmail').innerHTML =
      `<i class="fas fa-envelope me-2"></i>${companyData.email || '—'}`;
  }

  // Logo — prefer logo_url (absolute) returned by API; fall back to constructing from logo_path
  const logoUrl = companyData.logo_url ||
    (companyData.logo_path ? window.BASE_URL + '/' + companyData.logo_path : null);

  if (logoUrl) {
    const profileLogo = document.getElementById('companyLogo');
    if (profileLogo) profileLogo.src = logoUrl;

    // Update navbar avatar with company logo
    const navAvatar = document.getElementById('nav-avatar');
    if (navAvatar) {
      navAvatar.src = logoUrl;
      navAvatar.alt = (companyData.name || 'Company') + ' Logo';
    }
  }

  // Plan badge
  const planEl = document.getElementById('companyPlan');
  if (planEl) {
    planEl.textContent = ((companyData.subscription_plan || 'free').toUpperCase()) + ' Plan';
  }

  // Status badge
  const statusEl = document.getElementById('companyStatus');
  if (statusEl) {
    if (companyData.is_active) {
      statusEl.textContent = 'Active';
      statusEl.className   = 'badge-status active';
    } else {
      statusEl.textContent = 'Inactive';
      statusEl.className   = 'badge-status inactive';
    }
  }
}

// ── Render Overview Info ─────────────────────────────────────
function renderOverviewInfo() {
  if (!companyData) return;

  const set = (id, val) => {
    const el = document.getElementById(id);
    if (el) el.textContent = val || '-';
  };

  set('infoPhone',   companyData.phone);
  set('infoWebsite', companyData.website);
  set('infoLicense', companyData.license_number);

  if (companyProfile) {
    set('infoIndustry',    companyProfile.industry);
    set('infoEmployees',   companyProfile.employees_count);
    set('infoEstablished', companyProfile.established_year);
    set('infoAddress',     companyProfile.address);
    set('infoCity',        companyProfile.city);
    set('infoCountry',     companyProfile.country);

    const descEl = document.getElementById('infoDescription');
    if (descEl) descEl.textContent = companyProfile.description || 'No description available.';
  }
}

// ── Populate Settings Form ───────────────────────────────────
function populateSettingsForm() {
  if (!companyData) return;

  const setVal = (id, val) => {
    const el = document.getElementById(id);
    if (el) el.value = val || '';
  };

  setVal('settingName',    companyData.name);
  setVal('settingEmail',   companyData.email);
  setVal('settingPhone',   companyData.phone);
  setVal('settingWebsite', companyData.website);
  setVal('settingLicense', companyData.license_number);
  setVal('settingTaxId',   companyData.tax_id);
  setVal('settingSubscriptionPlan', companyData.subscription_plan);

  if (companyProfile) {
    setVal('settingIndustry',   companyProfile.industry);
    setVal('settingEmployees',  companyProfile.employees_count);
    setVal('settingEstablished',companyProfile.established_year);
    setVal('settingAddress',    companyProfile.address);
    setVal('settingCity',       companyProfile.city);
    setVal('settingState',      companyProfile.state_province);
    setVal('settingCountry',    companyProfile.country);
    setVal('settingPostal',     companyProfile.postal_code);
    setVal('settingDescription',companyProfile.description);
  }
}

// ── Render Team Grid ─────────────────────────────────────────
function renderTeamGrid() {
  const grid       = document.getElementById('teamGrid');
  const emptyState = document.getElementById('teamEmptyState');

  let filtered = teamMembers;
  if (currentFilter !== 'all') {
    filtered = teamMembers.filter(m => m.role === currentFilter);
  }

  if (filtered.length === 0) {
    grid.innerHTML = '';
    emptyState.style.display = 'block';
    return;
  }

  emptyState.style.display = 'none';

  grid.innerHTML = filtered.map(member => `
    <div class="team-card" data-user-id="${member.id}">
      <div class="team-card-header">
        <img src="${member.avatar_path ? window.BASE_URL + '/' + member.avatar_path : 'https://i.pravatar.cc/50?u=' + member.id}"
             alt="${member.name}" class="team-avatar" />
        <div class="team-info">
          <p class="team-name">${escapeHtml(member.name)}</p>
          <p class="team-email">${escapeHtml(member.email)}</p>
        </div>
      </div>
      <div class="team-card-body">
        <span class="role-badge ${member.role}">${member.role.toUpperCase()}</span>
        <span class="status-badge ${member.is_active ? 'active' : 'inactive'}">
          ${member.is_active ? 'Active' : 'Inactive'}
        </span>
      </div>
      <div class="team-card-footer">
        <button class="team-action-btn edit" onclick="openEditUser(${member.id})">
          <i class="fas fa-edit"></i> Edit
        </button>
        ${member.role !== 'admin' ? `
        <button class="team-action-btn delete" onclick="openDeleteUser(${member.id}, '${escapeHtml(member.name)}')">
          <i class="fas fa-trash"></i> Delete
        </button>
        ` : ''}
      </div>
    </div>
  `).join('');
}

// ── Handle Logo Upload ───────────────────────────────────────
async function handleLogoUpload(e) {
  const file = e.target.files[0];
  if (!file) return;

  if (!file.type.startsWith('image/')) {
    showError('Please select an image file');
    return;
  }

  if (file.size > 5 * 1024 * 1024) {
    showError('Image must be less than 5MB');
    return;
  }

  const formData = new FormData();
  formData.append('logo', file);

  try {
    showLoading();
    const res = await uploadFile('/api/company/upload-logo.php', formData);
    hideLoading();

    if (res && res.success) {
      showSuccess('Logo updated successfully');

      // Use the absolute logo_url returned by the API
      const logoUrl = res.data.logo_url || (window.BASE_URL + '/' + res.data.logo_path);

      // Update profile header logo
      const profileLogo = document.getElementById('companyLogo');
      if (profileLogo) profileLogo.src = logoUrl;

      // Update navbar avatar
      const navAvatar = document.getElementById('nav-avatar');
      if (navAvatar) navAvatar.src = logoUrl;

      // Keep local state in sync so refreshless operations use the new path
      if (companyData) {
        companyData.logo_path = res.data.logo_path;
        companyData.logo_url  = logoUrl;
      }
    } else {
      showError((res && res.message) || 'Failed to upload logo');
    }
  } catch (err) {
    hideLoading();
    console.error('Logo upload error:', err);
    showError('Failed to upload logo');
  }
}

// ── Handle Add User ──────────────────────────────────────────
async function handleAddUser(e) {
  e.preventDefault();

  const name     = document.getElementById('newUserName').value.trim();
  const email    = document.getElementById('newUserEmail').value.trim();
  const phone    = document.getElementById('newUserPhone').value.trim();
  const password = document.getElementById('newUserPassword').value;
  const role     = document.getElementById('newUserRole').value;

  if (!name || !email || !password || !role) {
    showError('Please fill all required fields');
    return;
  }

  if (password.length < 8) {
    showError('Password must be at least 8 characters');
    return;
  }

  try {
    showLoading();
    const res = await fetchAPI('/api/users/create.php', {
      method: 'POST',
      body: JSON.stringify({ name, email, phone, password, role }),
    });
    hideLoading();

    if (res && res.success) {
      showSuccess('User created successfully');
      addUserModal.hide();
      document.getElementById('addUserForm').reset();
      await loadTeamMembers();
    } else {
      showError((res && res.message) || 'Failed to create user');
    }
  } catch (err) {
    hideLoading();
    showError('Failed to create user');
  }
}

// ── Open Edit User Modal ─────────────────────────────────────
window.openEditUser = function (userId) {
  const user = teamMembers.find(m => m.id === userId);
  if (!user) return;

  document.getElementById('editUserId').value       = user.id;
  document.getElementById('editUserName').value     = user.name;
  document.getElementById('editUserEmail').value    = user.email;
  document.getElementById('editUserPhone').value    = user.phone || '';
  document.getElementById('editUserPassword').value = '';
  document.getElementById('editUserRole').value     = user.role;
  document.getElementById('editUserStatus').value   = user.is_active ? '1' : '0';

  editUserModal.show();
};

// ── Handle Edit User ─────────────────────────────────────────
async function handleEditUser(e) {
  e.preventDefault();

  const id        = document.getElementById('editUserId').value;
  const name      = document.getElementById('editUserName').value.trim();
  const email     = document.getElementById('editUserEmail').value.trim();
  const phone     = document.getElementById('editUserPhone').value.trim();
  const password  = document.getElementById('editUserPassword').value;
  const role      = document.getElementById('editUserRole').value;
  const is_active = document.getElementById('editUserStatus').value === '1';

  if (!name || !email || !role) {
    showError('Please fill all required fields');
    return;
  }

  const payload = { id: parseInt(id), name, email, phone, role, is_active };
  if (password && password.length >= 8) {
    payload.password = password;
  } else if (password && password.length < 8) {
    showError('Password must be at least 8 characters');
    return;
  }

  try {
    showLoading();
    const res = await fetchAPI('/api/users/update.php', {
      method: 'PUT',
      body: JSON.stringify(payload),
    });
    hideLoading();

    if (res && res.success) {
      showSuccess('User updated successfully');
      editUserModal.hide();
      await loadTeamMembers();
    } else {
      showError((res && res.message) || 'Failed to update user');
    }
  } catch (err) {
    hideLoading();
    showError('Failed to update user');
  }
}

// ── Open Delete User Modal ───────────────────────────────────
window.openDeleteUser = function (userId, userName) {
  document.getElementById('deleteUserId').value       = userId;
  document.getElementById('deleteUserName').textContent = userName;
  deleteUserModal.show();
};

// ── Handle Delete User ───────────────────────────────────────
async function handleDeleteUser() {
  const id = document.getElementById('deleteUserId').value;

  try {
    showLoading();
    const res = await fetchAPI('/api/users/delete.php', {
      method: 'DELETE',
      body: JSON.stringify({ id: parseInt(id) }),
    });
    hideLoading();

    if (res && res.success) {
      showSuccess('User deleted successfully');
      deleteUserModal.hide();
      await loadTeamMembers();
    } else {
      showError((res && res.message) || 'Failed to delete user');
    }
  } catch (err) {
    hideLoading();
    showError('Failed to delete user');
  }
}

// ── Handle Save Settings ─────────────────────────────────────
async function handleSaveSettings(e) {
  e.preventDefault();

  const payload = {
    name:             document.getElementById('settingName').value.trim(),
    email:            document.getElementById('settingEmail').value.trim(),
    phone:            document.getElementById('settingPhone').value.trim(),
    website:          document.getElementById('settingWebsite').value.trim(),
    license_number:   document.getElementById('settingLicense').value.trim(),
    tax_id:           document.getElementById('settingTaxId').value.trim(),
    industry:         document.getElementById('settingIndustry').value,
    employees_count:  parseInt(document.getElementById('settingEmployees').value) || 0,
    established_year: parseInt(document.getElementById('settingEstablished').value) || null,
    address:          document.getElementById('settingAddress').value.trim(),
    city:             document.getElementById('settingCity').value.trim(),
    state_province:   document.getElementById('settingState').value.trim(),
    country:          document.getElementById('settingCountry').value.trim(),
    postal_code:      document.getElementById('settingPostal').value.trim(),
    description:      document.getElementById('settingDescription').value.trim(),
    subscription_plan: document.getElementById('settingSubscriptionPlan').value,
  };

  if (!payload.name || !payload.email) {
    showError('Company name and email are required');
    return;
  }

  try {
    showLoading();
    const res = await fetchAPI('/api/company/update.php', {
      method: 'PUT',
      body: JSON.stringify(payload),
    });
    hideLoading();

    if (res && res.success) {
      showSuccess('Settings saved successfully');
      await loadCompanyData();   // reload to refresh header + overview
    } else {
      showError((res && res.message) || 'Failed to save settings');
    }
  } catch (err) {
    hideLoading();
    console.error('Save settings error:', err);
    showError('Failed to save settings');
  }
}

// ── Utility Functions ────────────────────────────────────────
function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text;
  return div.innerHTML;
}

function showLoading() {
  const el = document.getElementById('loadingOverlay');
  if (el) el.style.display = 'flex';
}

function hideLoading() {
  const el = document.getElementById('loadingOverlay');
  if (el) el.style.display = 'none';
}