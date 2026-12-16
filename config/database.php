<?php

// $conn = new mysqli(
//     "100.113.218.15",
//     "b2404930",
//     "ct252e_b2404930",
//     "ct252e_quan_ly_truong_tieu_hoc",
//     3306
// );

$conn = new mysqli(
    "localhost",
    "root",
    "",
    "ct252e_htqltth",
    3306
);


if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

// else die("Thành công!");

$conn->set_charset("utf8mb4");

/**
 * Kiểm tra đồng thời trùng CCCD, SĐT, Email với người dùng khác trong bảng nguoi_dung.
 * Trả về mảng ['errors' => [...], 'fields' => [...]] chứa tất cả lỗi tìm thấy.
 */
function checkDuplicateUserFields(mysqli $conn, ?string $so_cccd, ?string $sdt, ?string $email, string $exclude_user_id = ''): array
{
    $errors = [];
    $fields = [];

    $conditions = [];
    $params = [];
    $types = '';

    if ($so_cccd !== null && $so_cccd !== '') {
        $conditions[] = "so_cccd = ?";
        $params[] = $so_cccd;
        $types .= 's';
    }
    if ($sdt !== null && $sdt !== '') {
        $conditions[] = "sdt = ?";
        $params[] = $sdt;
        $types .= 's';
    }
    if ($email !== null && $email !== '') {
        $conditions[] = "LOWER(email) = ?";
        $params[] = mb_strtolower($email, 'UTF-8');
        $types .= 's';
    }

    if (empty($conditions)) {
        return ['errors' => [], 'fields' => []];
    }

    $sql = "SELECT so_cccd, sdt, LOWER(email) AS email FROM nguoi_dung WHERE (" . implode(" OR ", $conditions) . ")";
    if ($exclude_user_id !== '') {
        $sql .= " AND ma_nguoi_dung != ?";
        $params[] = $exclude_user_id;
        $types .= 's';
    }

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $dupCccd = false;
    $dupSdt = false;
    $dupEmail = false;

    while ($row = mysqli_fetch_assoc($res)) {
        if ($so_cccd !== null && $so_cccd !== '' && $row['so_cccd'] === $so_cccd) {
            $dupCccd = true;
        }
        if ($sdt !== null && $sdt !== '' && $row['sdt'] === $sdt) {
            $dupSdt = true;
        }
        if ($email !== null && $email !== '' && $row['email'] === mb_strtolower($email, 'UTF-8')) {
            $dupEmail = true;
        }
    }

    if ($dupCccd) {
        $errors[] = "Số CCCD / định danh này đã tồn tại trên hệ thống!";
        $fields[] = 'so_cccd';
    }
    if ($dupSdt) {
        $errors[] = "Số điện thoại này đã tồn tại trên hệ thống, vui lòng nhập số khác!";
        $fields[] = 'sdt';
    }
    if ($dupEmail) {
        $errors[] = "Địa chỉ email này đã được sử dụng bởi tài khoản khác!";
        $fields[] = 'email';
    }

    return ['errors' => $errors, 'fields' => $fields];
}

/**
 * Dự phòng nếu vẫn phát sinh lỗi SQL trong lúc execute
 */
function formatDbError(Throwable $e): array
{
    $rawMsg = $e->getMessage();
    $code = $e->getCode();

    if ($code == 1062 || stripos($rawMsg, 'Duplicate entry') !== false) {
        if (strpos($rawMsg, 'uq_nd_sdt') !== false) {
            return [
                'message' => "Số điện thoại này đã tồn tại trên hệ thống, vui lòng nhập số khác!",
                'fields'  => ['sdt']
            ];
        }
        if (strpos($rawMsg, 'uq_nd_email') !== false) {
            return [
                'message' => "Địa chỉ email này đã được sử dụng bởi tài khoản khác!",
                'fields'  => ['email']
            ];
        }
        if (strpos($rawMsg, 'uq_nd_cccd') !== false) {
            return [
                'message' => "Số CCCD / định danh này đã tồn tại trên hệ thống!",
                'fields'  => ['so_cccd']
            ];
        }
        return [
            'message' => "Thông tin cá nhân (CCCD, SĐT hoặc Email) bị trùng với người dùng khác!",
            'fields'  => []
        ];
    }

    return [
        'message' => "Lỗi: " . htmlspecialchars($rawMsg),
        'fields'  => []
    ];
}
?>