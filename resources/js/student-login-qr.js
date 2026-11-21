import QRCode from 'qrcode';

const canvas = document.getElementById('student-login-qr');
const link = document.getElementById('student-login-link');
const download = document.getElementById('download-student-login-qr');
const status = document.getElementById('student-login-qr-status');

if (canvas && link && download && status) {
    QRCode.toCanvas(canvas, link.href, {
        width: 220,
        margin: 2,
        errorCorrectionLevel: 'M',
    }).then(() => {
        download.href = canvas.toDataURL('image/png');
        download.hidden = false;
    }).catch((error) => {
        status.textContent = 'Could not generate the QR code. Students can use the login link shown above.';
        console.error('Student login QR code generation failed.', error);
    });
}
