import './bootstrap';
import QRCode from 'qrcode';

function renderQrisElements() {
    const containers = document.querySelectorAll('[data-qris-value]');
    containers.forEach((container) => {
        const value = (container.dataset.qrisValue || '').trim();
        if (!value) {
            return;
        }

        if (/^(data:image\/|https?:\/\/.*\.(png|jpe?g|svg|webp)(\?.*)?$)/i.test(value)) {
            const img = document.createElement('img');
            img.src = value;
            img.alt = 'Kode QRIS Pembayaran';
            img.className = 'w-48 h-48 mx-auto object-contain';
            container.replaceChildren(img);
            return;
        }

        QRCode.toDataURL(
            value,
            {
                width: 224,
                margin: 2,
                errorCorrectionLevel: 'M',
                color: {
                    dark: '#000000',
                    light: '#ffffff',
                },
            },
            (err, url) => {
                if (err || !url) {
                    return;
                }

                const img = document.createElement('img');
                img.src = url;
                img.alt = 'Kode QRIS Pembayaran';
                img.className = 'w-48 h-48 mx-auto object-contain';
                container.replaceChildren(img);

                const downloadLink = document.getElementById('qris-download-link');
                if (downloadLink) {
                    downloadLink.href = url;
                    downloadLink.classList.remove('hidden');
                }
            }
        );
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', renderQrisElements);
} else {
    renderQrisElements();
}
