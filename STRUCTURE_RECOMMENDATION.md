# 📁 Khuyến Nghị Cấu Trúc Dự Án - Real Estate Market

## Hiện Tại (Khó Bảo Trì)
```
web/
  admin/
    properties.html        ← Tất cả CRUD + logic chung
    users.html
    approvals.html
  client/
    listings.html          ← View-only (nhưng code pha trộn)
    auth/
```

## Khuyến Nghị (Dễ Bảo Trì)
```
web/
  admin/
    css/
      style.css
    js/
      common.js              ← Hàm chung (auth, modal, API)
      dashboard.js           ← Dashboard logic
      properties/
        list.js              ← Xem danh sách
        create.js            ← Tạo mới
        edit.js               ← Sửa
        delete.js             ← Xóa
        filters.js            ← Bộ lọc
      users/
        list.js
        create.js
        edit.js
        delete.js
      approvals/
        list.js              ← Duyệt/Từ chối
    pages/
      dashboard.html         ← Chỉ HTML
      properties.html
      users.html
      approvals.html
    
  client/
    css/
      style.css
    js/
      auth.js                ← Đăng nhập/Đăng ký
      listings/
        filters.js           ← Lọc bất động sản
        display.js           ← Hiển thị
        details.js           ← Xem chi tiết
      products/
        list.js              ← Danh sách bán
        create.js            ← Tạo mới
        edit.js              ← Sửa
        delete.js            ← Xóa
    pages/
      listings.html          ← Chỉ HTML
      products.html
      auth/
        login.html
        register.html
```

## Lợi Ích

✅ **Dễ Bảo Trì**: Mỗi tính năng ở file riêng
✅ **Dễ Tìm**: JavaScript tổ chức rõ ràng
✅ **Dễ Thay Đổi**: Sửa 1 tính năng không ảnh hưởng tính năng khác
✅ **Tái Sử Dụng**: Chia sẻ code chung dễ dàng
✅ **Mở Rộng**: Thêm tính năng mới không lộn xộn

## Ví Dụ Refactor `admin/properties.html`

### Bây Giờ (Mọi thứ trong 1 file)
```javascript
// 850+ dòng code
function loadProperties() {...}
function displayProperties() {...}
function openCreatePropertyModal() {...}
function editProperty() {...}
function deleteProperty() {...}
function filterPriceDropdown() {...}
function filterLocationDropdown() {...}
// ...tất cả hỗn độn
```

### Sau Refactor
```
admin/pages/properties.html (chỉ HTML, ~100 dòng)
admin/js/properties/list.js (loadProperties, displayProperties)
admin/js/properties/create.js (openCreatePropertyModal, form submit)
admin/js/properties/edit.js (editProperty, fill form)
admin/js/properties/delete.js (deleteProperty)
admin/js/properties/filters.js (filterPriceDropdown, filterLocationDropdown, etc)
admin/js/common.js (auth check, API helpers, modal)
```

## Bước Tiếp Theo

**Phase 1**: Tách CRUD logic ra khỏi HTML
**Phase 2**: Tổ chức JavaScript theo folder
**Phase 3**: Tạo shared utilities/helpers
**Phase 4**: Refactor client theo cấu trúc tương tự

## Ghi Chú
- HTML files chỉ chứa structure + DOM elements
- Tất cả JavaScript logic ở file .js riêng  
- common.js chứa: auth check, API helpers, dropdown logic
- CRUD files chứa: specific operations

Điều này giúp dự án dễ scale và maintain khi tăng complexity!
