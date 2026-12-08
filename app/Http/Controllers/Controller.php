<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /** Danh sách id được phép thao tác trong form chọn dữ liệu. */
    protected function perPage(): int
    {
        return (int) request('per_page', 15) ?: 15;
    }
}
