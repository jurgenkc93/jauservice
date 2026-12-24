(() => {
    const button = document.querySelector('#download');
    button.addEventListener('click', () => {
        if (!window.jspdf) return window.print();
        const doc = new window.jspdf.jsPDF({unit: 'mm', format: 'a4'});
        const folio = button.dataset.folio;
        let y = 0;
        function page() {
            if (y) doc.addPage();
            doc.setFillColor(33, 79, 235).rect(0, 0, 210, 3, 'F');
            doc.setFont('helvetica', 'normal').setFontSize(9).setTextColor('#586b86');
            doc.text('JauService   /   ' + folio, 18, 286);
            doc.text(String(doc.getNumberOfPages()), 192, 286, {align: 'right'});
            y = 19;
        }
        const plain = el => el.innerText.trim().replaceAll('−', '-');
        function table(el) {
            const widths = [65, 14, 33, 27, 35];
            const header = () => {
                doc.setFillColor('#ebf1ff').rect(18, y - 5, 174, 9, 'F');
                doc.setFont('helvetica', 'bold').setFontSize(9).setTextColor('#214feb');
                let x = 20;
                Array.from(el.tHead.rows[0].cells).forEach((cell, i) => {
                    doc.text(plain(cell), x, y + 1);
                    x += widths[i];
                });
                y += 10;
            };
            if (y > 248) page();
            header();
            for (const row of el.tBodies[0].rows) {
                doc.setFontSize(9);
                const columns = Array.from(row.cells, (cell, i) => doc.setFont('helvetica', i === 4 ? 'bold' : 'normal')
                    .splitTextToSize(plain(cell), widths[i] - 4));
                const count = Math.max(...columns.map(c => c.length));
                if (y + count * 4.4 > 275 && count < 55) { page(); header(); }
                for (let line = 0; line < count; line++) {
                    if (y > 275) { page(); header(); }
                    let x = 20;
                    columns.forEach((column, i) => {
                        doc.setTextColor('#132341').setFont('helvetica', i === 4 ? 'bold' : 'normal')
                            .text(column[line] || '', x, y);
                        x += widths[i];
                    });
                    y += 4.4;
                }
                doc.setDrawColor('#dae2ef').line(18, y - 1, 192, y - 1);
                y += 5;
            }
        }
        page();
        for (const el of document.querySelectorAll('[data-pdf]')) {
            const style = el.dataset.pdf;
            if (style === 'table') { table(el); continue; }
            if (style === 'proposal') page();
            const size = {title: 19, proposal: 15, heading: 12, total: 13, text: 10}[style];
            const height = size * 0.49;
            const font = () => doc.setFont('helvetica', style === 'text' ? 'normal' : 'bold')
                .setFontSize(size).setTextColor(style === 'total' ? '#214feb' : '#132341');
            const text = el.textContent.trim().replaceAll('−', '-');
            const rows = font().splitTextToSize(text, 173);
            if (style !== 'text' && y + height * (rows.length + 1) > 275) page();
            for (const row of rows) {
                if (y > 275) page();
                font().text(row, 18, y);
                y += height;
            }
            y += 3;
        }
        doc.save(folio + '.pdf');
    });
})();
