(function (global) {
    'use strict';
    const money = cents => '$' + (cents / 100).toLocaleString('es-MX', {minimumFractionDigits:2, maximumFractionDigits:2});
    function create(ticket, JsPDF = global.jspdf?.jsPDF) {
        if (!JsPDF) throw new Error('No se pudo cargar el generador de PDF. Recarga la página.');
        const doc = new JsPDF({unit:'mm',format:ticket.items.length ? 'a5' : [148,148]});
        const height = doc.internal.pageSize.getHeight();
        const left = 12, right = 136, dark = '#132e49', muted = '#536984';
        const accent = ticket.type === 'expense' ? '#a24617' : '#087058';
        const title = ticket.title || 'Ticket de venta';
        const date = ticket.date.split('-').reverse().join('/');
        let y;
        function font(size, color = dark, bold = false) {
            doc.setFont('helvetica',bold ? 'bold' : 'normal');
            doc.setFontSize(size);
            doc.setTextColor(color);
        }
        function wrapped(text, width) {
            return doc.splitTextToSize(String(text).replace(/[\u0000-\u001f]+/g,' '),width);
        }
        function header() {
            doc.setFillColor(accent);
            doc.rect(0,0,148,3,'F');
            font(10,accent,true);
            doc.text(title.toUpperCase(),left,14);
            doc.text(date,right,14,{align:'right'});
            font(15,dark,true);
            const name = wrapped(ticket.businessName,122);
            doc.text(name,left,24);
            y = 25 + name.length * 6.5;
            font(9,muted);
            const folio = wrapped(ticket.folio,122);
            doc.text(folio,left,y);
            y += 5 * folio.length;
            doc.setDrawColor('#d6dfe9');
            doc.line(left,y,right,y);
            y += 8;
        }
        function products() {
            font(9,muted,true);
            doc.text('PRODUCTO',left,y);
            doc.text('IMPORTE',right,y,{align:'right'});
            y += 7;
        }
        header();
        for (const [label, value] of [['Concepto',ticket.concept],['Categoría',ticket.category],['Método de pago',ticket.method]]) {
            if (!value) continue;
            font(10);
            const lines = wrapped(value,84);
            font(9,muted);
            doc.text(label,left,y);
            font(10);
            doc.text(lines,right,y,{align:'right'});
            y += 4.6 * lines.length + 3;
        }
        if (ticket.items.length) {
            y += 4;
            products();
            for (const item of ticket.items) {
                font(10);
                const lines = wrapped(item.name,80);
                const rowHeight = lines.length * 4.6 + 10;
                if (y + rowHeight > height - 22) { doc.addPage(); header(); products(); }
                font(10);
                doc.text(lines,left,y);
                font(10,dark,true);
                doc.text(money(item.totalCents),right,y,{align:'right'});
                y += lines.length * 4.6;
                font(9,muted);
                doc.text(item.quantity+' × '+money(item.unitCents),left,y);
                y += 4;
                doc.line(left,y,right,y);
                y += 6;
            }
        }
        if (y > height - 30) { doc.addPage(); header(); }
        doc.setFillColor('#f1f5fa');
        doc.roundedRect(left,y,124,17,2,2,'F');
        font(11,dark,true);
        doc.text('Total MXN',left+4,y+10.5);
        font(14,accent,true);
        doc.text(money(ticket.totalCents),right-4,y+10.5,{align:'right'});
        const pages = doc.getNumberOfPages();
        for (let i=1; i<=pages; i++) {
            doc.setPage(i);
            font(8,muted);
            if (pages > 1) doc.text(i+' / '+pages,right,height-8,{align:'right'});
        }
        doc.setProperties({title:title+' '+ticket.folio,author:ticket.businessName});
        return doc;
    }

    global.JauTicket = {create};
    const data = global.document?.getElementById('movement-ticket-data');
    if (!data) return;
    const ticket = JSON.parse(data.textContent);
    const filename = 'ticket-'+ticket.folio.replace(/[^A-Za-z0-9_-]/g,'-')+'.pdf';
    const status = document.querySelector('[role=status]');
    const share = document.getElementById('share');
    document.getElementById('print').onclick = () => global.print();
    document.getElementById('download').onclick = () => {
        try { create(ticket).save(filename); }
        catch { status.textContent = 'No se pudo descargar el PDF. Puedes usar Imprimir y guardarlo como PDF.'; }
    };
    share.hidden = !(navigator.canShare && navigator.share && global.File);
    share.onclick = async () => {
        try {
            const files = [new File([create(ticket).output('blob')],filename,{type:'application/pdf'})];
            if (!navigator.canShare({files})) throw new Error();
            await navigator.share({files,title:ticket.title});
        } catch(error) {
            if (error.name !== 'AbortError') status.textContent = 'Descarga el PDF para compartirlo desde tu dispositivo.';
        }
    };
})(globalThis);
