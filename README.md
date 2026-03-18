# F1 2026 Standing Management System 🏎️

ระบบจัดการคะแนนและอันดับการแข่งขันฟอร์มูล่าวัน (F1) ฤดูกาล 2026 พัฒนาด้วย PHP และ MySQL

## 🌟 Features
- **User Authentication:** ระบบ Login / Register สำหรับสมาชิก
- **Admin Panel:** แอดมินสามารถ เพิ่ม (Create), แก้ไข (Edit) และลบ (Delete) ข้อมูลการแข่งขันได้
- **Driver Profiles:** แสดงรายละเอียดข้อมูลนักแข่ง
- **Dynamic Standings:** คำนวณอันดับคะแนนแบบ Real-time จากฐานข้อมูล

## 🛠️ Tech Stack
- **Backend:** PHP (Native)
- **Database:** MySQL (MariaDB)
- **Frontend:** HTML5, CSS3 (Custom Styling)
- **Tools:** VS Code, XAMPP

## 🚀 How to Install
1. Clone repository นี้ลงในเครื่อง (โฟลเดอร์ htdocs ของ XAMPP)
2. สร้างฐานข้อมูล MySQL ชื่อ `f1_2026_db`
3. Import ไฟล์ SQL (ถ้าคุณมีไฟล์ .sql ให้ระบุชื่อตรงนี้) เข้าไปในฐานข้อมูล
4. ไปที่โฟลเดอร์ `config/`
5. Copy ไฟล์ `db_connect.php.example` และเปลี่ยนชื่อเป็น `db_connect.php`
6. แก้ไขค่าการเชื่อมต่อฐานข้อมูลใน `db_connect.php` ให้ตรงกับเครื่องของคุณ

## 📁 Project Structure
- `auth/`: ระบบยืนยันตัวตน
- `config/`: ไฟล์ตั้งค่าฐานข้อมูล
- `races/`: ระบบจัดการข้อมูลการแข่งขัน (CRUD)
- `style.css`: ไฟล์จัดการดีไซน์ทั้งหมด