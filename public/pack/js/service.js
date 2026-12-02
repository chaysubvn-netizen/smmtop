// set csrf token
$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
        'Authorization': 'Bearer ' + $('meta[name="api-key"]').attr('content')
    }
});

$('form[nak-request="ajax"]').on('submit', function (e) {
    e.preventDefault();

    const form = $(this);
    const url = form.attr('action');
    const method = form.attr('method');
    const data = form.serialize();
    const buttonText = form.find('button[type="submit"]').text();

    Swal.fire({
        title: "Xác nhận thanh toán",
        html: "Bạn có chắc chắn muốn thánh toánh đơn hàng này với số tiền: <strong class='text-danger'>" + $('#payment').text() + " VNĐ</strong>?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Xác nhận',
        cancelButtonText: 'Hủy',
        confirmButtonColor: '#3085d6',
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                icon: "warning",
                title: "Đang xử lý đơn hàng vui lòng không tắt trình duyệt!",
                timer: 15000,
                timerProgressBar: true,
                showCancelButton: false,
                showConfirmButton: false,
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                },
            });

            $.ajax({
                url: url,
                type: method,
                data: data,
                dataType: 'json',
                beforeSend: function () {
                    form.find('button[type="submit"]').attr('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Đang xử lý...');
                },
                complete: function () {
                    form.find('button[type="submit"]').attr('disabled', false).html(buttonText);
                },
                success: function (response) {
                    if (response.status == 'error') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Lỗi',
                            text: response.message,
                        });
                        return;
                    }
                    Swal.fire({
                        icon: 'success',
                        title: 'Thành công',
                        text: response.message,
                    });
                    form.trigger('reset');
                    $('#table-orders').DataTable().ajax.reload();
                },
                error: function (e) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Lỗi',
                        text: e?.responseJSON?.message || 'Đã có lỗi xảy ra, vui lòng thử lại sau',
                    });
                }
            });

        }
    });
});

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
        'Active': ['Đang hoạt động', 'bg-success']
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


function handlePrice() {
    const server = $('input[name="provider_server"]:checked');
    const price = server.data('price');
    const settings = server.data('settings');
    const min = server.data('min');
    const max = server.data('max');
    const limitDay = server.data('limit-day');
    const warrantyDay = server.data('warranty-day');
    const status = server.data('status');
    const name = server.data('name');
    const detail = server.data('detail');
    const id = server.data('id');
    showDetails(detail);
    showInputData(settings);
    totalPayment()

    const minQuantity = Intl.NumberFormat().format(min);
    const maxQuantity = Intl.NumberFormat().format(max);


    const minQtElm = $('#min_quantity');
    const maxQtElm = $('#max_quantity');

    if (minQtElm.length > 0) {
        minQtElm.text(minQuantity);
    }

    if (maxQtElm.length > 0) {
        maxQtElm.text(maxQuantity);
    }

    $('#price_new').val(price);
}

function showDetails(details) {
    let html = '';

    html = `
        <div class="py-2 px-3 mb-0 border-warning border rounded-2">
            ${details}
        </div>
    `;

    $('#details').html(html);
}

function showInputData(settings) {
    let html = '';
    // console.log(settings);

    let data_obj = $('#object_id').val();

    for (const key in settings) {
        const setting = settings[key];

        if (setting.status == 'active') {

            if (setting.type == 'text' && key != 'comment') {

                if (key == 'object_id') {

                    let data_obj = $('#object_id').val();

                    if (data_obj) {

                        $('#obj').html(`
                            <div class="form-group mb-3">
                                <label for="${key}" class="form-label">${setting.name}: ${key == 'quantity' ? '(<span id="min_quantity">0</span> ~ <span id="max_quantity">0</span>)' : ''}</label>
                                <input type="${setting.type}" class="form-control" name="${key}" id="${key}" placeholder="${setting.placeholder}" onkeyup="totalPayment();" ${key == 'object_id' ? (setting['get-uid'] == true ? 'onchange="getUID()"' : '') : ''} value="${data_obj}">
                            </div>
                            `)

                    } else {
                        $('#obj').html(`
                            <div class="form-group mb-3">
                                <label for="${key}" class="form-label">${setting.name}: ${key == 'quantity' ? '(<span id="min_quantity">0</span> ~ <span id="max_quantity">0</span>)' : ''}</label>
                                <input type="${setting.type}" class="form-control" name="${key}" id="${key}" placeholder="${setting.placeholder}" onkeyup="totalPayment();" ${key == 'object_id' ? (setting['get-uid'] == true ? 'onchange="getUID()"' : '') : ''}>
                            </div>
                        `)
                    }
                } else {

                    if (key == 'quantity') {
                        let quantityVal = $('#quantity').val() ?? $('#min_quantity').text() ?? 0;

                        html += `
                        <div class="form-group mb-3">
                            <label for="${key}" class="form-label">${setting.name}: ${key == 'quantity' ? '(<span id="min_quantity">0</span> ~ <span id="max_quantity">0</span>)' : ''}</label>
                            <input type="number" class="form-control" name="${key}" id="${key}" placeholder="${setting.placeholder}" onkeyup="totalPayment();" ${key == 'object_id' ? (setting['get-uid'] == true ? 'onchange="getUID()"' : '') : ''} value="${quantityVal}">
                        </div>
                    `;
                    } else {


                        html += `
                    <div class="form-group mb-3">
                        <label for="${key}" class="form-label">${setting.name}: ${key == 'quantity' ? '(<span id="min_quantity">0</span> ~ <span id="max_quantity">0</span>)' : ''}</label>
                        <input type="text" class="form-control" name="${key}" id="${key}" placeholder="${setting.placeholder}" onkeyup="totalPayment();" ${key == 'object_id' ? (setting['get-uid'] == true ? 'onchange="getUID()"' : '') : ''}>
                    </div>
                `;
                    }
                }

            }

            if (setting.type == 'select' && key == 'reaction') {

                htmlReaction = '';

                for (const reaction in setting.options) {
                    htmlReaction += `
                        <div class="form-check form-check-inline">
                            <label class="form-check label" for="${reaction}">
                                <input class="form-check input checkbox d-none" type="radio" data-prices="100" id="${reaction}" name="reaction" value="${reaction}">
                                <img src="/pack/reaction/${reaction}.png" alt="image" class="d-block ml-2 rounded-circle" width="35">
                            </label>
                        </div>
                    `;

                }
                html += `
                    <div class="form-group mb-3 reactions" id="reactions_type" style="">
                    <label><strong>${setting.name}:</strong></label>
                    <div class="mt-3">
                        ${htmlReaction}
                    </div>
                </div>
                `
            }

            if (key == 'comment') {
                html += `
                <div class="form-group mb-3">
                    <label for="${key}" class="form-label">${setting.name}: <span class="badge bg-success" id="comment-count">0</span> (<span id="min_quantity">0</span> ~ <span id="max_quantity">0</span>)</label>
                    <textarea class="form-control" name="${key}s" id="${key}" placeholder="${setting.placeholder}" onchange="countComment();totalPayment();" onkeyup="countComment();totalPayment();" rows="4"></textarea>
                </div>
                `;
            }

            if (setting.type == 'select' && key != 'reaction') {
                html += `
                <div class="form-group mb-3">
                    <label for="${key}" class="form-label">${setting.name}:</label>
                    <select class="form-control" name="${key}" id="${key}" onchange="totalPayment();">
                        ${Object.keys(setting.options).map(option => {
                    return `<option value="${option}">${setting.options[option]}</option>`;
                }).join('')}
                    </select>
                </div>
            `;
            }
        }


    }

    $('#input-data').html(html);
}

function checkValueObjectID() {
    const object_id = $('#object_id').val();

    // nếu đã nhập thì khi chọn server khác sẽ không bị mất giá trị
    if (object_id) {
        return;
    }

    $('#object_id').val(object_id_server);

}

function countComment() {
    const comment = $('#comment').val();
    const count = comment.split('\n').filter(item => item.trim() != '').length;
    $('#comment-count').text(count);
}

function totalPayment() {
    const price = $('input[name="provider_server"]:checked').data('price');
    const settings = $('input[name="provider_server"]:checked').data('settings');

    let totalPayment = price; // Changed to 'let' to allow reassignment

    for (const key in settings) {
        const setting = settings[key];

        // let quantity = 0;

        if (setting.status == 'active') {
            if (key != 'object_id' && key != 'reaction' && key != 'name') {
                if (key == 'comment') {
                    const value = $(`#${key}`).val();
                    if (value) {
                        totalPayment = totalPayment * value.split('\n').filter(item => item.trim() != '').length;
                    }
                } else {
                    const value = $(`#${key}`).val();
                    // console.log(value);
                    if (value) {
                        // $('#price_new').text(price);
                        totalPayment = totalPayment * value;
                    }
                }
            }
        }

    }

    const couponCode = $('#coupon_code').val();
    if (couponCode) {
        const percent = $('#coupon_code').attr('data-percent');
        totalPayment = totalPayment - (totalPayment * percent / 100);
    }

    // console.log(totalPayment);
    // $('#total_new').text(Intl.NumberFormat().format(totalPayment));
    if (totalPayment > price) {
        $('#payment').text(Intl.NumberFormat().format(Math.ceil(totalPayment)));
    } else {
        $('#payment').text(Intl.NumberFormat().format(price));
    }
}


function getUID() {
    const object_id = $('#object_id');
    const server = $('input[name="provider_server"]:checked');

    const path = window.location.pathname;

    if (server.data('getuid') == true || !object_id.data('is-uid') && object_id.data('is-uid') == 'false') {
        if (!object_id.val()) {
            Swal.fire({
                icon: 'error',
                title: 'Lỗi',
                text: 'Vui lòng nhập UID hoặc link',
            });
            return;
        }

        toastr.options = {
            "positionClass": "toast-bottom-right",
        }

        if (object_id.val().match(/https:\/\/|http:\/\//)) {
            $.ajax({
                url: '/api/v1/tool/get-uid',
                type: 'GET',
                data: {
                    link: object_id.val(),
                    path: path
                },
                beforeSend: function () {
                    // toastr.info('Đang get UID, vui lòng chờ...');
                    Swal.fire({
                        html: 'Đang xử lý, vui lòng chờ...',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        willOpen: () => {
                            Swal.showLoading()
                        },
                    })
                    $('#object_id').attr('readonly', true);
                },
                success: function (response) {
                    if (response.status == 'error') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Lỗi',
                            text: response.message,
                        });

                        $('#object_id').val(object_id.val()).attr('readonly', false);
                        $('#object_id').data('is-uid', 'false');
                    } else {
                        $('#object_id').val(response.data.uid).attr('readonly', false);
                        $('#object_id').data('is-uid', 'true');
                        // toastr.success('Lấy UID thành công');
                        Swal.fire({
                            icon: 'success',
                            title: 'Thành công',
                            text: response.message,
                        });
                    }
                },
                error: function () {
                    $('#object_id').val(object_id).attr('readonly', false);
                    // toastr.error('Lỗi khi lấy UID');
                    Swal.fire({
                        icon: 'error',
                        title: 'Lỗi',
                        text: 'Lỗi khi lấy UID',
                    });
                },

            });
        }
    }
}


function refundOrder(id) {
    Swal.fire({
        title: 'Hoàn tiền đơn hàng # ' + id + ' ?',
        text: 'Bạn có chắc chắn muốn gửi yêu cầu hoàn tiền cho đơn hàng này?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Đồng ý',
        cancelButtonText: 'Hủy',
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: "/api/v1/refund-order",
                type: 'POST',
                data: {
                    order_id: id
                },
                dataType: 'json',
                beforeSend: function () {
                    Swal.fire({
                        title: 'Đang xử lý',
                        html: 'Vui lòng chờ...',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        willOpen: () => {
                            Swal.showLoading()
                        },
                    })
                },
                success: function (response) {
                    if (response.status == 'success') {
                        Swal.fire({
                            title: 'Thành công',
                            text: response.message,
                            icon: 'success',
                            confirmButtonText: 'Đóng'
                        }).then(() => {
                            // close modal
                            $('#modalOrderDetail' + id).modal('hide');
                            $('#table-orders').DataTable().ajax.reload();
                        })
                    } else {
                        Swal.fire({
                            title: 'Thất bại',
                            text: response.message,
                            icon: 'error',
                            confirmButtonText: 'Đóng'
                        })
                    }
                },
                error: function (e) {
                    Swal.fire({
                        title: 'Lỗi',
                        text: e?.responseJSON?.message || 'Có lỗi xảy ra, vui lòng thử lại sau',
                        icon: 'error',
                        confirmButtonText: 'Đóng'
                    })
                }
            })
        }
    })
}

function warrantyOrder(id) {
    Swal.fire({
        title: 'Xác nhận bảo hành',
        text: 'Bạn có chắc chắn muốn bảo hành cho đơn hàng này?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Đồng ý',
        cancelButtonText: 'Hủy',
        confirmButtonColor: '#ffc107',
        cancelButtonColor: '#6c757d',
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: "/api/v1/warranty-order",
                type: 'POST',
                data: {
                    order_id: id
                },
                dataType: 'json',
                beforeSend: function () {
                    Swal.fire({
                        title: 'Đang xử lý',
                        html: 'Vui lòng chờ...',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        willOpen: () => {
                            Swal.showLoading()
                        },
                    })
                },
                success: function (response) {
                    if (response.status == 'success') {
                        Swal.fire({
                            title: 'Thành công',
                            text: response.message,
                            icon: 'success',
                            confirmButtonText: 'Đóng'
                        }).then(() => {
                            $('#modalOrderDetail' + id).modal('hide');
                            $('#table-orders').DataTable().ajax.reload();
                        })
                    } else {
                        Swal.fire({
                            title: 'Thất bại',
                            text: response.message,
                            icon: 'error',
                            confirmButtonText: 'Đóng'
                        })
                    }
                },
                error: function (e) {
                    Swal.fire({
                        title: 'Lỗi',
                        text: e?.responseJSON?.message || 'Có lỗi xảy ra, vui lòng thử lại sau',
                        icon: 'error',
                        confirmButtonText: 'Đóng'
                    })
                }
            })
        }
    })
}

function extendOrder(id) {
    Swal.fire({
        title: 'Xác nhận gia hạn',
        text: 'Bạn có chắc chắn muốn gia hạn cho đơn hàng này?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Đồng ý',
        cancelButtonText: 'Hủy',
        confirmButtonColor: '#17a2b8',
        cancelButtonColor: '#6c757d',
        // số ngày gia hạn
        input: 'text',
        inputLabel: 'Số ngày gia hạn',
        inputPlaceholder: 'Nhập số ngày',
        inputAttributes: {
            autocapitalize: 'off',
            autocorrect: 'off'
        },
        inputValidator: (value) => {
            if (!value) {
                return 'Vui lòng nhập số ngày';
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '/api/v1/extend-order',
                type: 'POST',
                data: {
                    order_id: id,
                    days: result.value
                },
                dataType: 'json',
                beforeSend: function () {
                    Swal.fire({
                        title: 'Đang xử lý',
                        html: 'Vui lòng chờ...',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        willOpen: () => {
                            Swal.showLoading()
                        },
                    })
                },
                success: function (response) {
                    if (response.status == 'success') {
                        Swal.fire({
                            title: 'Thành công',
                            text: response.message,
                            icon: 'success',
                            confirmButtonText: 'Đóng'
                        }).then(() => {
                            $('#modalOrderDetail' + id).modal('hide');
                            $('#table-orders').DataTable().ajax.reload();
                        })
                    } else {
                        Swal.fire({
                            title: 'Thất bại',
                            text: response.message,
                            icon: 'error',
                            confirmButtonText: 'Đóng'
                        })
                    }
                },
                error: function (e) {
                    Swal.fire({
                        title: 'Lỗi',
                        text: e?.responseJSON?.message || 'Có lỗi xảy ra, vui lòng thử lại sau',
                        icon: 'error',
                        confirmButtonText: 'Đóng'
                    })
                }
            })
        }
    })
}


function speedOrder(id) {
    Swal.fire({
        title: 'Xác nhận tăng tốc',
        text: 'Bạn có chắc chắn muốn tăng tốc cho đơn hàng này?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Đồng ý',
        cancelButtonText: 'Hủy',
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '/api/v1/speed-order',
                type: 'POST',
                data: {
                    order_id: id
                },
                dataType: 'json',
                beforeSend: function () {
                    Swal.fire({
                        title: 'Đang xử lý',
                        html: 'Vui lòng chờ...',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        willOpen: () => {
                            Swal.showLoading()
                        },
                    })
                },
                success: function (response) {
                    if (response.status == 'success') {
                        Swal.fire({
                            title: 'Thành công',
                            text: response.message,
                            icon: 'success',
                            confirmButtonText: 'Đóng'
                        }).then(() => {
                            $('#modalOrderDetail' + id).modal('hide');
                            $('#table-orders').DataTable().ajax.reload();
                        })
                    } else {
                        Swal.fire({
                            title: 'Thất bại',
                            text: response.message,
                            icon: 'error',
                            confirmButtonText: 'Đóng'
                        })
                    }
                },
                error: function (e) {
                    Swal.fire({
                        title: 'Lỗi',
                        text: e?.responseJSON?.message || 'Có lỗi xảy ra, vui lòng thử lại sau',
                        icon: 'error',
                        confirmButtonText: 'Đóng'
                    })
                }
            })
        }
    })
}

function updateOrder(id) {
    Swal.fire({
        title: 'Xác nhận cập nhật',
        text: 'Bạn có chắc chắn muốn cập nhật cho đơn hàng này?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Đồng ý',
        cancelButtonText: 'Hủy',
        confirmButtonColor: '#007bff',
        cancelButtonColor: '#6c757d',
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '/api/v1/update-order',
                type: 'POST',
                data: {
                    order_id: id
                },
                dataType: 'json',
                beforeSend: function () {
                    Swal.fire({
                        title: 'Đang xử lý',
                        html: 'Vui lòng chờ...',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        willOpen: () => {
                            Swal.showLoading()
                        },
                    })
                },
                success: function (response) {
                    if (response.status == 'success') {
                        Swal.fire({
                            title: 'Thành công',
                            text: response.message,
                            icon: 'success',
                            confirmButtonText: 'Đóng'
                        }).then(() => {
                            $('#modalOrderDetail' + id).modal('hide');
                            $('#table-orders').DataTable().ajax.reload();
                        })
                    } else {
                        Swal.fire({
                            title: 'Thất bại',
                            text: response.message,
                            icon: 'error',
                            confirmButtonText: 'Đóng'
                        })
                    }
                },
                error: function (e) {
                    Swal.fire({
                        title: 'Lỗi',
                        text: e?.responseJSON?.message || 'Có lỗi xảy ra, vui lòng thử lại sau',
                        icon: 'error',
                        confirmButtonText: 'Đóng'
                    })
                }
            })
        }
    })
}


const couponCode = (code = null, percent = 0) => {
    $('#coupon_code').val(code);
    $('#coupon_code').attr('data-percent', percent);
    totalPayment();
}

const changeCouponCode = () => {
    const code = $('#coupon_code').val();
    const listCoupons = $('#list_codes')
    listCoupons.find('#code_coupon').each(function () {
        if ($(this).data('coupon') == code) {
            couponCode(code, $(this).data('percent'));
            totalPayment();
        } else {
            couponCode($(this).val(), 0);
            totalPayment();
        }
    });
}
