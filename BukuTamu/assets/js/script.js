function el(id) {
    return document.getElementById(id);
}

function setError(id, pesan) {
    var e = el(id);
    if (e) { e.className = "error-msg"; e.innerHTML = pesan; }
}

function validasiForm() {
    var nama = el("nama").value.replace(/^\s+|\s+$/g, "");
    var jk = el("jenis_kelamin").value;
    var instansi = el("instansi").value.replace(/^\s+|\s+$/g, "");
    var no_hp = el("no_hp").value.replace(/^\s+|\s+$/g, "");
    var keperluan = el("keperluan").value.replace(/^\s+|\s+$/g, "");
    var valid = true;

    setError("error-nama", "");
    setError("error-jenis_kelamin", "");
    setError("error-instansi", "");
    setError("error-no_hp", "");
    setError("error-keperluan", "");

    if (nama === "") { setError("error-nama", "Nama tidak boleh kosong!"); valid = false; }
    if (jk === "") { setError("error-jenis_kelamin", "Silakan pilih jenis kelamin Anda!"); valid = false; }
    if (instansi === "") { setError("error-instansi", "Instansi tidak boleh kosong!"); valid = false; }

    if (no_hp === "") {
        setError("error-no_hp", "Nomor Handphone tidak boleh kosong!");
        valid = false;
    } else if (!/^[0-9+]{8,15}$/.test(no_hp)) {
        setError("error-no_hp", "Nomor HP harus 8-15 digit angka!");
        valid = false;
    }

    if (keperluan === "") { setError("error-keperluan", "Keperluan tidak boleh kosong!"); valid = false; }

    return valid;
}

function konfirmasiHapus(event) {
    var setuju = confirm("Apakah Anda benar-benar ingin menghapus data ini?");
    if (!setuju) {
        if (event && event.preventDefault) { event.preventDefault(); }
        return false;
    }
    return true;
}

var statusTersedia = { username: true, email: true };

function cekKetersediaan(field) {
    var input = el(field);
    var nilai = input.value.replace(/^\s+|\s+$/g, "");
    var out = el("error-" + field);

    if (nilai === "") { out.innerHTML = ""; statusTersedia[field] = true; return; }

    var xhr = new XMLHttpRequest();
    xhr.open("GET", "check_user.php?field=" + encodeURIComponent(field) +
             "&nilai=" + encodeURIComponent(nilai), true);

    xhr.onreadystatechange = function () {
        if (xhr.readyState !== 4) { return; }
        if (xhr.status === 200) {
            try {
                var res = JSON.parse(xhr.responseText);
                var label = (field === "username") ? "Username" : "Email";
                if (res.tersedia) {
                    out.className = "msg-ok";
                    out.innerHTML = label + " tersedia.";
                    statusTersedia[field] = true;
                } else {
                    out.className = "error-msg";
                    out.innerHTML = label + " sudah dipakai, gunakan yang lain!";
                    statusTersedia[field] = false;
                }
            } catch (err) { /* abaikan */ }
        }
    };
    xhr.send(null);
}

function validasiRegister() {
    var nama = el("nama").value.replace(/^\s+|\s+$/g, "");
    var username = el("username").value.replace(/^\s+|\s+$/g, "");
    var email = el("email").value.replace(/^\s+|\s+$/g, "");
    var pass = el("password").value;
    var konf = el("konfirmasi_password").value;
    var valid = true;

    setError("error-nama", "");
    setError("error-password", "");
    setError("error-konfirmasi", "");

    if (nama === "") { setError("error-nama", "Nama tidak boleh kosong!"); valid = false; }

    if (!/^[a-zA-Z0-9_.]{4,30}$/.test(username)) {
        setError("error-username", "Username 4-30 karakter (huruf, angka, titik, underscore).");
        valid = false;
    } else if (!statusTersedia.username) {
        valid = false;
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        setError("error-email", "Format email tidak valid!");
        valid = false;
    } else if (!statusTersedia.email) {
        valid = false;
    }

    if (pass.length < 8) { setError("error-password", "Password minimal 8 karakter!"); valid = false; }
    if (pass !== konf) { setError("error-konfirmasi", "Konfirmasi password tidak sama!"); valid = false; }

    return valid;
}

function previewFoto(input) {
    if (input.files && input.files[0]) {
        var file = input.files[0];
        if (file.size > 2 * 1024 * 1024) {
            alert("Ukuran foto maksimal 2 MB!");
            input.value = "";
            return;
        }
        var reader = new FileReader();
        reader.onload = function (e) {
            el("preview-foto").src = e.target.result;
        };
        reader.readAsDataURL(file);
    }
}

function sembunyikanAlert() {
    var a = el("alert-status");
    if (!a) { return; }
    if (window.history && window.history.replaceState) {
        window.history.replaceState({}, document.title, window.location.pathname);
    }
    if (a.className.indexOf("pesan-sukses") !== -1) {
        setTimeout(function () { a.style.opacity = "0"; }, 4000);
        setTimeout(function () { a.style.display = "none"; }, 4600);
    }
}

function escHtml(s) {
    return String(s).replace(/&/g, "&amp;").replace(/</g, "&lt;")
                    .replace(/>/g, "&gt;").replace(/"/g, "&quot;");
}

function muatDataAdmin() {
    var xhr = new XMLHttpRequest();
    xhr.open("GET", "api_admin.php", true);
    xhr.onreadystatechange = function () {
        if (xhr.readyState !== 4) { return; }
        if (xhr.status !== 200) {
            el("tabel-user").innerHTML = '<tr><td colspan="7" class="kosong">Gagal memuat data.</td></tr>';
            return;
        }
        var data = JSON.parse(xhr.responseText);
        el("stat-user").innerHTML = data.users.length;
        el("stat-pengunjung").innerHTML = data.pengunjung;
        el("stat-tujuan").innerHTML = data.tujuan;

        var html = "";
        for (var i = 0; i < data.users.length; i++) {
            var u = data.users[i];
            html += "<tr>" +
                "<td>" + (i + 1) + "</td>" +
                '<td><img class="foto-tabel" src="' + escHtml(u.foto_url) + '" alt="foto" /></td>' +
                "<td>" + escHtml(u.nama) + "</td>" +
                "<td>" + escHtml(u.username) + "</td>" +
                "<td>" + escHtml(u.email) + "</td>" +
                "<td>" + escHtml(u.role) + "</td>" +
                "<td>" + escHtml(u.created_at.substring(0, 10)) + "</td>" +
                "</tr>";
        }
        el("tabel-user").innerHTML = html;
    };
    xhr.send(null);
}

window.onload = function () {
    sembunyikanAlert();
    if (typeof halamanAdmin !== "undefined" && halamanAdmin === true) {
        muatDataAdmin();
    }
};
