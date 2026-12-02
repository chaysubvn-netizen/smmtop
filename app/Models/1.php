   <div class="col-md-12">
            <div class="card overflow-hidden">
                <div class="card-header border-b-none">
                    <form action="" method="GET">
                        <div class="row">
                            <div class="col-md-4 mb-2">
                                <div class="form-group">
                                    <textarea class="form-control" rows="3" name="search" placeholder="Nhập mã đơn, hoặc liên kết mua hàng cần tìm kiếm, mỗi nội dung một dòng"></textarea>
                                </div>
                            </div>
                            <div class="col-md-3 mb-2">
                                <div class="form-group mb-2">
                                    <select name="per_page" class="form-control" onchange="this.form.submit()">
                                                                                    <option value="10" >
                                                10
                                            </option>
                                                                                    <option value="20" >
                                                20
                                            </option>
                                                                                    <option value="30" >
                                                30
                                            </option>
                                                                                    <option value="50" >
                                                50
                                            </option>
                                                                                    <option value="100" >
                                                100
                                            </option>
                                                                                    <option value="1000" >
                                                1000
                                            </option>
                                                                                    <option value="10000" >
                                                10000
                                            </option>
                                                                                    <option value="all" >
                                                Tất cả
                                            </option>
                                                                            </select>
                                </div>
                                <div class="form-group mb-2">
                                    <select name="sortBy" class="form-control" onchange="this.form.submit()">
                                        <option value="">-- Sắp Xếp --</option>
                                        <option value="newest" >-- Mới nhất --</option>
                                        <option value="oldest" >-- Cũ nhất --</option>
                                        <option value="update_oldest" >-- Cập nhật cũ nhất --</option>
                                        <option value="update_latest" >-- Cập nhật gần nhất --</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-3 mb-2">
                                <div class="form-group mb-2">
                                    <input type="datetime-local" name="time_from" class="form-control"
                                        value=""
                                        data-bs-toggle="tooltip" 
                                        title="Tìm kiếm từ ngày">
                                </div>
                                <div class="form-group mb-2">
                                    <input type="datetime-local" name="time_to" class="form-control"
                                        value="2026-06-12T00:58"
                                        data-bs-toggle="tooltip" 
                                        title="Tìm kiếm đến ngày">
                                </div>
                            </div>
                            <div class="col-md-2 mb-2">
                                <a href="https://top1seeding.vn/social/facebook/mat-live-fb" class="btn btn-danger w-100 text-truncate d-inline-block align-middle mb-2">
                                    <i class="fad fa-ban me-1 fs-6"></i> Bỏ lọc
                                </a>
                                <button type="submit" class="btn btn-default w-100 text-truncate d-inline-block align-middle">
                                    <i class="fad fa-search me-1 fs-6"></i> Tìm kiếm
                                </button>
                            </div>
                            <div class="col-md-12">
                                                                <div class="row">
                                                                            <div class="col-md-2 col-6">
                                            <button type="button"
                                                class="btn btn-sm btn-light-dark w-100 mb-1 px-3 btnOrderStatus active"
                                                data-status="">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div><i class="fad fa-list-ul me-1"></i> Tất cả</div>
                                                    <div>
                                                        0
                                                    </div>
                                                </div>
                                            </button>
                                        </div>
                                                                            <div class="col-md-2 col-6">
                                            <button type="button"
                                                class="btn btn-sm btn-light-info w-100 mb-1 px-3 btnOrderStatus "
                                                data-status="Processing">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div><i class="fad fa-spinner fa-spin me-1"></i> Đang xử lý</div>
                                                    <div>
                                                        0
                                                    </div>
                                                </div>
                                            </button>
                                        </div>
                                                                            <div class="col-md-2 col-6">
                                            <button type="button"
                                                class="btn btn-sm btn-light-warning w-100 mb-1 px-3 btnOrderStatus "
                                                data-status="Pending">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div><i class="fad fa-hourglass-half me-1"></i> Đang chờ</div>
                                                    <div>
                                                        0
                                                    </div>
                                                </div>
                                            </button>
                                        </div>
                                                                            <div class="col-md-2 col-6">
                                            <button type="button"
                                                class="btn btn-sm btn-light-info w-100 mb-1 px-3 btnOrderStatus "
                                                data-status="In progress">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div><i class="fad fa-play-circle me-1"></i> Đang chạy</div>
                                                    <div>
                                                        0
                                                    </div>
                                                </div>
                                            </button>
                                        </div>
                                                                            <div class="col-md-2 col-6">
                                            <button type="button"
                                                class="btn btn-sm btn-light-success w-100 mb-1 px-3 btnOrderStatus "
                                                data-status="Completed">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div><i class="fad fa-check-circle me-1"></i> Hoàn thành</div>
                                                    <div>
                                                        0
                                                    </div>
                                                </div>
                                            </button>
                                        </div>
                                                                            <div class="col-md-2 col-6">
                                            <button type="button"
                                                class="btn btn-sm btn-light-danger w-100 mb-1 px-3 btnOrderStatus "
                                                data-status="Refunded">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div><i class="fad fa-undo me-1"></i> Hoàn tiền</div>
                                                    <div>
                                                        0
                                                    </div>
                                                </div>
                                            </button>
                                        </div>
                                                                            <div class="col-md-2 col-6">
                                            <button type="button"
                                                class="btn btn-sm btn-light-primary w-100 mb-1 px-3 btnOrderStatus "
                                                data-status="Partial">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div><i class="fad fa-hand-holding-usd me-1"></i> Hoàn 1 phần</div>
                                                    <div>
                                                        0
                                                    </div>
                                                </div>
                                            </button>
                                        </div>
                                                                            <div class="col-md-2 col-6">
                                            <button type="button"
                                                class="btn btn-sm btn-light-secondary w-100 mb-1 px-3 btnOrderStatus "
                                                data-status="Failed">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div><i class="fad fa-times-circle me-1"></i> Thất bại</div>
                                                    <div>
                                                        0
                                                    </div>
                                                </div>
                                            </button>
                                        </div>
                                                                            <div class="col-md-2 col-6">
                                            <button type="button"
                                                class="btn btn-sm btn-light-warning w-100 mb-1 px-3 btnOrderStatus "
                                                data-status="Pause">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div><i class="fad fa-stop me-1"></i> Tạm giừng</div>
                                                    <div>
                                                        0
                                                    </div>
                                                </div>
                                            </button>
                                        </div>
                                                                            <div class="col-md-2 col-6">
                                            <button type="button"
                                                class="btn btn-sm btn-light-danger w-100 mb-1 px-3 btnOrderStatus "
                                                data-status="Canceled">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div><i class="fad fa-ban me-1"></i> Đã huỷ</div>
                                                    <div>
                                                        0
                                                    </div>
                                                </div>
                                            </button>
                                        </div>
                                                                    </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="card-body px-0 py-0">
                    <div class="statistic-table-wrap">
                        <div class="table-responsive">
                            <table class="table table--default text-nowrap table-borderless table-hover table-mb w-100">
                                <thead class="text-uppercase">
                                    <tr>
                                         <th>ID</th>
                                    <th>Thao tác</th>
                                    <th>Mã đơn</th>
                                    <th>Ngày tạo</th>
                                    <th>Link</th>
                                    <th>Số Lượng</th>
                                    <th>Dữ liệu</th>
                                    <th>Tên server</th>
                                    <th>Giá</th>
                                    <th>Server</th>
                                    <th>Tổng tiền</th>
                                    <th>Bắt đầu</th>
                                    <th>Đã tăng</th>
                                    <th>Trạng thái</th>
                                    <th>Ghi chú</th>
                                    <th>Cập nhật</th>
                                    </tr>
                                </thead>
                                <tbody class="fw-normal">
                                     
                                        <tr>
    <td colspan="12">
        <div class="text-center mb-3">
            <svg style="width: 184; height: 152" viewBox="0 0 184 152" xmlns="http://www.w3.org/2000/svg">
                <g fill="none" fill-rule="evenodd">
                    <g transform="translate(24 31.67)">
                        <ellipse fill-opacity=".8" fill="#F5F5F7" cx="67.797" cy="106.89" rx="67.797" ry="12.668"></ellipse>
                        <path d="M122.034 69.674L98.109 40.229c-1.148-1.386-2.826-2.225-4.593-2.225h-51.44c-1.766 0-3.444.839-4.592 2.225L13.56 69.674v15.383h108.475V69.674z" fill="#AEB8C2"></path>
                        <path d="M101.537 86.214L80.63 61.102c-1.001-1.207-2.507-1.867-4.048-1.867H31.724c-1.54 0-3.047.66-4.048 1.867L6.769 86.214v13.792h94.768V86.214z" fill="url(#linearGradient-1)" transform="translate(13.56)"></path>
                        <path d="M33.83 0h67.933a4 4 0 0 1 4 4v93.344a4 4 0 0 1-4 4H33.83a4 4 0 0 1-4-4V4a4 4 0 0 1 4-4z" fill="#F5F5F7"></path>
                        <path d="M42.678 9.953h50.237a2 2 0 0 1 2 2V36.91a2 2 0 0 1-2 2H42.678a2 2 0 0 1-2-2V11.953a2 2 0 0 1 2-2zM42.94 49.767h49.713a2.262 2.262 0 1 1 0 4.524H42.94a2.262 2.262 0 0 1 0-4.524zM42.94 61.53h49.713a2.262 2.262 0 1 1 0 4.525H42.94a2.262 2.262 0 0 1 0-4.525zM121.813 105.032c-.775 3.071-3.497 5.36-6.735 5.36H20.515c-3.238 0-5.96-2.29-6.734-5.36a7.309 7.309 0 0 1-.222-1.79V69.675h26.318c2.907 0 5.25 2.448 5.25 5.42v.04c0 2.971 2.37 5.37 5.277 5.37h34.785c2.907 0 5.277-2.421 5.277-5.393V75.1c0-2.972 2.343-5.426 5.25-5.426h26.318v33.569c0 .617-.077 1.216-.221 1.789z" fill="#DCE0E6"></path>
                    </g>
                    <path d="M149.121 33.292l-6.83 2.65a1 1 0 0 1-1.317-1.23l1.937-6.207c-2.589-2.944-4.109-6.534-4.109-10.408C138.802 8.102 148.92 0 161.402 0 173.881 0 184 8.102 184 18.097c0 9.995-10.118 18.097-22.599 18.097-4.528 0-8.744-1.066-12.28-2.902z" fill="#DCE0E6"></path>
                    <g transform="translate(149.65 15.383)" fill="#FFF">
                        <ellipse cx="20.654" cy="3.167" rx="2.849" ry="2.815"></ellipse>
                        <path d="M5.698 5.63H0L2.898.704zM9.259.704h4.985V5.63H9.259z"></path>
                    </g>
                </g>
            </svg>
        </div>
    </td>
</tr> 
                                     
                                     
                                </tbody>
                            </table>
                            <div class="d-flex justify-content-center">
                                
                            </div>
                        </div> 
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
            </div>
        </div>