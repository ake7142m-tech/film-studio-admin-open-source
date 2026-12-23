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
- สมัครสมาชิกพร้อมทดลองใช้ฟรี 14 วัน และสมาชิก 39 บาท/เดือน โดยส่งสลิปให้แอดมินตรวจสอบ
- Member portal, password reset, ประวัติรับชม, ดูต่อจากเดิม และรายการโปรด
- บันทึกข้อผิดพลาดการเล่นวิดีโอจากสมาชิก พร้อมหน้าผู้ดูแลสำหรับตรวจและปิดรายงาน
- บทบาทแอดมิน (เจ้าของระบบ/ผู้จัดการเนื้อหา/ผู้จัดการการชำระเงิน), TOTP 2FA และประวัติการเข้าสู่ระบบ
- ตรวจสอบสลิป/อนุมัติ/ปฏิเสธ/บันทึกคืนเงิน พร้อมรายงานยอดและสถานะ sync บนแดชบอร์ด
- สำรองฐานข้อมูลรายวัน, กู้คืนผ่าน Artisan พร้อม safety backup และแจ้งเตือน SeriesJeen sync ล้มเหลวผ่าน Slack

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

หน้าแคตตาล็อกสาธารณะอยู่ที่ `http://127.0.0.1:8000/browse` สมัครที่ `/member/register` เพื่อทดลอง 14 วัน ส่วนหน้าเล่นหนังและ API playback ต้องมีช่วงทดลอง/สมาชิกที่ยังใช้งานได้ รายการต้องมีสถานะ `published` โดย public catalog APIs ส่งเฉพาะ metadata ไม่เปิดเผย media URL

การต่อสมาชิกคิด 39 บาทต่อเดือน **ยังไม่ตัดเงินหรือเรียกเก็บอัตโนมัติ** สมาชิกโอน/สแกน PromptPay แล้วแนบสลิป แอดมินตรวจและอนุมัติในเมนู “ตรวจสอบค่าสมาชิก” เพื่อเปิดสิทธิ์ 1 เดือน

เพิ่มรายการตอนและคำบรรยายหลายภาษาที่หน้าแก้ไขหนังในช่อง JSON `episodes` ตัวอย่างโครงสร้างอยู่ใต้ช่องดังกล่าว ตัวเล่นรองรับ HLS ผ่าน HLS.js และใช้ browser controls สำหรับคำบรรยาย WebVTT

แอดมินเปิด TOTP ได้ที่เมนู “ความปลอดภัยบัญชี” และกำหนดบทบาทจากหน้าจัดการผู้ดูแล ระบบจะบันทึก login audit โดยเก็บ username เป็น hash; IP และ user agent ใช้สำหรับตรวจสอบเหตุการณ์

## การใช้ storage

บน Manus WebDev ระบบใช้ Manus Object Storage API และคืน stable path รูปแบบ `/manus-storage/...` หากนำไปรันบน host อื่น ต้องเปลี่ยน storage adapter ใน `app/Support/ManusObjectStorage.php` ให้เข้ากับ object storage ของ host นั้น และตั้งค่า credentials ผ่าน environment เท่านั้น

## Build และทดสอบ

```bash
npm ci
npm run build
vendor/bin/phpunit --configuration phpunit.xml.dist
```

ชุดทดสอบใช้ SQLite in-memory และไม่ควรชี้ไปยัง production database

## สำรองและกู้คืนฐานข้อมูล

สร้าง backup แบบบีบอัดใน private storage ด้วย `php artisan db:backup` และกู้คืนด้วยชื่อไฟล์จากคำสั่งนั้นผ่าน `php artisan db:restore <filename>` คำสั่ง restore จะถามยืนยันและสร้าง safety backup ก่อนแทนที่ข้อมูล

คำสั่งรองรับ SQLite และ MySQL; สำหรับ production ให้ตั้ง `DB_BACKUP_DISK=s3` เพื่อใช้ S3 private bucket หรือเก็บ local backup บน persistent volume ก่อนเปิด scheduler สำรองข้อมูลรายวัน ไฟล์ backup มีข้อมูลส่วนบุคคลและต้องจำกัดสิทธิ์เข้าถึง

## Docker

โปรเจกต์มี `Dockerfile` สำหรับ build frontend ด้วย Node 22.23.4 และรัน Laravel/PHP 8.3 พร้อม Apache ใช้ `docker/entrypoint.sh` สำหรับ migration และ scheduler ตาม environment ที่กำหนด

## License

เผยแพร่ภายใต้ MIT License ดูรายละเอียดในไฟล์ `LICENSE`
