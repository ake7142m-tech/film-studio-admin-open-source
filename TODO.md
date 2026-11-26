# TODO — SeriesJeen Admin Studio Production Enhancements

## 1. Bulk publish workflow ใน Admin

- [x] เพิ่มปุ่มเปลี่ยนสถานะหลายรายการเป็น `published` พร้อมกันในหน้าคลังหนังเดิม
- [x] action ต้องรับเฉพาะ IDs ที่ผู้ดูแลเลือก, validate IDs, ใช้ Admin auth + CSRF และมี confirmation ก่อนดำเนินการ
- [x] เปลี่ยนได้เฉพาะรายการที่ยังมีอยู่และไม่ถูก soft-delete; ห้ามเผยแพร่ `archived`/deleted โดยไม่ตั้งใจ และรายการนอก selection ต้องไม่เปลี่ยน
- [x] ตั้ง `published_at` ตาม workflow เดิมและบันทึก audit/ผลลัพธ์ของการเปลี่ยนสถานะ

## 2. Dashboard status counts

- [x] เพิ่มหน้า/ส่วนใน Admin ที่แสดงจำนวน `draft`, `published`, `archived` อย่างชัดเจน
- [x] จำนวนต้องนับจากรายการที่ไม่ถูก soft-delete และลิงก์ไปหน้าคลังหนังพร้อม filter status ได้
- [x] คง layout, สี, template, card และ visual language เดิมทั้งหมด

## 3. API key แยกสำหรับเว็บไซต์ลูกค้า

- [x] ให้ Admin สร้าง client website/application ได้ และออก API key แยกต่อ client
- [x] เก็บเฉพาะ hash, prefix และ metadata ที่จำเป็น; ห้ามเก็บหรือแสดง plaintext key หลังการสร้าง/rotate ครั้งเดียว
- [x] ให้ Admin rotate และ revoke key ได้จากหน้าที่ต้อง login; key ที่ถูก revoke/หมดอายุใช้ไม่ได้ทันที
- [x] ไม่ส่ง SeriesJeen API key ฝั่งเซิร์ฟเวอร์ไปยัง client หรือ public response และไม่เก็บ secret ใน localStorage/source/log

## 4. Per-client rate limit และ API usage

- [x] ทุก request ของ `/api/v1/public/*` ต้อง authenticate ด้วย client key ที่ active และผูกกับ client ที่ถูกต้อง
- [x] ใช้ quota/rate limit ต่อนาทีแยก client และตอบ `429` อย่างสม่ำเสมอเมื่อเกิน quota พร้อม safe rate-limit headers
- [x] บันทึก usage ของแต่ละ client รวม method/path/status/latency/time และผลล้มเหลวที่เกี่ยวข้อง
- [x] usage log ต้องไม่เก็บ plaintext API key, Authorization header หรือ secret ใด ๆ และการบันทึก log ล้มเหลวต้องไม่ทำให้ public API หลักล้ม

## 5. Automatic poster และ episode-link refresh

- [x] refresh ข้อมูล poster/backdrop และ episode links จาก SeriesJeen โดย match source/external ID แบบ idempotent
- [x] refresh ต้องไม่เปลี่ยน draft/published/archived status อัตโนมัติ และต้องไม่เผยแพร่ draft/archived ออก public API
- [x] มี Admin recovery endpoint/command และบันทึกผลสำเร็จ/ล้มเหลวเพื่อดูย้อนหลังได้
- [x] ป้องกันงาน refresh ซ้ำซ้อนด้วย lock และรองรับ retry/error ที่ปลอดภัย

## 6. SeriesJeen scheduled sync

- [x] มี command/application-native scheduler สำหรับ sync/refresh จาก SeriesJeen พร้อม lock, retry และ error log
- [x] ตั้ง schedule ให้ production Autoscale เรียกใช้งานจริง และไม่รันซ้ำโดยไม่มี lockเมื่อมีหลาย instance
- [x] ตรวจสอบสถานะและผลลัพธ์ของ sync ได้จาก database/command output โดยไม่เปิดเผย API key

## 7. Versioned public API

- [x] เพิ่ม API response version ที่ `/api/v1/public/*` โดยมี contract สม่ำเสมอและ reuse logic จาก public series API
- [x] endpoint v1 ครอบคลุม home, platforms, categories, series/search, series detail, episodes และ play ตาม public API เดิม
- [x] v1 ส่งเฉพาะรายการ `published` ที่ไม่ถูก soft-delete; draft และ archived ต้องไม่ปรากฏ
- [x] error response, CORS และ pagination metadata ต้องสม่ำเสมอ และไม่มี internal playback/upstream secret fields

## 8. Tests และ production verification

- [x] มี test proxy success/failure และยืนยันว่า upstream API key ไม่ถูกส่งออก response/log/public client
- [x] มี test bulk publish เฉพาะ IDs ที่อนุญาต, auth/CSRF และไม่เผยแพร่ archived/deleted โดยไม่ตั้งใจ
- [x] มี test draft ไม่ปรากฏใน legacy และ v1 public API
- [x] มี test client key hash/auth/revoke/rotate, per-client rate limit และ usage log ที่ไม่เก็บ plaintext key
- [x] มี test v1 response contract, refresh/sync success/failure/idempotency และ lock-safe behavior
- [x] ก่อน checkpoint/publish ต้องผ่าน `php -l`, `php artisan route:list`, migrations, `php artisan test`, static/build checks และ production endpoint checks
- [x] ต้อง `git fetch origin main`, fast-forward integrate, commit/push ไป `origin/main`, ยืนยัน checkpoint SHA และ explicit publish หลังตรวจครบ
