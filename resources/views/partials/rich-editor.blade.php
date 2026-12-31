@php
    $editorTarget = $target ?? '';
@endphp
<div class="rich-toolbar" data-target="{{ $editorTarget }}" role="toolbar" aria-label="Format teks soal">
    <button type="button" title="Tebal (Bold)" onclick="richWrap('{{ $editorTarget }}', '<strong>', '</strong>')"><strong>B</strong></button>
    <button type="button" title="Miring (Italic)" onclick="richWrap('{{ $editorTarget }}', '<em>', '</em>')"><em>I</em></button>
    <button type="button" title="Garis Bawah (Underline)" onclick="richWrap('{{ $editorTarget }}', '<u>', '</u>')"><u>U</u></button>
    <button type="button" title="Subscript (x₂)" onclick="richWrap('{{ $editorTarget }}', '<sub>', '</sub>')">x<sub>2</sub></button>
    <button type="button" title="Superscript (x²)" onclick="richWrap('{{ $editorTarget }}', '<sup>', '</sup>')">x<sup>2</sup></button>
    <span class="rich-sep"></span>
    <button type="button" title="Daftar Poin" onclick="richInsert('{{ $editorTarget }}', '<ul>\n  <li>Poin 1</li>\n  <li>Poin 2</li>\n</ul>')"><i class="ri-list-unordered"></i></button>
    <button type="button" title="Daftar Angka" onclick="richInsert('{{ $editorTarget }}', '<ol>\n  <li>Langkah 1</li>\n  <li>Langkah 2</li>\n</ol>')"><i class="ri-list-ordered"></i></button>
    <button type="button" title="Sisipkan Tabel" onclick="richInsert('{{ $editorTarget }}', '<table>\n  <thead>\n    <tr><th>Kolom 1</th><th>Kolom 2</th></tr>\n  </thead>\n  <tbody>\n    <tr><td>Isi 1</td><td>Isi 2</td></tr>\n  </tbody>\n</table>')"><i class="ri-table-line"></i></button>
    <span class="rich-sep"></span>
    <button type="button" title="Rata Kiri" onclick="richBlock('{{ $editorTarget }}', 'text-align: left')"><i class="ri-align-left"></i></button>
    <button type="button" title="Rata Tengah" onclick="richBlock('{{ $editorTarget }}', 'text-align: center')"><i class="ri-align-center"></i></button>
    <button type="button" title="Rata Kanan" onclick="richBlock('{{ $editorTarget }}', 'text-align: right')"><i class="ri-align-right"></i></button>
    <button type="button" title="Rata Kanan-Kiri (Justify)" onclick="richBlock('{{ $editorTarget }}', 'text-align: justify')"><i class="ri-align-justify"></i></button>
    <button type="button" title="Teks Arab / RTL (kanan ke kiri)" onclick="richRtl('{{ $editorTarget }}')" style="font-weight: 700;">RTL / ع</button>
    <button type="button" title="Baris Baru (<br>)" onclick="richInsert('{{ $editorTarget }}', '<br>\n')">&crarr;</button>
    <span class="rich-sep"></span>
    <button type="button" title="Pratinjau Hasil Tampilan" onclick="richTogglePreview('{{ $editorTarget }}', this)" style="font-size: 0.72rem; padding: 0 0.45rem;">
        <i class="ri-eye-line"></i> Preview
    </button>
</div>
@once
    <script>
        function richWrap(id, openTag, closeTag) {
            const el = document.getElementById(id);
            if (!el) return;
            const start = el.selectionStart ?? el.value.length;
            const end = el.selectionEnd ?? el.value.length;
            const selected = el.value.slice(start, end) || 'teks';
            el.value = el.value.slice(0, start) + openTag + selected + closeTag + el.value.slice(end);
            el.focus();
            el.setSelectionRange(start + openTag.length, start + openTag.length + selected.length);
        }
        function richInsert(id, snippet) {
            const el = document.getElementById(id);
            if (!el) return;
            const start = el.selectionStart ?? el.value.length;
            const end = el.selectionEnd ?? el.value.length;
            el.value = el.value.slice(0, start) + snippet + el.value.slice(end);
            el.focus();
            const pos = start + snippet.length;
            el.setSelectionRange(pos, pos);
        }
        function richBlock(id, styleRule) {
            richWrap(id, `<div style="${styleRule}">`, '</div>');
        }
        function richRtl(id) {
            richWrap(id, '<div dir="rtl" style="text-align: right">', '</div>');
        }
        function richTogglePreview(id, btn) {
            const el = document.getElementById(id);
            if (!el) return;
            const prevId = id + '__preview';
            let prev = document.getElementById(prevId);
            if (!prev) {
                prev = document.createElement('div');
                prev.id = prevId;
                prev.className = 'rich-preview soal-html';
                el.insertAdjacentElement('afterend', prev);
            }
            const showing = prev.style.display === 'block';
            if (showing) {
                prev.style.display = 'none';
                btn.classList.remove('active');
            } else {
                const raw = el.value || '';
                const hasHtml = /<\/?[a-z][a-z0-9]*\b[^>]*>/i.test(raw);
                prev.innerHTML = hasHtml ? raw.replace(/<script[\s\S]*?<\/script>/gi, '').replace(/on\w+\s*=\s*(["']).*?\1/gi, '') : raw.replace(/[&<>]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;'}[c])).replace(/\n/g, '<br>');
                prev.style.display = 'block';
                btn.classList.add('active');
            }
        }
    </script>
@endonce
