'use strict';

window.JauHtmlFormat = function (source, tag) {
    const a = source.selectionStart, b = source.selectionEnd;
    const value = source.value.slice(a, b) || 'Texto';
    let html, select = value;
    if (tag === 'ul' || tag === 'ol') {
        const rows = a === b ? ['Elemento', 'Elemento'] : value.split(/\r?\n/).filter(line => line.trim());
        html = '<' + tag + '>\n' + rows.map(row => '  <li>' + row + '</li>').join('\n') + '\n</' + tag + '>';
        select = rows[0] || '';
    } else if (tag === 'br' || tag === 'hr') {
        html = '<' + tag + '>\n';
        select = '';
    } else if (tag === 'a') {
        select = 'https://';
        html = '<a href="https://">' + value + '</a>';
    } else {
        html = '<' + tag + '>' + value + '</' + tag + '>';
    }
    source.setRangeText(html, a, b, 'end');
    source.focus();
    if (select) {
        const start = a + html.indexOf(select, tag === 'a' ? 0 : html.indexOf('>') + 1);
        source.setSelectionRange(start, start + select.length);
    }
};
