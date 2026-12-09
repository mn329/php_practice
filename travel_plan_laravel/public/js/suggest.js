// 入力候補（サジェスト）
// <input data-suggest="city|spot" data-lat="" data-lng=""> に候補のドロップダウンを付ける
// 候補を選ぶと、同じフォームの name="lat" / name="lng" / name="country" に値を入れ（あれば）、
// input 要素で "suggest:select" イベントを発行する

// 問い合わせ先の URL（レイアウトの <meta name="suggest-url"> に Laravel の route() で出力）
const suggestUrl = document.querySelector('meta[name="suggest-url"]')?.content ?? 'suggest';

document.querySelectorAll('input[data-suggest]').forEach((input) => {
    const type = input.dataset.suggest;
    const form = input.form;
    const latInput = form.querySelector('input[name="lat"]');
    const lngInput = form.querySelector('input[name="lng"]');

    // 候補リストの要素を作る
    const wrap = document.createElement('div');
    wrap.className = 'suggest-wrap';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);

    const list = document.createElement('ul');
    list.className = 'suggest-list';
    list.id = `suggest-${type}-${Math.random().toString(36).slice(2)}`;
    list.setAttribute('role', 'listbox');
    list.hidden = true;
    wrap.appendChild(list);

    input.setAttribute('autocomplete', 'off');
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', list.id);
    input.setAttribute('aria-expanded', 'false');

    let results = [];
    let active = -1;
    let timer = null;
    let composing = false; // 日本語入力の変換中

    const hide = () => {
        list.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        active = -1;
    };

    // pending = まだ結果を待っている検索元がある（最後に「検索中…」を表示）
    let pending = false;
    const render = () => {
        list.innerHTML = '';
        results.forEach((r, i) => {
            const li = document.createElement('li');
            li.setAttribute('role', 'option');
            li.className = i === active ? 'active' : '';
            const name = document.createElement('strong');
            name.textContent = r.name;
            const sub = document.createElement('span');
            sub.textContent = r.sub;
            li.append(name, sub);
            // blur より先に選択させるため mousedown を使う
            li.addEventListener('mousedown', (e) => {
                e.preventDefault();
                select(i);
            });
            list.appendChild(li);
        });
        if (pending) {
            const li = document.createElement('li');
            li.className = 'suggest-loading';
            li.setAttribute('aria-disabled', 'true');
            li.textContent = results.length ? 'さらに検索中…' : '検索中…';
            list.appendChild(li);
        }
        list.hidden = results.length === 0 && !pending;
        input.setAttribute('aria-expanded', String(!list.hidden));
    };

    const select = (i) => {
        const r = results[i];
        input.value = r.name;
        // おおよその位置（都道府県など）は座標を保存せず、サーバー側で調べ直す
        if (latInput && lngInput && !r.approx) {
            latInput.value = r.lat;
            lngInput.value = r.lng;
        }
        const countryInput = form.querySelector('input[name="country"]');
        if (countryInput) countryInput.value = r.country ?? '';
        hide();
        // 地図などがこのイベントを受け取って、選んだ場所へ移動する
        input.dispatchEvent(new CustomEvent('suggest:select', { detail: r }));
    };

    // 観光地は Wikipedia（有名な場所・速い）と Photon（店や駅も・遅い）の両方に問い合わせ、届いた順に表示する
    const sources = type === 'spot' ? ['wiki', 'osm'] : ['osm'];

    const fetchSource = async (q, source) => {
        const params = new URLSearchParams({ type, q, source });
        if (input.dataset.lat) params.set('lat', input.dataset.lat);
        if (input.dataset.lng) params.set('lng', input.dataset.lng);
        try {
            const res = await fetch(`${suggestUrl}?${params}`, { headers: { Accept: 'application/json' } });
            return await res.json();
        } catch {
            return [];
        }
    };

    // 問い合わせは同時に 1 組だけ。待っている間に入力が変わったら、終わってから最新の文字で探し直す
    let loading = false;
    let lastQuery = '';
    const search = async () => {
        const q = input.value.trim();
        if (q === '') {
            results = [];
            hide();
            return;
        }
        if (loading || q === lastQuery) return;
        loading = true;
        lastQuery = q;

        const received = {};
        const update = () => {
            if (input.value.trim() !== q || document.activeElement !== input) return; // 古い結果は捨てる
            // 同じ名前の候補は先に届いた方（Wikipedia）を残す
            const seen = new Set();
            results = sources.flatMap((s) => received[s] ?? []).filter((r) => {
                if (seen.has(r.name)) return false;
                seen.add(r.name);
                return true;
            }).slice(0, 8);
            pending = sources.some((s) => !(s in received));
            if (active >= results.length) active = -1;
            render();
        };
        update(); // まず「検索中…」を表示

        await Promise.all(sources.map(async (source) => {
            received[source] = await fetchSource(q, source);
            update();
        }));
        loading = false;
        pending = false;
        if (input.value.trim() !== q) search(); // 待っている間に入力が変わった
    };

    input.addEventListener('input', () => {
        // 手で書き換えたら、前に選んだ候補の座標は消す
        if (latInput) latInput.value = '';
        if (lngInput) lngInput.value = '';
        const countryInput = form.querySelector('input[name="country"]');
        if (countryInput) countryInput.value = '';
        lastQuery = '';
        if (composing) return;
        clearTimeout(timer);
        timer = setTimeout(search, 300);
    });
    input.addEventListener('compositionstart', () => { composing = true; });
    input.addEventListener('compositionend', () => {
        composing = false;
        clearTimeout(timer);
        timer = setTimeout(search, 300);
    });

    input.addEventListener('keydown', (e) => {
        // 日本語変換を確定する Enter は無視（Safari は isComposing が false のまま keyCode 229 になる）
        if (list.hidden || e.isComposing || e.keyCode === 229) return;
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            const step = e.key === 'ArrowDown' ? 1 : -1;
            active = (active + step + results.length) % results.length;
            render();
        } else if (e.key === 'Enter' && active >= 0 && results[active]) {
            e.preventDefault();
            select(active);
        } else if (e.key === 'Escape') {
            hide();
        }
    });
    input.addEventListener('blur', hide);
});
