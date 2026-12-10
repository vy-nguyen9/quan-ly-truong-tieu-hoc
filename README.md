# HỆ THỐNG QUẢN LÝ TRƯỜNG TIỂU HỌC

## 1. Giới thiệu

Hệ thống quản lý trường tiểu học là ứng dụng web hỗ trợ các hoạt động quản lý và tra cứu thông tin trong môi trường giáo dục tiểu học.

Hệ thống được xây dựng nhằm hỗ trợ giáo viên và học sinh tiếp cận các chức năng liên quan đến hồ sơ, lớp học, thời khóa biểu, điểm số, kết quả học tập và thông báo.

Dự án sử dụng PHP và MySQL, tổ chức mã nguồn theo từng nhóm chức năng và vai trò người dùng.

## 2. Công nghệ sử dụng

| Công nghệ | Vai trò |
|---|---|
| PHP | Xử lý nghiệp vụ phía máy chủ |
| MySQL | Quản lý và lưu trữ dữ liệu |
| HTML | Xây dựng cấu trúc trang web |
| CSS | Thiết kế giao diện |
| JavaScript | Xử lý tương tác phía người dùng |
| AJAX | Trao đổi dữ liệu không cần tải lại toàn bộ trang |
| XAMPP | Môi trường phát triển và chạy ứng dụng cục bộ |

Các thư viện hoặc framework bổ trợ khác cần được xác minh từ mã nguồn.

## 3. Cấu trúc thư mục

```text
project/
│
├── assets/
│   ├── css/                 # Các tệp định dạng giao diện
│   ├── images/              # Logo và hình ảnh giao diện
│   └── js/                  # Các tệp JavaScript
│
├── auth/
│   ├── login.php            # Xử lý đăng nhập
│   └── logout.php           # Xử lý đăng xuất
│
├── config/
│   ├── auth.php             # Xác thực và kiểm tra quyền
│   ├── database.php         # Cấu hình kết nối cơ sở dữ liệu
│   └── session.php          # Quản lý phiên đăng nhập
│
├── includes/
│   ├── header.php           # Thành phần đầu trang
│   ├── sidebar.php          # Thanh điều hướng
│   └── footer.php           # Thành phần cuối trang
│
├── student/                 # Chức năng dành cho học sinh
│   ├── ajax_notifications.php
│   ├── ajax_schedule.php
│   ├── notifications.php
│   ├── profile.php
│   ├── results.php
│   └── schedule_student.php
│
├── teacher/                 # Chức năng dành cho giáo viên
│   ├── grade_subject/       # Nhập và đánh giá kết quả học tập
│   ├── ajax_attendance.php
│   ├── ajax_get_students.php
│   ├── ajax_grade.php
│   ├── ajax_leave_request.php
│   ├── ajax_location.php
│   ├── ajax_notifications.php
│   ├── ajax_transcript.php
│   ├── attendance.php
│   ├── class_list.php
│   ├── index.php
│   ├── leave_request.php
│   ├── notifications.php
│   ├── profile.php
│   ├── schedule.php
│   ├── students.php
│   ├── student_edit.php
│   ├── transcript.php
│   └── transcript_view.php
│
├── uploads/
│   ├── avatars/             # Ảnh đại diện
│   └── signatures/          # Hình ảnh chữ ký
│
├── backup_changes.txt
├── project_tree.txt
└── README.md
```

## 4. Các nhóm chức năng

### 4.1. Xác thực và quản lý phiên

Thư mục `auth/` và `config/` chứa các thành phần liên quan đến đăng nhập, đăng xuất, xác thực người dùng và quản lý phiên làm việc.

### 4.2. Chức năng học sinh

Thư mục `student/` chứa các trang chức năng dành cho học sinh:

- Xem và cập nhật hồ sơ cá nhân.
- Tra cứu kết quả học tập.
- Xem thời khóa biểu.
- Theo dõi thông báo.

### 4.3. Chức năng giáo viên

Thư mục `teacher/` chứa các trang chức năng dành cho giáo viên:

- Trang chính của giáo viên.
- Quản lý danh sách lớp và học sinh.
- Chỉnh sửa thông tin học sinh.
- Điểm danh.
- Nhập và quản lý điểm.
- Đánh giá năng lực và phẩm chất.
- Quản lý đơn xin nghỉ.
- Xem thời khóa biểu.
- Quản lý thông báo.
- Xem và tra cứu học bạ.

### 4.4. Xử lý dữ liệu bất đồng bộ

Các tệp có tiền tố `ajax_` được tổ chức riêng để xử lý những yêu cầu trao đổi dữ liệu bất đồng bộ giữa giao diện và máy chủ.

### 4.5. Tài nguyên giao diện

Thư mục `assets/` lưu trữ tài nguyên giao diện:

- `assets/css/`: CSS cho các trang và chức năng.
- `assets/js/`: JavaScript xử lý tương tác.
- `assets/images/`: Logo và hình ảnh minh họa.

### 4.6. Dữ liệu tải lên

Thư mục `uploads/` lưu trữ các tài nguyên do người dùng tải lên, bao gồm ảnh đại diện và hình ảnh chữ ký.

## 5. Cài đặt và chạy dự án

### Yêu cầu

- XAMPP.
- PHP tương thích với mã nguồn.
- MySQL hoặc MariaDB.
- Trình duyệt web hiện đại.

### Các bước cài đặt

**Bước 1.** Sao chép mã nguồn vào thư mục `htdocs` của XAMPP.

**Bước 2.** Khởi động Apache và MySQL trong XAMPP Control Panel.

**Bước 3.** Truy cập phpMyAdmin để tạo hoặc nhập cơ sở dữ liệu của dự án.

Tên database, cấu trúc bảng và dữ liệu khởi tạo cần được xác định theo cấu hình và tệp SQL thực tế của dự án.

**Bước 4.** Kiểm tra cấu hình kết nối cơ sở dữ liệu trong:

```text
config/database.php
```

**Bước 5.** Truy cập ứng dụng thông qua địa chỉ localhost tương ứng với tên thư mục dự án.

Ví dụ:

```text
http://localhost/ten_thu_muc_du_an/
```

Đường dẫn truy cập chính xác phụ thuộc vào cấu trúc định tuyến và trang khởi chạy thực tế.

## 6. Phân quyền người dùng

Cây thư mục hiện tại thể hiện rõ hai nhóm chức năng:

- Học sinh: thư mục `student/`.
- Giáo viên: thư mục `teacher/`.

Cơ chế phân quyền thực tế được quản lý thông qua các tệp trong `config/`, cần kiểm tra mã nguồn để xác định đầy đủ vai trò, quyền truy cập và các trường hợp ngoại lệ.

## 7. Quy ước tổ chức mã nguồn

- Tổ chức trang theo nhóm chức năng và vai trò người dùng.
- Tách các thành phần giao diện dùng chung vào `includes/`.
- Tách CSS và JavaScript khỏi các trang PHP khi có thể.
- Đặt các chức năng xử lý AJAX trong nhóm tệp riêng.
- Đặt cấu hình kết nối và xác thực trong `config/`.
- Lưu tài nguyên tải lên trong `uploads/`.

## 8. Định hướng phát triển

Các hạng mục dự kiến tiếp tục hoàn thiện:

- Nâng cấp giao diện theo hướng hiện đại, đồng bộ và dễ sử dụng.
- Hoàn thiện bố cục sidebar, header và nội dung chính.
- Chuẩn hóa màu sắc, kiểu chữ và các thành phần giao diện.
- Kiểm tra và khắc phục các vấn đề liên quan đến kết nối cơ sở dữ liệu và truy vấn SQL.
- Rà soát khả năng tương thích giữa các chức năng hiện có sau khi cập nhật giao diện.

Các định hướng trên không đồng nghĩa với việc những chức năng hiện tại cần được viết lại.

## 9. Trạng thái tài liệu

README này được xây dựng dựa trên cấu trúc thư mục và tên tệp hiện có.

Những nội dung cần tiếp tục xác minh từ mã nguồn:

- Phiên bản PHP và các thư viện được sử dụng.
- Tên và cấu trúc cơ sở dữ liệu.
- Danh sách đầy đủ vai trò và quyền hạn.
- Quy trình nghiệp vụ chi tiết.
- Các chức năng đã hoàn thiện, đang phát triển hoặc chưa sử dụng.

Tài liệu sẽ được cập nhật khi có thêm thông tin xác thực từ mã nguồn và cơ sở dữ liệu.