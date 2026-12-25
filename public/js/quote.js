(() => {
    'use strict';
    const money = cents => '$' + (cents / 100).toLocaleString('es-MX', {minimumFractionDigits:2, maximumFractionDigits:2});
    const date = value => value.split('-').reverse().join('/');
    const ink = '#132341', blue = '#214FEB', muted = '#526481';
    function createPdf(quote) {
        const doc = new window.jspdf.jsPDF({unit:'mm', format:'a4'});
        const left = 18, right = 192;
        let y;
        function font(size, color = ink, bold = false) {
            doc.setFont('helvetica', bold ? 'bold' : 'normal');
            doc.setTextColor(color);
            doc.setFontSize(size);
        }
        function header() {
            doc.setFillColor(blue);
            doc.rect(0,0,210,3,'F');
            font(17,blue,true);
            doc.text('JauService',left,19);
            font(10,muted,true);
            doc.text('COTIZACIÓN   /   ' + quote.folio,right,19,{align:'right'});
            doc.setDrawColor('#D6DFEE');
            doc.line(left,25,right,25);
            y = 37;
        }
        function room(height) {
            if (y + height <= 273) return;
            doc.addPage();
            header();
        }
        function paragraph(text, size, spacing, color = ink, bold = false) {
            font(size,color,bold);
            for (const line of doc.splitTextToSize(text,170)) {
                room(spacing);
                font(size,color,bold);
                doc.text(line,left,y);
                y += spacing;
            }
        }
        header();
        paragraph(quote.title,21,9,ink,true);
        y += 2;
        paragraph('PREPARADA PARA',9,5,muted,true);
        paragraph(quote.recipient,13,6,ink,true);
        paragraph('Emisión   ' + date(quote.date) + (quote.until ? '          Válida hasta   ' + date(quote.until) : ''),10,5,muted);
        y += 9;
        function tableHeader() {
            font(9,blue,true);
            doc.text('CONCEPTO',left,y);
            doc.text('COBRO',128,y);
            doc.text('IMPORTE MXN',right,y,{align:'right'});
            y += 8;
        }
        tableHeader();
        for (const item of quote.items) {
            font(10);
            const discount = item.discount_cents ? '\nDescuento ' + item.discount_label + ': -' + money(item.discount_cents) + ' (antes ' + money(item.original_cents) + ')' : '';
            const lines = doc.splitTextToSize(item.name + discount,102);
            const height = lines.length * 5 + 6;
            if (y + height > 273) { doc.addPage(); header(); tableHeader(); }
            font(10);
            doc.text(lines,left,y,{lineHeightFactor:1.4});
            font(9,muted);
            doc.text(quote.periods?.[item.period] || item.period,128,y);
            font(10,ink,true);
            doc.text(money(item.cents),right,y,{align:'right'});
            y += height;
            doc.line(left,y-7,right,y-7);
        }
        const periods = Object.keys(quote.totals).filter(period => quote.items.some(i => i.period === period));
        y += 8;
        for (const period of periods) {
            room(32);
            if (quote.discounts?.[period]) {
                paragraph('Subtotal ' + money(quote.subtotals[period]) + '  ·  Descuento -' + money(quote.discounts[period]), 10, 6, muted);
            }
            font(11,blue,true);
            doc.text('Total · ' + (quote.periods?.[period] || period),left+5,y);
            doc.text(money(quote.totals[period]) + ' MXN',right-5,y,{align:'right'});
            y += 10;
        }
        if (quote.terms) {
            y += 8;
            room(18);
            paragraph('Alcance y condiciones',12,8,ink,true);
            paragraph(quote.terms,10,5.2,muted);
        }
        const pages = doc.getNumberOfPages();
        for (let index = 1; index <= pages; index++) {
            doc.setPage(index);
            doc.line(left,279,right,279);
            font(9,muted);
            doc.text('JauService    /    WhatsApp +' + quote.contact,left,286);
            doc.text(index + ' / ' + pages,right,286,{align:'right'});
        }
        doc.setProperties({title:'Cotización ' + quote.folio, author:'JauService'});
        return doc;
    }
    window.JauJobPdf = {save: quote => createPdf(quote).save('JauService-' + quote.folio + '.pdf')};
    const data = document.getElementById('document-data');
    if (!data) return;
    const quote = JSON.parse(data.textContent);
    document.getElementById('download').onclick = () => {
        try { window.JauJobPdf.save(quote); }
        catch { window.print(); }
    };
})();
