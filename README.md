# Film Studio Admin — Open Source Starter

ต้นแบบ Laravel สำหรับระบบจัดการคลังหนัง/ซีรีส์ พร้อม public storefront player และ API สำหรับเว็บไซต์ลูกค้า โดยคง visual language เดิมของ Film Studio Admin: dark cinema UI, red accent, Bootstrap utilities และ responsive layout สำหรับมือถือ

## ฟีเจอร์หลัก

- Admin login, dashboard และ CRUD หนัง/หมวดหมู่/สมาชิก/เครดิต
- สถานะ `draft` / `published` / `archived` และ bulk publish พร้อม audit trail
- Public watch page ที่ `/watch/{slug}` รองรับ `playback_url`, episodes และ responsive mobile UI
- Client API keys แบบ hash-only, per-client rate limit และ usage logs
- Versioned API ที่ `/api/v1/public/*`
- SeriesJeen server-side proxy และ scheduled media refresh
- Manus durable object storage สำหรับรูปภาพที่อัปโหลดจาก Admin
- PromptPay/โอนธนาคาร และ public read-only APIs

## หน้าเล่นหนังและหน้าตาเว็บ

หน้าเล่นหนังใช้ route `/watch/{slug}` และเปิดได้เฉพาะรายการที่มีสถานะ `published` เท่านั้น ตัวเล่นรองรับ direct video เช่น MP4/WebM/HLS และ iframe player ตามชนิดของลิงก์ พร้อมเลือกตอนได้

UI ใช้โทน dark cinema, สีแดง accent, ฟอนต์ Inter/Chakra Petch/Noto Sans Thai และ responsive breakpoints สำหรับมือถือ แท็บเล็ต และ desktop การแสดงผลอาจต่างเล็กน้อยตาม browser, OS และ viewport

## ความปลอดภัย

ไฟล์ลับและ production credentials ไม่ได้รวมอยู่ใน repository นี้ ให้คัดลอก `.env.example` เป็น `.env` และกำหนดค่าของคุณเอง ห้าม commit `.env`, API keys, passwords, database URLs หรือ presigned storage URLs

SeriesJeen API key และ Manus runtime credentials ต้องอยู่เฉพาะ server-side environment เท่านั้น ห้ามใช้ prefix `VITE_` กับ secret ใด ๆ

## ความต้องการ

- PHP 8.3+
- Composer 2+
- Node.js 22+
- SQLite สำหรับ local tests หรือ MySQL/TiDB สำหรับ production
- PDO MySQL เมื่อ deploy production ด้วย MySQL/TiDB

## ติดตั้ง local

```bash
composer install
cp .env.example .env
php artisan key:generate
npm ci
npm run build
php artisan migrate
php artisan serve
```

เปิดหน้าเล่นหนังได้ที่:

```text
http://127.0.0.1:8000/watch/<movie-slug>
```

เฉพาะรายการที่มีสถานะ `published` เท่านั้นจึงจะเล่นได้

## การใช้ storage

บน Manus WebDev ระบบใช้ Manus Object Storage API และคืน stable path รูปแบบ `/manus-storage/...` หากนำไปรันบน host อื่น ต้องเปลี่ยน storage adapter ใน `app/Support/ManusObjectStorage.php` ให้เข้ากับ object storage ของ host นั้น และตั้งค่า credentials ผ่าน environment เท่านั้น

## Build และทดสอบ

```bash
npm ci
npm run build
vendor/bin/phpunit --configuration phpunit.xml.dist
```

ชุดทดสอบใช้ SQLite in-memory และไม่ควรชี้ไปยัง production database

## Docker

โปรเจกต์มี `Dockerfile` สำหรับ build frontend ด้วย Node 22.23.4 และรัน Laravel/PHP 8.3 พร้อม Apache ใช้ `docker/entrypoint.sh` สำหรับ migration และ scheduler ตาม environment ที่กำหนด

## License

เผยแพร่ภายใต้ MIT License ดูรายละเอียดในไฟล์ `LICENSE`
