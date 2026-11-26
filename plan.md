# SeriesJeen Admin Studio — แผนพัฒนาระบบ Production

## เป้าหมายและข้อจำกัด

ต่อยอดระบบ Laravel 13 + Blade + Bootstrap 5.3.3 เดิมที่ `/home/ubuntu/filmadmin` โดยรักษา layout, สี, template, navigation language และ workflow เดิมทั้งหมด เพิ่มความสามารถสำหรับทำหน้าที่เป็นตัวส่งข้อมูลซีรีส์ให้เว็บไซต์ลูกค้าอย่างปลอดภัย รายการที่ส่งออกต้องเป็น `published` เท่านั้น และห้ามเปิดเผย SeriesJeen API key ฝั่งเซิร์ฟเวอร์ให้ browser หรือเว็บไซต์ลูกค้าเห็น

ระบบใช้ฐานข้อมูล managed ที่แชร์ระหว่าง development/test/production ดังนั้น test ที่เขียนหรือลบข้อมูลต้องถูกออกแบบให้ใช้ transaction/RefreshDatabase อย่างระมัดระวังและไม่ทำลายข้อมูลจริง การเผยแพร่ production ต้องเกิดหลัง syntax, migrations, routes, tests และ endpoint checks ผ่าน และต้อง commit/push ไป `origin/main` ก่อน explicit publish เพราะ `publishing.auto_publish=false`

## แนวทาง implementation

### 1) Publish workflow และ dashboard

เพิ่ม bulk action ในหน้า catalog เดิมเพื่อรับ `movie_ids[]`, validate เป็น integer IDs, เปลี่ยนเฉพาะรายการที่มีอยู่และไม่ถูก soft-deleteเป็น `published`, ตั้ง `published_at` ผ่าน model workflow และบันทึก audit event สำหรับแต่ละรายการที่เปลี่ยนสำเร็จ การ action ต้องอยู่ใต้ `auth:admin`, มี CSRF และ confirmation ชัดเจน จะไม่เปลี่ยน `archived`/deleted รายการโดยไม่ตั้งใจ และไม่ทำให้รายการที่อยู่นอก selection ถูกเผยแพร่

เพิ่มตัวนับ `draft`, `published`, `archived` ใน Dashboard controller/view โดย reuse card/markup/styling เดิม และให้ลิงก์ตัวนับกรองหน้า movies ตาม status ได้

### 2) Client applications, API keys และ usage

สร้าง durable tables/models สำหรับเว็บไซต์ลูกค้า (`client_applications`), key ที่เก็บเฉพาะ SHA-256 hash + prefix/metadata (`client_api_keys`) และ request usage (`api_usage_logs`) โดยไม่เก็บ plaintext key, Authorization header หรือ X-API-Key ใน log/database

ทำ Admin UI ใต้ layout เดิมสำหรับสร้าง client, สร้าง/rotate key, revoke key และดูสถานะ/last-used/usage แบบไม่แสดง secret ซ้ำ plaintext จะแสดงเฉพาะครั้งเดียวใน response/view หลังสร้างหรือ rotate และมีคำเตือนให้คัดลอกทันที

สร้าง middleware ที่อ่าน `X-API-Key` หรือ Bearer token, hash เทียบ active/non-expired key, ผูก request กับ client, ตรวจ per-client requests-per-minute, คืน 401/429 พร้อม safe headers และบันทึก usage ทุก request ของ v1 (รวม error status) โดยจับ exception ของการบันทึก log ไม่ให้ API หลักล้ม

### 3) Versioned public API

เพิ่ม `/api/v1/public/*` ทุก endpoint ของ public series API โดย reuse controller logic เดิม ไม่ duplicate business logic และคง response contract ที่สม่ำเสมอ (`data`, `meta`, safe error shape) การเข้าถึง v1 ต้องใช้ client API key; legacy `/api/public/*` จะคง behavior เดิมเพื่อ backward compatibility แต่ไม่เพิ่ม secret ใด ๆ และทุก endpoint query เฉพาะ `published` ที่ไม่ soft-deleted

### 4) Refresh media และ scheduled sync

เพิ่ม service สำหรับ normalize response ของ SeriesJeen และ refresh poster/backdrop/episodes แบบ idempotent โดย match `source_api + external_id`, update เฉพาะข้อมูล upstream ที่ปลอดภัย, ไม่เปลี่ยน status อัตโนมัติ และบันทึกผลลัพธ์/ข้อผิดพลาดใน `sync_runs`/refresh records เพื่อดูย้อนหลังได้

เพิ่ม Artisan command สำหรับ sync/refresh รายการ SeriesJeen, ใช้ lock (`onOneServer`/`withoutOverlapping`) และ retry/error handling พร้อม schedule ทุก 6 ชั่วโมงใน `routes/console.php` และเริ่ม scheduler worker ใน production entrypoint หลัง migration/seed เพื่อให้ Autoscale instance ทำงานได้จริงโดยไม่รันซ้ำแบบไม่มี lock เพิ่ม Admin endpoint สำหรับ refresh รายการเดียวเพื่อการตรวจสอบและ recovery

### 5) Proxy และ secret boundary

คง SeriesJeen proxy server-side ผ่าน `SeriesJeenClient` ที่อ่าน secret runtime เท่านั้น ตรวจ failure ให้เป็น safe 503 message และเพิ่ม tests ว่า upstream ได้ key เฉพาะ server request, response ที่ส่งออกไม่มี key และ public/v1 response ไม่มี internal fields

## โครงสร้างไฟล์หลัก

- `app/Http/Controllers/Admin/`: bulk publish และ Admin UI สำหรับ client applications/keys
- `app/Http/Controllers/Api/`: public v1, admin refresh และ SeriesJeen proxy
- `app/Http/Middleware/`: client API key authentication, per-client rate limit และ usage logging
- `app/Models/`: `ClientApplication`, `ClientApiKey`, `ApiUsageLog`, `SyncRun`
- `app/Services/`: key issuing, media refresh และ SeriesJeen sync orchestration
- `app/Console/Commands/`: command สำหรับ sync/refresh
- `database/migrations/`: schema แบบ hash-only, index ตาม client/status/time และ sync audit
- `resources/views/`: เพิ่มเฉพาะ controls/cards/pages ที่ใช้ layout เดิม
- `routes/web.php`, `routes/console.php`: route groups, v1 middleware และ scheduler
- `tests/Feature/`: proxy, publish workflow, secret boundary, key lifecycle, quota/logging, v1 contract, refresh/sync
- `docker/entrypoint.sh`: production scheduler process โดยไม่เปลี่ยน HTTP listener เดิม

## Design ที่ต้องรักษา

ใช้ visual language เดิมของระบบหลังบ้าน: Bootstrap cards, table, badge status, dark sidebar และข้อความภาษาไทยเดิม ไม่สร้าง frontend starter ใหม่ ไม่เพิ่มภาพตกแต่งหรือเปลี่ยนสี/typography/layout การโต้ตอบใช้ form/CSRF/confirm แบบเดียวกับ CRUD เดิม ปุ่มหรือการ์ดใหม่ต้องเพิ่มในบริบทเดิมและ responsive ตาม Bootstrap ที่มีอยู่

**Brand essence:** แผงควบคุมคลังซีรีส์ที่ปลอดภัยสำหรับกระจายข้อมูลไปหลายเว็บไซต์ลูกค้า — สุขุม, ตรวจสอบได้, ปลอดภัย

## ผลลัพธ์ที่คาดหวัง

ระบบมี bulk publish ที่ควบคุมได้, dashboard status counts, key แยก client พร้อม rotate/revoke, quota และ usage audit, v1 API contract, refresh/sync ที่ queue/schedule-safe, SeriesJeen proxy ที่ไม่รั่ว secret และ test suite ที่ตรวจ behavior/security ครบ ก่อน checkpoint/publish production
