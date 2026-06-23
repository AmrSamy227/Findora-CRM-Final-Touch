

async function fetchAPI(url, options = {}) {

  const origin = window.location.origin;
  const isLocal = origin.includes('localhost') || origin.includes('127.0.0.1');
  const bUrl = isLocal ? (window.BASE_URL || '') : origin;
  
  let fullUrl = url.startsWith('http') || (bUrl && url.startsWith(bUrl)) ? url : `${bUrl}${url}`;
  
  // Ensure we don't have double slashes if bUrl ends with / and url starts with /
  if (bUrl.endsWith('/') && url.startsWith('/')) {
    fullUrl = bUrl + url.substring(1);
  } else if (!bUrl.endsWith('/') && !url.startsWith('/') && bUrl !== '') {
    fullUrl = bUrl + '/' + url;
  }

  if ((options.method || 'GET').toUpperCase() === 'GET') {
    const separator = fullUrl.includes('?') ? '&' : '?';
    fullUrl += `${separator}_t=${Date.now()}`;
  }

  const defaultHeaders = { 'Content-Type': 'application/json' };

  const mutatingMethods = ['POST', 'PUT', 'PATCH', 'DELETE'];
  if (mutatingMethods.includes((options.method || 'GET').toUpperCase())) {
    const csrfToken = window.__csrfToken || '';
    defaultHeaders['X-CSRF-Token'] = csrfToken;
  }

  const config = {
    credentials: 'include',        
    ...options,
    headers: {
      ...defaultHeaders,
      ...(options.headers || {}),
    },
  };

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

  if (response.status === 401) {
    window.__user = null;
    window.location.href = (window.BASE_URL || '') + '/login.html';
    return;
  }

  let json;
  try {
    json = await response.json();
  } catch {
    throw { success: false, message: 'Invalid response from server.' };
  }

  return json;
}

function uploadFile(url, formData, onProgress = null) {
  return new Promise((resolve, reject) => {

    const bUrl = window.BASE_URL || '';
    const fullUrl = url.startsWith('http') || (bUrl && url.startsWith(bUrl)) ? url : `${bUrl}${url}`;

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
        window.location.href = (window.BASE_URL || '') + '/login.html';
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
