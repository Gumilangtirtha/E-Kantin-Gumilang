/* =====================================================================
   Fase 19 — Runtime bersama untuk semua game HTML5 E-Kantin.

   TANGGUNG JAWAB:
     1. Mengambil token Sanctum dari Android lewat `window.EkantinBridge`.
     2. Memanggil API Laravel (RNG & kuota 100% di server).
     3. Menampilkan HUD (coins & sisa main), toast, dan modal hasil.
     4. Efek suara memakai elemen `<audio>` (nada dibuat on-the-fly),
        jadi tidak perlu file biner tambahan.

   ATURAN: dilarang menghitung hadiah di JS. `EK.play()` hanya mengirim
   permintaan dan mengembalikan persis apa yang diputuskan server.
   ===================================================================== */

(function (global) {
    "use strict";

    const Bridge = global.EkantinBridge || null;

    function bridgeCall(name, fallback) {
        try {
            if (Bridge && typeof Bridge[name] === "function") {
                return Bridge[name]();
            }
        } catch (err) {
            /* WebView bisa melempar SecurityException bila interface dilepas. */
        }

        return fallback;
    }

    const EK = {
        token: "",
        apiBase: "https://api.e-kantiku.my.id/api",

        /** Dipanggil di awal setiap halaman. */
        boot() {
            this.token = bridgeCall("getToken", "") || "";
            const fromBridge = (bridgeCall("getApiBaseUrl", "") || "").replace(/\/+$/, "");
            this.apiBase = fromBridge || "https://api.e-kantiku.my.id/api";

            if (!this.token) {
                this.showResult({
                    emoji: "🔒",
                    title: "Sesi tidak ditemukan",
                    message: "Buka game ini dari aplikasi E-Kantin agar token login tersedia.",
                    tone: "err",
                    hideRetry: true
                });
            } else {
                this.hud();
            }

            return this;
        },

        /** Fetch JSON dengan Bearer Token dari Android. */
        async api(path, options) {
            const opts = options || {};
            const headers = Object.assign(
                { Accept: "application/json" },
                opts.headers || {}
            );

            if (this.token) {
                headers.Authorization = "Bearer " + this.token;
            }

            const response = await fetch(this.apiBase + path, Object.assign({}, opts, { headers }));
            let body = null;

            try {
                body = await response.json();
            } catch (err) {
                body = null;
            }

            return { ok: response.ok, status: response.status, body: body };
        },

        /**
         * Minta server memainkan game. Hadiah TIDAK dihitung di sini.
         * @returns {Promise<{success:boolean,result?:string,amount?:number,message?:string,data?:object}>}
         */
        async play(gameType, meta) {
            try {
                const res = await this.api("/games/" + gameType + "/play", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(meta || {})
                });

                const body = res.body || {};
                const payload = {
                    success: res.ok && body.success === true,
                    result: body.result || (body.data && body.data.result) || "zonk",
                    amount: Number(body.amount || (body.data && body.data.amount) || 0),
                    message: body.message || "Permainan selesai.",
                    data: body.data || {}
                };

                if (payload.data.remaining_plays === undefined) {
                    payload.data.remaining_plays = 0;
                }

                return payload;
            } catch (err) {
                return {
                    success: false,
                    result: "zonk",
                    amount: 0,
                    message: "Tidak dapat terhubung ke server. Periksa internet Anda.",
                    data: {}
                };
            }
        },

        /** Segarkan HUD dari `GET /api/games/status`. */
        async hud(gameType) {
            const coinsEl = document.querySelector("[data-hud-coins]");
            const playsEl = document.querySelector("[data-hud-plays]");
            if (!coinsEl && !playsEl) return;

            try {
                const res = await this.api("/games/status");
                const data = (res.body && res.body.data) || {};

                if (coinsEl) {
                    coinsEl.textContent = EK.money(data.coins || 0);
                }

                if (playsEl && gameType) {
                    const list = data.games || [];
                    const mine = list.find(function (g) {
                        return g.game_type === gameType;
                    });

                    if (mine) {
                        playsEl.textContent = (mine.remaining || 0) + "/" + (mine.limit || 5);
                        const chip = playsEl.closest(".chip");
                        if (chip) {
                            chip.classList.toggle("warn", (mine.remaining || 0) <= 0);
                        }
                    }
                }
            } catch (err) {
                /* HUD bersifat informatif — kegagalan tidak boleh menghalangi game. */
            }
        },

        /** Format angka gaya Indonesia. */
        money(value) {
            const n = Number(value || 0);
            return n.toLocaleString("id-ID");
        },

        /** Tampilkan toast singkat. */
        toast(message) {
            let el = document.querySelector(".toast");
            if (!el) {
                el = document.createElement("div");
                el.className = "toast";
                document.body.appendChild(el);
            }

            el.textContent = message;
            el.classList.add("show");
            clearTimeout(this._toastTimer);
            this._toastTimer = setTimeout(function () {
                el.classList.remove("show");
            }, 2400);
        },

        /**
         * Modal hasil permainan.
         * @param {{emoji:string,title:string,message:string,tone?:string,onRetry?:Function,hideRetry?:boolean}} opts
         */
        showResult(opts) {
            const o = opts || {};
            let overlay = document.querySelector(".overlay");

            if (!overlay) {
                overlay = document.createElement("div");
                overlay.className = "overlay";
                overlay.innerHTML =
                    '<div class="modal">' +
                    '<div class="emoji" data-result-emoji>🎉</div>' +
                    '<h2 data-result-title>Hasil</h2>' +
                    '<p data-result-message>-</p>' +
                    '<span class="badge hidden" data-result-badge></span>' +
                    '<div class="row mt-14">' +
                    '<button class="btn primary" data-result-retry>Main Lagi</button>' +
                    '<button class="btn ghost" data-result-close>Tutup</button>' +
                    "</div>" +
                    "</div>";
                document.body.appendChild(overlay);
            }

            overlay.querySelector("[data-result-emoji]").textContent = o.emoji || "🎉";
            overlay.querySelector("[data-result-title]").textContent = o.title || "Hasil";
            overlay.querySelector("[data-result-message]").textContent = o.message || "-";

            const badge = overlay.querySelector("[data-result-badge]");
            if (o.badge) {
                badge.textContent = o.badge;
                badge.classList.remove("hidden");
                badge.classList.toggle("err", o.tone === "err");
            } else {
                badge.classList.add("hidden");
            }

            const retry = overlay.querySelector("[data-result-retry]");
            if (o.hideRetry) {
                retry.classList.add("hidden");
            } else {
                retry.classList.remove("hidden");
                retry.onclick = function () {
                    overlay.classList.remove("show");
                    if (typeof o.onRetry === "function") o.onRetry();
                };
            }

            overlay.querySelector("[data-result-close]").onclick = function () {
                overlay.classList.remove("show");
            };

            overlay.classList.add("show");
        },

        /** Beri tahu Android bahwa permainan selesai (dipakai untuk notifikasi). */
        notifyAndroid(payload) {
            try {
                if (Bridge && typeof Bridge.onGameFinished === "function") {
                    Bridge.onGameFinished(JSON.stringify(payload));
                }
            } catch (err) {
                /* diabaikan */
            }
        },

        /**
         * Efek suara sederhana via tag <audio> dengan nada yang digenerate.
         * win/coin: nada naik; lose: nada turun; click: blip pendek.
         */
        sfx(name) {
            const presets = {
                click: [660, 90, 0.35],
                coin: [1046, 150, 0.5],
                win: [880, 220, 0.55],
                lose: [240, 260, 0.5]
            };
            const preset = presets[name] || presets.click;

            try {
                let audio = document.querySelector('audio[data-sfx="' + name + '"]');
                if (!audio) {
                    audio = document.createElement("audio");
                    audio.setAttribute("data-sfx", name);
                    audio.preload = "auto";
                    audio.src = toneDataUrl(preset[0], preset[1], preset[2]);
                    document.body.appendChild(audio);
                }

                audio.currentTime = 0;
                const played = audio.play();
                if (played && typeof played.catch === "function") {
                    played.catch(function () {
                        /* WebView bisa menolak autoplay sebelum interaksi. */
                    });
                }
            } catch (err) {
                /* suara opsional */
            }
        },

        /** Animasi easing standar. */
        easeOutCubic(t) {
            return 1 - Math.pow(1 - t, 3);
        }
    };

    /* ── Generator WAV 8-bit → data URI (tanpa file biner) ──────────── */

    function toneDataUrl(freq, durationMs, volume) {
        const sampleRate = 22050;
        const total = Math.floor((sampleRate * durationMs) / 1000);
        const buffer = new ArrayBuffer(44 + total);
        const view = new DataView(buffer);

        writeAscii(view, 0, "RIFF");
        view.setUint32(4, 36 + total, true);
        writeAscii(view, 8, "WAVE");
        writeAscii(view, 12, "fmt ");
        view.setUint32(16, 16, true);
        view.setUint16(20, 1, true);
        view.setUint16(22, 1, true);
        view.setUint32(24, sampleRate, true);
        view.setUint32(28, sampleRate, true);
        view.setUint16(32, 1, true);
        view.setUint16(34, 8, true);
        writeAscii(view, 36, "data");
        view.setUint32(40, total, true);

        for (let i = 0; i < total; i++) {
            const t = i / sampleRate;
            const attack = Math.min(1, i / (sampleRate * 0.01));
            const release = Math.min(1, (total - i) / (sampleRate * 0.03));
            const wave = Math.sin(2 * Math.PI * freq * t);
            const sample = 128 + wave * 120 * volume * attack * release;
            view.setUint8(44 + i, Math.max(0, Math.min(255, Math.round(sample))));
        }

        let binary = "";
        const bytes = new Uint8Array(buffer);
        for (let i = 0; i < bytes.length; i++) {
            binary += String.fromCharCode(bytes[i]);
        }

        return "data:audio/wav;base64," + btoa(binary);
    }

    function writeAscii(view, offset, text) {
        for (let i = 0; i < text.length; i++) {
            view.setUint8(offset + i, text.charCodeAt(i));
        }
    }

    global.EK = EK;
})(window);
