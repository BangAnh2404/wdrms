{{-- Toast thông báo thành công / thất bại + modal xác nhận dùng chung --}}
<div class="toast-container position-fixed top-0 end-0 p-3" id="toastWrap" style="z-index:2000"></div>
@if (session('success'))<span class="d-none" data-toast="{{ session('success') }}" data-type="success"></span>@endif
@if (session('error'))<span class="d-none" data-toast="{{ session('error') }}" data-type="error"></span>@endif
@if ($errors->any())<span class="d-none" data-toast="{{ $errors->first() }}{{ $errors->count() > 1 ? ' (+' . ($errors->count() - 1) . ' lỗi khác)' : '' }}" data-type="error"></span>@endif

<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-2">
            <div class="modal-body text-center pt-4">
                <div class="modal-icon"><i class="bi bi-exclamation-diamond"></i></div>
                <h4 id="confirmTitle" class="mb-2">Xác nhận thao tác</h4>
                <p id="confirmText" class="text-muted mb-3"></p>
                <div id="confirmInputWrap" class="d-none text-start">
                    <textarea id="confirmInput" class="form-control" rows="2"></textarea>
                    <div class="invalid-feedback">Vui lòng nhập nội dung.</div>
                </div>
            </div>
            <div class="modal-footer justify-content-center border-0 pb-4">
                <button type="button" class="btn btn-outline-lux" data-bs-dismiss="modal">Quay lại</button>
                <button type="button" class="btn btn-lux" id="confirmOk">Xác nhận</button>
            </div>
        </div>
    </div>
</div>
