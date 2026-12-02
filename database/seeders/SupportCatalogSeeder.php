<?php

namespace Database\Seeders;

use App\Models\SupportDepartment;
use App\Models\SupportIssue;
use Illuminate\Database\Seeder;

class SupportCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'Đơn hàng & dịch vụ' => [
                'Đơn hàng chậm xử lý',
                'Đơn hàng thiếu số lượng',
                'Yêu cầu bảo hành / refill',
                'Hủy đơn hoặc hoàn tiền',
            ],
            'Nạp tiền & thanh toán' => [
                'Nạp tiền chưa cộng số dư',
                'Giao dịch thanh toán thất bại',
                'Kiểm tra lịch sử dòng tiền',
            ],
            'Tài khoản & bảo mật' => [
                'Không đăng nhập được',
                'Xác minh email',
                'Mã PIN thanh toán',
                'Xác thực hai lớp',
            ],
            'API & Reseller' => [
                'Kết nối API',
                'Đồng bộ dịch vụ',
                'Lỗi tạo đơn qua API',
                'Child panel',
            ],
            'Hỗ trợ chung' => [
                'Góp ý dịch vụ',
                'Vấn đề khác',
            ],
        ];

        foreach ($catalog as $departmentOrder => $issues) {
            $departmentName = is_string($departmentOrder) ? $departmentOrder : '';
            $department = SupportDepartment::updateOrCreate(
                ['name' => $departmentName],
                ['is_active' => true, 'order' => array_search($departmentName, array_keys($catalog), true) + 1],
            );

            foreach ($issues as $issueOrder => $issueName) {
                SupportIssue::updateOrCreate(
                    ['support_department_id' => $department->id, 'name' => $issueName],
                    ['is_active' => true, 'order' => $issueOrder + 1],
                );
            }
        }
    }
}
