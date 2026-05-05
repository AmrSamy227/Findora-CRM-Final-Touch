// ============================================================
//  JS/api-client.js  — Shared API Fetch Wrapper
//  Used by ALL page-specific JS files instead of raw fetch().
//  Handles: JSON parse, error envelope, 401 auto-redirect.
// ============================================================

/**
 * Fetch an API endpoint with automatic JSON parsing and error handling.
 *
 * @param {string} url        e.g. '/api/auth/me.php'
 * @param {object} options    Standard fetch options (method, body, headers)
 * @returns {Promise<object>} The parsed { success, data, message, errors } envelope
 */
async function fetchAPI(url, options = {}) {
  // Add base URL if not already present
  const BASE_URL = '/findoraa-crm';
  let fullUrl = url.startsWith('http') || url.startsWith('/findoraa-crm') ? url : `${BASE_URL}${url}`;

  // Cache busting for GET requests
  if ((options.method || 'GET').toUpperCase() === 'GET') {
    const separator = fullUrl.includes('?') ? '&' : '?';
    fullUrl += `${separator}_t=${Date.now()}`;
  }

  // Default headers
  const defaultHeaders = { 'Content-Type': 'application/json' };

  // Attach CSRF token for state-changing requests
  const mutatingMethods = ['POST', 'PUT', 'PATCH', 'DELETE'];
  if (mutatingMethods.includes((options.method || 'GET').toUpperCase())) {
    const csrfToken = window.__csrfToken || '';
    defaultHeaders['X-CSRF-Token'] = csrfToken;
  }

  const config = {
    credentials: 'include',        // send session cookie always
    ...options,
    headers: {
      ...defaultHeaders,
      ...(options.headers || {}),
    },
  };

  // If body is FormData, remove Content-Type so browser sets boundary
  if (config.body instanceof FormData) {
    delete config.headers['Content-Type'];
  }

  let response;
  try {
    response = await fetch(fullUrl, config);
  } catch (networkError) {
    console.error('Network error:', networkError);
    throw { success: false, message: 'Connection error. Please check your internet and try again.' };
  }

  // Handle 401 — session expired or not logged in
  if (response.status === 401) {
    window.__user = null;
    window.location.href = '/findoraa-crm/login.html';
    return;
  }

  let json;
  try {
    json = await response.json();
  } catch {
    throw { success: false, message: 'Invalid response from server.' };
  }

  // Return the envelope; callers check json.success
  return json;
}

/**
 * Upload a file using XMLHttpRequest (supports progress events).
 *
 * @param {string}   url          Upload endpoint
 * @param {FormData} formData     FormData with the file + CSRF token
 * @param {Function} onProgress   Called with (percent: number)
 * @returns {Promise<object>}     Parsed JSON envelope
 */
function uploadFile(url, formData, onProgress = null) {
  return new Promise((resolve, reject) => {
    // Add base URL if not already present
    const BASE_URL = '/findoraa-crm';
    const fullUrl = url.startsWith('http') || url.startsWith('/findoraa-crm') ? url : `${BASE_URL}${url}`;

    const xhr = new XMLHttpRequest();

    if (onProgress) {
      xhr.upload.addEventListener('progress', (e) => {
        if (e.lengthComputable) {
          onProgress(Math.round((e.loaded / e.total) * 100));
        }
      });
    }

    xhr.addEventListener('load', () => {
      if (xhr.status === 401) {
        window.location.href = '/findoraa-crm/login.html';
        return;
      }
      try {
        resolve(JSON.parse(xhr.responseText));
      } catch {
        reject({ success: false, message: 'Invalid upload response.' });
      }
    });

    xhr.addEventListener('error', () => {
      reject({ success: false, message: 'Upload failed. Please try again.' });
    });

    xhr.open('POST', fullUrl);
    xhr.setRequestHeader('X-CSRF-Token', window.__csrfToken || '');
    xhr.withCredentials = true;
    xhr.send(formData);
  });
}

// ── Toast helpers (assumes Bootstrap 5 is loaded) ────────────

function showToast(message, type = 'success') {
  const toastId = 'toast-' + Date.now();
  const color   = type === 'success' ? 'bg-success' : 'bg-danger';
  const html    = `
    <div id="${toastId}" class="toast align-items-center text-white ${color} border-0" role="alert">
      <div class="d-flex">
        <div class="toast-body">${message}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>
    </div>`;

  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    document.body.appendChild(container);
  }

  container.insertAdjacentHTML('beforeend', html);
  const toastEl = document.getElementById(toastId);
  const toast   = new bootstrap.Toast(toastEl, { delay: 4000 });
  toast.show();
  toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
}

function showError(message) { showToast(message, 'error'); }
function showSuccess(message) { showToast(message, 'success'); }
