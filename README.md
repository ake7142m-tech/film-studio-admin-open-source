# Film Studio Admin — source package พร้อม local UI assets

แพ็กเกจนี้เป็น snapshot ของระบบหลังบ้าน Film Studio Admin (Laravel 13 / PHP 8.3) ที่สร้างในงานนี้ ประกอบด้วยหน้า login, dashboard, CRUD หนัง/หมวดหมู่/สมาชิก/เครดิต, PromptPay/โอนธนาคาร, read-only API, migrations, Dockerfile และ Vite assets ที่ build แล้ว

## หน้าตาและ assets

หน้า login/admin ใช้ Bootstrap 5.3.3, Bootstrap Icons 1.11.3 และฟอนต์ Inter, Chakra Petch, Noto Sans Thai จากแพ็กเกจ npm ที่ตรึงเวอร์ชันไว้ใน `package-lock.json`; ไม่มี runtime dependency ต่อ Google Fonts หรือ jsDelivr สำหรับ assets เหล่านี้. ZIP รวม `public/build/manifest.json`, CSS/JS ที่ fingerprint แล้ว และไฟล์ฟอนต์ เพื่อให้ host ที่รองรับ Laravel/PHP เสิร์ฟ assets ชุดเดียวกันได้. หากเปลี่ยน source assets ให้รัน `npm ci && npm run build` หรือใช้ Dockerfile ที่ build ด้วย Node 22.23.4.

การคง asset, layout และ typography ช่วยให้หน้าตาคงเดิมข้าม host ได้ แต่ไม่อาจรับประกัน pixel-identical ระหว่าง browser/OS หรือ viewport ที่ต่างกันได้. Netlify ไม่รองรับ Laravel/PHP web runtime ตามเดิม โปรดอ่าน `NETLIFY-DEPLOYMENT.md` ก่อนเลือก host.

## สถานะ snapshot

- นี่คือ source code สำหรับตรวจสอบและพัฒนาต่อ ไม่ใช่เวอร์ชันที่เผยแพร่แล้ว
- Managed MySQL ยังว่าง; ยังไม่ได้รัน migrations หรือ import SQLite demo
- ไม่มีข้อมูลสมาชิก/ธุรกรรม/บัญชี demo หรือ payment configuration อยู่ใน ZIP
- ไม่รวม `.env`, `APP_KEY`, `DATABASE_URL`, Manus API credentials, SQLite database, Git history, Composer/NPM dependencies หรือ credentials ของ host
- รวม `public/build` และ third-party license notices เพื่อให้ใช้ frontend assets ที่ build แล้วได้ทันที
- แอปใช้ Manus Object Storage API สำหรับรูปภาพ; หากรันนอก Manus WebDev ต้องเปลี่ยน storage adapter และตั้งค่าฐานข้อมูล/secret ใหม่
- ต้องตั้ง `APP_KEY` รูปแบบ Laravel ที่ถูกต้องและ Managed MySQL/TLS ให้ host ก่อนเริ่มใช้; ห้ามเก็บ secrets ใน source

## Toolchain และ build

ใช้ PHP 8.3 และ Composer 2 สำหรับ Laravel, Node.js 22.23.4 สำหรับ Vite build และ MySQL ผ่าน PDO MySQL สำหรับ runtime ที่รองรับ PHP โดยตรง. ไฟล์ `.env.example` มีเฉพาะชื่อตัวแปร/ค่า example; ห้ามใส่ production secret ลง Git.

```bash
composer install
npm ci
npm run build
```

อย่ารัน migrations กับฐานข้อมูลจริงจนกว่าจะตั้งค่า MySQL/TLS/APP_KEY อย่างถูกต้อง ตรวจฐานข้อมูลเป้าหมายแล้ว และยืนยันการย้ายข้อมูลแยกต่างหาก.
