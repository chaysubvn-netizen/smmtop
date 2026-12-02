$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
        'Authorization': 'Bearer ' + $('meta[name="api-key"]').attr('content')
    }
});

const loadDatatable = (elm, key, columns, uri = null) => {
    const dtable = $(elm).DataTable({
        "processing": true,
        "serverSide": true,
        "ajax": {
            url: '/admin/get-data?model=' + key + (uri ? '&' + uri : ''),
            type: 'GET',
            data: {
                key: key
            },
            error: function (xhr, error, code) {
                Swal.fire("Error", "Có lỗi xảy ra khi tải dữ liệu, vui lòng thử lại sau", "error");
            }
        },
        columns: columns,
        "order": [[0, "desc"]],
        "language": {
            // "url": "//cdn.datatables.net/plug-ins/1.10.24/i18n/Vietnamese.json"
            "sProcessing": "Đang xử lý...",
            "sLengthMenu": "Xem _MENU_ mục",
            "sZeroRecords": "Không tìm thấy dòng nào phù hợp",
            "sInfo": "Đang xem _START_ đến _END_ trong tổng số _TOTAL_ mục",
            "sInfoEmpty": "Đang xem 0 đến 0 trong tổng số 0 mục",
            "sInfoFiltered": "(được lọc từ _MAX_ mục)",
            "sSearch": "Tìm kiếm:",
            "sEmptyTable": "Không có dữ liệu",
            "oPaginate": {
                "sFirst": "Đầu",
                "sPrevious": "Trước",
                "sNext": "Tiếp",
                "sLast": "Cuối"
            }
        },
        "scrollX": true,
        "lengthMenu": [
            [10, 25, 50, 100, -1],
            [10, 25, 50, 100, "Tất cả"]
        ],
    });


    return dtable;
}

const loadTable = (elm, key, columns, url = null) => {
    const dtable = $(elm).DataTable({
        "processing": true,
        "serverSide": true,
        "ajax": {
            url: url ? url : '/user/get-data?model=' + key,
            type: 'GET',
            data: {
                key: key
            },
            error: function (xhr, error, code) {
                Swal.fire("Error", "Có lỗi xảy ra khi tải dữ liệu, vui lòng thử lại sau", "error");
            }
        },
        columns: columns,
        "order": [[0, "desc"]],
        "language": {
            "sProcessing": "Đang xử lý...",
            "sLengthMenu": "Xem _MENU_ mục",
            "sZeroRecords": "Không tìm thấy dòng nào phù hợp",
            "sInfo": "Đang xem _START_ đến _END_ trong tổng số _TOTAL_ mục",
            "sInfoEmpty": "Đang xem 0 đến 0 trong tổng số 0 mục",
            "sInfoFiltered": "(được lọc từ _MAX_ mục)",
            "sSearch": "Tìm kiếm:",
            "sEmptyTable": "Không có dữ liệu",
        },
        // "scrollX": true,
        "lengthMenu": [
            [10, 25, 50, 100, -1],
            [10, 25, 50, 100, "Tất cả"]
        ],
    });


    return dtable;
}

const deleteData = (id, key) => {
    Swal.fire({
        title: 'Xác nhận xóa',
        text: "Bạn có chắc chắn muốn xóa dữ liệu này không?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Xóa',
        cancelButtonText: 'Hủy',
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '/admin/delete-data',
                type: 'DELETE',
                data: {
                    id: id,
                    key: key
                },
                success: function (res) {
                    if (res.status === 'success') {
                        Swal.fire("Thành công", res.message, "success");
                        $('#' + 'table-' + key).DataTable().ajax.reload();
                    } else {
                        Swal.fire("Error", res.message, "error");
                    }
                },
                error: function (xhr, error, code) {
                    Swal.fire("Error", "Có lỗi xảy ra khi xóa dữ liệu, vui lòng thử lại sau", "error");
                }
            });
        }
    });
}

const copyData = (value) => {
    navigator.clipboard.writeText(value);
    Swal.fire("Thành công", "Đã sao chép vào clipboard", "success");
}

function statusOrder(status, html = false) {
    // Danh sách ánh xạ trạng thái
    const statuses = {
        'Running': ['Đang chạy', 'bg-primary'],
        'Processing': ['Đang xử lý', 'bg-primary'],
        'Completed': ['Hoàn thành', 'bg-success'],
        'Canceled': ['Đã hủy', 'bg-danger'],
        'Refunded': ['Đã hoàn tiền', 'bg-danger'],
        'Failed': ['Thất bại', 'bg-danger'],
        'Pending': ['Chờ xử lý', 'bg-warning'],
        'Partially Refunded': ['Hoàn tiền một phần', 'bg-danger'],
        'Partially Completed': ['Hoàn thành một phần', 'bg-warning'],
        'WaitingForRefund': ['Chờ hoàn tiền', 'bg-warning'],
        'Expired': ['Hết hạn', 'bg-danger'],
        'Success': ['Thành công', 'bg-success'],
        'Active': ['Đang hoạt động', 'bg-success'],
        'In progress': ['Đang chạy', 'bg-primary'],
    };

    // Mặc định trả về 'Đang xử lý' nếu trạng thái không tồn tại
    const defaultStatus = ['Đang xử lý', 'bg-primary'];

    // Lấy trạng thái tương ứng hoặc mặc định
    const result = statuses[status] || defaultStatus;

    // Trả về HTML hoặc text dựa trên tham số `html`
    if (html) {
        return `<span class="badge ${result[1]}">${result[0]}</span>`;
    }

    return result[0];
}

const statusSupport = (status, html = false) => {
    const statuses = {
        'NoSupport': ['Chưa có hỗ trợ', 'bg-danger'],
        'WaitingForRefund': ['Chờ huỷ đơn', 'bg-warning'],
        'Refunded': ['Đã huỷ đơn', 'bg-danger'],
        'RefundRejected': ['Từ chối huỷ đơn', 'bg-danger'],
        'WaitingForSpeed': ['Chờ tăng tốc', 'bg-warning'],
        'Speeding': ['Đang tăng tốc', 'bg-primary'],
        'Speeded': ['Đã tăng tốc', 'bg-success'],
        'SpeedUpRejected': ['Từ chối tăng tốc', 'bg-danger'],
    };

    const defaultStatus = ['Chưa có hỗ trợ', 'bg-danger'];

    const result = statuses[status] || defaultStatus;

    if (html) {
        return `<span class="badge ${result[1]}">${result[0]}</span>`;
    }

    return result[0];
}


const handleCheckRecharge = async () => {
    $.ajax({
        url: '/user/recharge/check',
        type: 'GET',
        dataType: 'json',
        success: function (res) {
            if (res.status === 'success') {
                Swal.fire("Thành công", res.message, "success");
            }
        },
    });
}

const handleCheckLevel = async () => {
    $.ajax({
        url: '/user/level/check',
        type: 'GET',
        dataType: 'json',
        success: function (res) {
            if (res.status === 'success') {
                Swal.fire("Thành công", res.message, "success");
            }
        },
    });
}

const formatCurrency = (value) => {
    return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(value);
}

const formatDate = (date) => {
    return new Date(date).toLocaleString();
}

const formatNumber = (value) => {
    return new Intl.NumberFormat('vi-VN').format(value);
}

const roleUser = (role, html = false) => {
    const roles = {
        'admin': ['Quản trị viên', 'bg-primary'],
        'user': ['Người dùng', 'bg-success'],
    };

    const defaultRole = ['Người dùng', 'bg-success'];

    const result = roles[role] || defaultRole;

    if (html) {
        return `<span class="badge ${result[1]}">${result[0]}</span>`;
    }

    return result[0];
}


const levelUser = (level, html = false) => {
    const levels = {
        'member': ['Thành viên', 'bg-primary'],
        'collaborator': ['Cộng tác viên', 'bg-success'],
        'agency': ['Đại lý', 'bg-warning'],
        'distributor': ['Nhà phân phối', 'bg-danger'],
    };

    const defaultLevel = ['Thành viên', 'bg-primary'];

    const result = levels[level] || defaultLevel;

    if (html) {
        return `<span class="badge ${result[1]}">${result[0]}</span>`;
    }

    return result[0];
}
