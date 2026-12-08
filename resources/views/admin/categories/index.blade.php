@extends('layouts.admin')
@section('title', 'Danh mục sản phẩm')

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <form method="post" action="{{ route('admin.categories.store') }}" class="card-lux">
            @csrf
            <div class="card-header">Thêm danh mục</div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label required">Tên danh mục</label><input name="name" value="{{ old('name') }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Danh mục cha</label>
                    <select name="parent_id" class="form-select"><option value="">— Danh mục gốc —</option>@foreach ($parents as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
                </div>
                <div class="mb-3"><label class="form-label">Mô tả</label><input name="description" value="{{ old('description') }}" class="form-control"></div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label">Thứ tự</label><input type="number" name="sort_order" value="0" class="form-control"></div>
                    <div class="col-6 d-flex align-items-end"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" checked id="ac"><label class="form-check-label" for="ac">Hiển thị</label></div></div>
                </div>
                <button class="btn btn-lux w-100"><i class="bi bi-plus-lg me-1"></i>Thêm</button>
            </div>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card-lux">
            <div class="table-responsive">
                <table class="table table-lux">
                    <thead><tr><th>Danh mục</th><th>Slug</th><th class="text-center">Sản phẩm</th><th>Hiển thị</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($categories as $c)
                        <tr>
                            <td>@if($c->parent_id)<span class="text-muted ms-3">└</span>@endif <span class="{{ $c->parent_id ? '' : 'fw-600' }}">{{ $c->name }}</span><br><small class="text-muted">{{ $c->description }}</small></td>
                            <td><code class="small">{{ $c->slug }}</code></td>
                            <td class="text-center">{{ $c->products_count }}</td>
                            <td>{!! $c->is_active ? '<span class="badge-soft badge-soft-success">Hiện</span>' : '<span class="badge-soft badge-soft-secondary">Ẩn</span>' !!}</td>
                            <td class="text-end text-nowrap">
                                <button class="btn btn-outline-lux btn-icon btn-sm" data-bs-toggle="modal" data-bs-target="#edit{{ $c->id }}"><i class="bi bi-pencil"></i></button>
                                <form method="post" action="{{ route('admin.categories.destroy', $c) }}" class="d-inline" data-confirm="Xóa danh mục “{{ $c->name }}”?" data-confirm-danger data-confirm-button="Xóa">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-icon btn-sm"><i class="bi bi-trash"></i></button></form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@foreach ($categories as $c)
<div class="modal fade" id="edit{{ $c->id }}" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="{{ route('admin.categories.update', $c) }}" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header"><h5 class="modal-title serif">Sửa danh mục</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label required">Tên</label><input name="name" value="{{ $c->name }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Danh mục cha</label>
                    <select name="parent_id" class="form-select"><option value="">— Danh mục gốc —</option>@foreach ($parents as $p)@if($p->id !== $c->id)<option value="{{ $p->id }}" @selected($c->parent_id === $p->id)>{{ $p->name }}</option>@endif @endforeach</select>
                </div>
                <div class="mb-3"><label class="form-label">Mô tả</label><input name="description" value="{{ $c->description }}" class="form-control"></div>
                <div class="row g-2">
                    <div class="col-6"><label class="form-label">Thứ tự</label><input type="number" name="sort_order" value="{{ $c->sort_order }}" class="form-control"></div>
                    <div class="col-6 d-flex align-items-end"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($c->is_active)><label class="form-check-label">Hiển thị</label></div></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-lux" data-bs-dismiss="modal">Đóng</button><button class="btn btn-lux">Lưu</button></div>
        </form>
    </div>
</div>
@endforeach
@endsection
