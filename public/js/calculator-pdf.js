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
        page();
        for (const el of document.querySelectorAll('[data-pdf]')) {
            const style = el.dataset.pdf;
            const size = {title: 19, heading: 12, total: 13, text: 10}[style];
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
