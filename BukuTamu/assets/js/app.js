
var APP = { csrf: "", user: null };
var PARAM = bacaParam();

function bacaParam() {
    var hasil = {};
    var q = window.location.search.replace(/^\?/, "");
    if (q === "") { return hasil; }

    var bagian = q.split("&");
    for (var i = 0; i < bagian.length; i++) {
        if (bagian[i] === "") { continue; }
        var pos = bagian[i].indexOf("=");
        var k = pos === -1 ? bagian[i] : bagian[i].substring(0, pos);
        var v = pos === -1 ? "" : bagian[i].substring(pos + 1);
        try {
            k = decodeURIComponent(k.replace(/\+/g, " "));
            v = decodeURIComponent(v.replace(/\+/g, " "));
        } catch (err) { }
        hasil[k] = v;
    }
    return hasil;
}

function adaParam(nama) {
    return Object.prototype.hasOwnProperty.call(PARAM, nama);
}

function ambilJSON(url, sukses, gagal) {
    var xhr = new XMLHttpRequest();
    xhr.open("GET", url, true);
    xhr.onreadystatechange = function () {
        if (xhr.readyState !== 4) { return; }
        var data = null;
        try { data = JSON.parse(xhr.responseText); } catch (err) { data = null; }

        if (xhr.status === 200 && data !== null) {
            sukses(data);
        } else if (gagal) {
            gagal(xhr.status, data);
        }
    };
    xhr.send(null);
}

function sisipPesan(idAnchor, teks, jenis, idPesan) {
    var anchor = el(idAnchor);
    if (!anchor || !anchor.parentNode) { return; }

    var p = document.createElement("p");
    if (idPesan) { p.setAttribute("id", idPesan); }
    p.className = (jenis === "error") ? "pesan-error" : "pesan-sukses";
    p.appendChild(document.createTextNode(teks));
    anchor.parentNode.insertBefore(p, anchor);
}

function isiCsrf() {
    var semua = document.getElementsByName("csrf_token");
    for (var i = 0; i < semua.length; i++) {
        semua[i].value = APP.csrf;
    }
}

function tambahOpsi(select, nilai, teks, terpilih) {
    var o = document.createElement("option");
    o.setAttribute("value", nilai);
    if (terpilih) { o.setAttribute("selected", "selected"); }
    o.appendChild(document.createTextNode(teks));
    select.appendChild(o);
}

function isiLayout(user) {
    el("sidebar-foto").setAttribute("src", user.foto_url);
    el("sidebar-nama").appendChild(document.createTextNode(user.nama));
    el("sidebar-role").appendChild(document.createTextNode(user.role === "admin" ? "Administrator" : "Pengguna"));
    el("topbar-username").appendChild(document.createTextNode(user.username));

    if (user.role === "admin") {
        el("menu-tujuan").style.display = "";
        el("menu-admin").style.display = "";
    }
}

function tanganiGagal(status, idTbody, jumlahKolom) {
    if (status === 401) { window.location.replace("login.xhtml"); return; }
    if (status === 403) { window.location.replace("index.xhtml?status=dilarang"); return; }
    if (idTbody) {
        el(idTbody).innerHTML = '<tr><td colspan="' + jumlahKolom + '" class="kosong">Gagal memuat data.</td></tr>';
    }
}

function halamanLogin(sesi) {
    if (adaParam("daftar")) {
        sisipPesan("form-login", "Registrasi berhasil. Silakan login.", "sukses");
    }
    if (sesi.form.error) {
        sisipPesan("form-login", sesi.form.error, "error");
    }
}

function halamanRegister(sesi) {
    if (sesi.form.error) {
        sisipPesan("form-register", sesi.form.error, "error");
    }
    var lama = sesi.form.old || {};
    var kolom = ["nama", "username", "email"];
    for (var i = 0; i < kolom.length; i++) {
        if (typeof lama[kolom[i]] === "string") {
            el(kolom[i]).value = lama[kolom[i]];
        }
    }
}

function halamanIndex() {
    var url = "api_pengunjung.php";
    var cari = adaParam("cari") ? PARAM.cari.replace(/^\s+|\s+$/g, "") : "";
    if (cari !== "") { url += "?cari=" + encodeURIComponent(cari); }

    ambilJSON(url, function (d) {
        var select = el("tujuan_id");
        for (var i = 0; i < d.tujuan.length; i++) {
            tambahOpsi(select, d.tujuan[i].id, d.tujuan[i].nama_tujuan, false);
        }

        if (d.is_admin) {
            el("judul-daftar").appendChild(document.createTextNode(" (Semua Pengguna)"));
        }

        el("input-cari").value = d.cari;
        if (d.cari !== "") { el("btn-reset-cari").style.display = ""; }

        var html = "";
        if (d.pengunjung.length > 0) {
            for (var j = 0; j < d.pengunjung.length; j++) {
                var r = d.pengunjung[j];
                html += "<tr>" +
                    '<td class="col-no">' + (j + 1) + "</td>" +
                    "<td>" + escHtml(r.nama) + "</td>" +
                    "<td>" + escHtml(r.jenis_kelamin) + "</td>" +
                    "<td>" + escHtml(r.instansi) + "</td>" +
                    "<td>" + escHtml(r.no_hp) + "</td>" +
                    "<td>" + escHtml(r.nama_tujuan === null ? "-" : r.nama_tujuan) + "</td>" +
                    "<td>" + escHtml(r.keperluan) + "</td>" +
                    "<td>" + escHtml(r.waktu) + "</td>" +
                    '<td class="col-aksi">' +
                        '<div class="aksi-wrap">' +
                            '<a class="btn-edit" href="edit.xhtml?id=' + r.id + '">Edit</a>' +
                            '<form action="proses.php" method="post" onsubmit="return konfirmasiHapus(event)">' +
                                "<div>" +
                                    '<input type="hidden" name="csrf_token" value="' + escHtml(APP.csrf) + '" />' +
                                    '<input type="hidden" name="id" value="' + r.id + '" />' +
                                    '<input type="hidden" name="hapus" value="1" />' +
                                    '<input type="submit" class="btn-hapus" value="Hapus" />' +
                                "</div>" +
                            "</form>" +
                        "</div>" +
                    "</td>" +
                    "</tr>";
            }
        } else {
            html = '<tr><td colspan="9" class="kosong">Data pengunjung tidak ditemukan atau masih kosong.</td></tr>';
        }
        el("tbody-pengunjung").innerHTML = html;
    }, function (status) {
        tanganiGagal(status, "tbody-pengunjung", 9);
    });
}

function halamanEdit() {
    if (adaParam("error")) {
        sisipPesan("form-edit", "Data tidak valid. Periksa kembali.", "error");
    }

    var id = adaParam("id") ? PARAM.id : "0";
    ambilJSON("api_pengunjung.php?id=" + encodeURIComponent(id), function (d) {
        var data = d.data;

        el("edit-id").value = data.id;
        el("nama").value = data.nama;
        el("instansi").value = data.instansi;
        el("no_hp").value = data.no_hp;
        el("keperluan").value = data.keperluan;

        var jk = el("jenis_kelamin").options;
        for (var i = 0; i < jk.length; i++) {
            if (jk[i].value === data.jenis_kelamin) { jk[i].selected = true; }
        }

        var select = el("tujuan_id");
        for (var j = 0; j < d.tujuan.length; j++) {
            tambahOpsi(select, d.tujuan[j].id, d.tujuan[j].nama_tujuan,
                       data.tujuan_id !== null && data.tujuan_id === d.tujuan[j].id);
        }
    }, function (status) {
        tanganiGagal(status, null, 0);
    });
}

function halamanTujuan() {
    if (adaParam("error")) {
        sisipPesan("formTujuan", "Nama tujuan wajib diisi (maks 100 karakter).", "error");
    }

    var url = "api_tujuan.php";
    if (adaParam("edit")) { url += "?edit=" + encodeURIComponent(PARAM.edit); }

    ambilJSON(url, function (d) {
        if (d.edit) {
            var h = document.createElement("input");
            h.setAttribute("type", "hidden");
            h.setAttribute("name", "id");
            h.setAttribute("value", d.edit.id);
            el("hidden-tujuan").appendChild(h);

            el("nama_tujuan").value = d.edit.nama_tujuan;
            el("keterangan").value = d.edit.keterangan === null ? "" : d.edit.keterangan;

            el("aksi-tujuan").innerHTML =
                '<input type="submit" name="update" value="Simpan Perubahan" /> ' +
                '<a href="tujuan.xhtml" class="btn-reset">Batal</a>';
        }

        var html = "";
        if (d.tujuan.length > 0) {
            for (var i = 0; i < d.tujuan.length; i++) {
                var r = d.tujuan[i];
                var aksi = "-";
                if (r.boleh) {
                    aksi = '<div class="aksi-wrap">' +
                        '<a class="btn-edit" href="tujuan.xhtml?edit=' + r.id + '">Edit</a>' +
                        '<form action="proses_tujuan.php" method="post" onsubmit="return konfirmasiHapus(event)">' +
                            "<div>" +
                                '<input type="hidden" name="csrf_token" value="' + escHtml(APP.csrf) + '" />' +
                                '<input type="hidden" name="id" value="' + r.id + '" />' +
                                '<input type="hidden" name="hapus" value="1" />' +
                                '<input type="submit" class="btn-hapus" value="Hapus" />' +
                            "</div>" +
                        "</form>" +
                        "</div>";
                }
                html += "<tr>" +
                    "<td>" + (i + 1) + "</td>" +
                    "<td>" + escHtml(r.nama_tujuan) + "</td>" +
                    "<td>" + escHtml(r.keterangan === null ? "-" : r.keterangan) + "</td>" +
                    "<td>" + escHtml(r.pembuat) + "</td>" +
                    "<td>" + r.jumlah_tamu + "</td>" +
                    '<td class="col-aksi">' + aksi + "</td>" +
                    "</tr>";
            }
        } else {
            html = '<tr><td colspan="6" class="kosong">Belum ada data tujuan.</td></tr>';
        }
        el("tbody-tujuan").innerHTML = html;
    }, function (status) {
        tanganiGagal(status, "tbody-tujuan", 6);
    });
}

function halamanProfil(sesi) {
    if (sesi.form.error) {
        sisipPesan("foto-box", sesi.form.error, "error");
    }
    if (sesi.form.sukses) {
        sisipPesan("foto-box", sesi.form.sukses, "sukses");
    }

    var u = sesi.user;
    el("preview-foto").setAttribute("src", u.foto_url);
    el("nama").value = u.nama;
    el("username").value = u.username;
    el("email").value = u.email;
}

function mulaiHalaman() {
    var halaman = document.body.getAttribute("id");
    var halamanTamu = (halaman === "halaman-login" || halaman === "halaman-register");

    var url = "api_session.php";
    if ((halaman === "halaman-index" || halaman === "halaman-tujuan") && adaParam("status")) {
        url += "?status=" + encodeURIComponent(PARAM.status);
    }

    ambilJSON(url, function (sesi) {
        APP.csrf = sesi.csrf_token;
        isiCsrf();

        if (halamanTamu && sesi.login) { window.location.replace("index.xhtml"); return; }
        if (!halamanTamu && !sesi.login) { window.location.replace("login.xhtml"); return; }

        if (!halamanTamu) {
            APP.user = sesi.user;
            isiLayout(sesi.user);

            if ((halaman === "halaman-tujuan" || halaman === "halaman-admin") && sesi.user.role !== "admin") {
                window.location.replace("index.xhtml");
                return;
            }
        }

        if (sesi.alert) {
            sisipPesan("kotak", sesi.alert[0], sesi.alert[1], "alert-status");
            sembunyikanAlert();
        }

        if (halaman === "halaman-login") { halamanLogin(sesi); }
        else if (halaman === "halaman-register") { halamanRegister(sesi); }
        else if (halaman === "halaman-index") { halamanIndex(); }
        else if (halaman === "halaman-edit") { halamanEdit(); }
        else if (halaman === "halaman-tujuan") { halamanTujuan(); }
        else if (halaman === "halaman-profile") { halamanProfil(sesi); }
    });
}

mulaiHalaman();
