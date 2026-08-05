/**
 * Helper terpusat untuk menampilkan hasil aksi (sukses/gagal) secara konsisten
 * di semua halaman. Menangani 2 bentuk response Laravel:
 *  - Form Request validation gagal (HTTP 422): {message, errors: {field: ["pesan", ...]}}
 *  - Otorisasi gagal / abort() (HTTP 403/404/dst): {message}
 * serta bentuk lama controller custom: {pesan: 'gagal', error: '...'}
 */

/**
 * @param {Response} response - objek Response dari fetch(), BELUM di-.json()
 * @returns {Promise<string|null>} pesan HTML siap tampil, atau null kalau response.ok
 */
async function extractErrorMessage(response) {
    if (response.ok) {
        return null;
    }

    let data = {};
    try {
        data = await response.json();
    } catch (e) {
        return 'Terjadi kesalahan (' + response.status + ').';
    }

    if (data.errors) {
        var pesanList = Object.values(data.errors).flat();
        if (pesanList.length > 1) {
            return '<ul class="mb-0">' + pesanList.map(function (p) { return '<li>' + p + '</li>'; }).join('') + '</ul>';
        }
        if (pesanList.length === 1) {
            return pesanList[0];
        }
    }

    if (data.error) {
        return data.error;
    }

    if (data.message) {
        return data.message;
    }

    return 'Terjadi kesalahan (' + response.status + ').';
}

function tampilkanError(elementId, message) {
    var el = document.getElementById(elementId);
    if (!el) return;
    el.innerHTML = '<div class="alert alert-danger mb-0">' + message + '</div>';
}

function tampilkanSukses(elementId, message) {
    var el = document.getElementById(elementId);
    if (!el) return;
    el.innerHTML = '<div class="alert alert-success mb-0">' + message + '</div>';
}

function kosongkanPesan(elementId) {
    var el = document.getElementById(elementId);
    if (!el) return;
    el.innerHTML = '';
}

/**
 * Versi sinkron dari extractErrorMessage() untuk dipakai di XMLHttpRequest.onload
 * (dipakai saat butuh progress upload, mis. XHR upload file, dimana fetch() tidak
 * menyediakan progress event).
 * @param {XMLHttpRequest} xhr
 * @returns {string|null} pesan HTML, atau null kalau xhr.status 2xx
 */
function extractErrorMessageXhr(xhr) {
    if (xhr.status >= 200 && xhr.status < 300) {
        return null;
    }

    var data = {};
    try {
        data = JSON.parse(xhr.responseText);
    } catch (e) {
        return 'Terjadi kesalahan (' + xhr.status + ').';
    }

    if (data.errors) {
        var pesanList = Object.values(data.errors).flat();
        if (pesanList.length > 1) {
            return '<ul class="mb-0">' + pesanList.map(function (p) { return '<li>' + p + '</li>'; }).join('') + '</ul>';
        }
        if (pesanList.length === 1) {
            return pesanList[0];
        }
    }

    if (data.error) {
        return data.error;
    }

    if (data.message) {
        return data.message;
    }

    return 'Terjadi kesalahan (' + xhr.status + ').';
}

/**
 * Pola pemakaian seragam untuk semua fetch() aksi (store/update/destroy/approve/dst).
 * @param {Promise<Response>} fetchPromise
 * @param {string} pesanElementId - id elemen area pesan (alert box)
 * @param {function(object):void} onSukses - dipanggil dengan body JSON kalau sukses
 */
function tanganiResponse(fetchPromise, pesanElementId, onSukses) {
    fetchPromise
        .then(async function (r) {
            if (!r.ok) {
                var msg = await extractErrorMessage(r);
                tampilkanError(pesanElementId, msg);
                return null;
            }
            return r.json();
        })
        .then(function (res) {
            if (!res) return;
            onSukses(res);
        })
        .catch(function () {
            tampilkanError(pesanElementId, 'Tidak dapat terhubung ke server, silakan coba lagi.');
        });
}
