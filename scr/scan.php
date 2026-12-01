
<?php
require_once 'config.php';

login_required();

$page_title = 'Quét QR';

require 'partials/header.php';
?>

<div class="page-heading">

    <div>
        <h1>Quét mã QR</h1>

        <div class="muted mt-1">
            Sử dụng camera để quét và tra cứu thông tin đơn hàng.
        </div>
    </div>

</div>


<div class="card p-3 p-md-4">

    <p>
        Cho phép trình duyệt sử dụng camera để quét mã QR.
        Nếu camera không hoạt động, bạn có thể sử dụng chức năng
        <a href="tracking.php">Tra cứu đơn hàng</a>.
    </p>


    <!-- KHU VỰC QUÉT QR -->

    <div id="reader" style="max-width:520px;"></div>


    <!-- THÔNG BÁO -->

    <div
        id="scan-msg"
        class="small muted mt-3"
        role="status"
    >
        Đang chuẩn bị camera...
    </div>


    <!-- CHỌN CAMERA -->

    <div class="mt-3">

        <label class="form-label">
            Chọn camera
        </label>

        <select
            id="camera-select"
            class="form-select"
            style="max-width:520px;"
        >

            <option value="">
                Đang tìm camera...
            </option>

        </select>

    </div>


    <!-- NÚT ĐIỀU KHIỂN -->

    <div class="d-flex gap-2 mt-3 flex-wrap">

        <button
            type="button"
            id="start-scan"
            class="btn btn-primary"
            disabled
        >
            Bắt đầu quét
        </button>

        <button
            type="button"
            id="stop-scan"
            class="btn btn-outline-danger"
            disabled
        >
            Dừng quét
        </button>

    </div>

</div>


<!-- THƯ VIỆN QUÉT QR -->

<script src="https://unpkg.com/html5-qrcode"></script>

<script>

const msg = document.getElementById('scan-msg');

const cameraSelect = document.getElementById('camera-select');

const startButton = document.getElementById('start-scan');

const stopButton = document.getElementById('stop-scan');

let scanner = null;

let cameras = [];

let scanning = false;

let processing = false;


// ========================================
// 1. HIỂN THỊ THÔNG BÁO
// ========================================

function showMessage(message, error = false) {

    msg.textContent = message;

    msg.className = error
        ? 'small text-danger mt-3'
        : 'small muted mt-3';

}


// ========================================
// 2. XỬ LÝ KẾT QUẢ QUÉT QR
// ========================================

function handleScan(decodedText) {

    if (processing) {
        return;
    }

    processing = true;

    showMessage('Đã quét được mã QR. Đang chuyển đến trang tra cứu...');


    let token = '';

    try {

        // Trường hợp QR chứa đường dẫn đầy đủ
        if (
            decodedText.startsWith('http://') ||
            decodedText.startsWith('https://')
        ) {

            const url = new URL(decodedText);

            // Chỉ chấp nhận đường dẫn tracking.php
            if (
                url.origin !== window.location.origin ||
                !url.pathname.endsWith('/tracking.php')
            ) {

                throw new Error('Đường dẫn QR không hợp lệ.');

            }

            token = url.searchParams.get('token') || '';

        } else {

            // Trường hợp QR chỉ chứa token
            token = decodedText.trim();

        }


        // Kiểm tra định dạng token QR
        if (!/^[a-f0-9]{64}$/i.test(token)) {

            throw new Error('Mã QR không đúng định dạng của hệ thống.');

        }


        // Chuyển đến trang tra cứu
        window.location.href =
            'tracking.php?token=' + encodeURIComponent(token);

    } catch (error) {

        processing = false;

        showMessage(error.message, true);

    }

}


// ========================================
// 3. LẤY DANH SÁCH CAMERA
// ========================================

async function loadCameras() {

    try {

        if (typeof Html5Qrcode === 'undefined') {

            throw new Error('Không tải được thư viện quét QR.');

        }

        cameras = await Html5Qrcode.getCameras();

        cameraSelect.innerHTML = '';

        if (!cameras.length) {

            showMessage('Không tìm thấy camera trên thiết bị.', true);

            return;

        }


        cameras.forEach((camera, index) => {

            const option = document.createElement('option');

            option.value = camera.id;

            option.textContent =
                camera.label || ('Camera ' + (index + 1));

            cameraSelect.appendChild(option);

        });


        // Ưu tiên camera sau nếu tên thiết bị có thông tin phù hợp
        const rearCamera = cameras.find(camera =>
            /back|rear|environment|sau/i.test(camera.label)
        );

        if (rearCamera) {

            cameraSelect.value = rearCamera.id;

        } else {

            cameraSelect.value = cameras[0].id;

        }


        startButton.disabled = false;

        showMessage('Đã tìm thấy camera. Nhấn Bắt đầu quét để tiếp tục.');

    } catch (error) {

        showMessage(
            'Không truy cập được camera. Hãy kiểm tra quyền camera và HTTPS hoặc localhost.',
            true
        );

    }

}


// ========================================
// 4. BẮT ĐẦU QUÉT QR
// ========================================

async function startScanning() {

    if (scanning) {
        return;
    }

    const cameraId = cameraSelect.value;

    if (!cameraId) {

        showMessage('Vui lòng chọn camera.', true);

        return;

    }

    try {

        if (!scanner) {

            scanner = new Html5Qrcode('reader');

        }

        await scanner.start(

            cameraId,

            {
                fps: 10,
                qrbox: {
                    width: 230,
                    height: 230
                }
            },

            handleScan,

            () => {}

        );

        scanning = true;

        startButton.disabled = true;

        stopButton.disabled = false;

        cameraSelect.disabled = true;

        showMessage('Camera đang hoạt động. Hãy đưa mã QR vào khung quét.');

    } catch (error) {

        showMessage(
            'Không thể mở camera. Vui lòng kiểm tra quyền truy cập hoặc thử camera khác.',
            true
        );

    }

}


// ========================================
// 5. DỪNG QUÉT QR
// ========================================

async function stopScanning() {

    if (!scanner || !scanning) {
        return;
    }

    try {

        await scanner.stop();

        scanning = false;

        processing = false;

        startButton.disabled = false;

        stopButton.disabled = true;

        cameraSelect.disabled = false;

        showMessage('Đã dừng camera.');

    } catch (error) {

        showMessage('Không thể dừng camera.', true);

    }

}


// ========================================
// 6. GẮN SỰ KIỆN NÚT
// ========================================

startButton.addEventListener('click', startScanning);

stopButton.addEventListener('click', stopScanning);


// ========================================
// 7. KHỞI TẠO
// ========================================

loadCameras();

</script>


<?php require 'partials/footer.php'; ?>
