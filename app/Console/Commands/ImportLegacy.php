<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\Student;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ImportLegacy extends Command
{
    protected $signature = 'legacy:import
                            {source : myshop | ci | students | laravel}
                            {--database= : Name of the old MySQL database (defaults depend on the source)}';

    protected $description = 'Import data from one of the old projects into the unified tables';

    private const DEFAULT_DB = ['myshop' => 'db_std_shop', 'students' => 'student_management'];

    /** @var list<string> */
    private array $resetRequired = [];

    public function handle(): int
    {
        $source = $this->argument('source');
        if (!in_array($source, ['myshop', 'ci', 'students', 'laravel'], true)) {
            $this->error('source must be one of: myshop, ci, students, laravel');
            return self::FAILURE;
        }

        $database = $this->option('database') ?: (env('LEGACY_DB_DATABASE') ?: (self::DEFAULT_DB[$source] ?? ''));
        if ($database === '') {
            $this->error('Pass --database=<old database name> (or set LEGACY_DB_DATABASE in .env).');
            return self::FAILURE;
        }

        config(['database.connections.legacy.database' => $database]);
        DB::purge('legacy');

        try {
            DB::connection('legacy')->getPdo();
        } catch (\Throwable $e) {
            $this->error("Cannot connect to legacy database '{$database}': " . $e->getMessage());
            return self::FAILURE;
        }

        DB::transaction(fn () => match ($source) {
            'myshop' => $this->importMyshop(),
            'ci' => $this->importCodeIgniter(),
            'students' => $this->importStudents(),
            'laravel' => $this->importLaravelAdmins(),
        });

        if ($this->resetRequired) {
            $this->warn('These accounts got a random temporary password (old md5 hashes cannot be reused). Reset them in the admin panel:');
            foreach ($this->resetRequired as $u) {
                $this->line("  - {$u}");
            }
        }

        $this->info('Import finished. Copy the old image files into storage/app/public/uploads/<module>/ (see README).');
        return self::SUCCESS;
    }

    // ------------------------------------------------------------ sources

    private function importMyshop(): void
    {
        $this->requireTables(['tbl_type', 'tbl_product', 'tbl_admin']);
        $db = DB::connection('legacy');

        $typeMap = [];
        foreach ($db->table('tbl_type')->get() as $t) {
            $typeMap[$t->t_id] = Category::firstOrCreate(['name' => trim($t->t_name)])->id;
        }
        $this->info('categories: ' . count($typeMap));

        $n = 0;
        foreach ($db->table('tbl_product')->get() as $p) {
            $row = Product::firstOrCreate(
                ['name' => $p->p_name, 'category_id' => $typeMap[$p->t_id] ?? null],
                [
                    'detail' => $p->p_detial,
                    'price' => $p->p_price,
                    'unit' => $p->p_unit ?: null,
                    'image' => $this->imagePath('products', $p->p_img1),
                    'views' => (int) $p->p_view,
                ]
            );
            $n += (int) $row->wasRecentlyCreated;
        }
        $this->info("products: {$n}");

        // myshop stored passwords in plain text, so they can be re-hashed properly here.
        $n = 0;
        foreach ($db->table('tbl_admin')->get() as $a) {
            if (Admin::where('username', $a->admin_user)->exists()) {
                continue;
            }
            Admin::create(['name' => $a->admin_name, 'username' => $a->admin_user, 'password' => $a->admin_pass]);
            $n++;
        }
        $this->info("admins: {$n} (plain-text passwords were hashed)");
    }

    private function importCodeIgniter(): void
    {
        $this->requireTables(['imgtype', 'img', 'tb_admin']);
        $db = DB::connection('legacy');

        $typeMap = [];
        foreach ($db->table('imgtype')->get() as $t) {
            $typeMap[$t->imgtype_id] = Category::firstOrCreate(
                ['name' => trim((string) $t->imgtype_name)],
                ['image' => $this->imagePath('categories', $t->typeimg)]
            )->id;
        }
        $this->info('categories: ' . count($typeMap));

        $n = 0;
        foreach ($db->table('img')->get() as $p) {
            $row = Product::firstOrCreate(
                ['name' => (string) $p->img_name, 'category_id' => $typeMap[$p->imgtype_id] ?? null],
                [
                    'detail' => $p->img_detail,
                    'price' => $p->img_price ?? 0,
                    'image' => $this->imagePath('products', $p->img),
                ]
            );
            $n += (int) $row->wasRecentlyCreated;
        }
        $this->info("products: {$n}");

        // md5 hashes cannot be converted, so these admins must have their password reset.
        $n = 0;
        foreach ($db->table('tb_admin')->get() as $a) {
            if (Admin::where('username', $a->username)->exists()) {
                continue;
            }
            Admin::create(['name' => $a->admin_name, 'username' => $a->username, 'password' => Str::random(24)]);
            $this->resetRequired[] = $a->username;
            $n++;
        }
        $this->info("admins: {$n}");

        if (Schema::connection('legacy')->hasTable('userdetail')) {
            $n = 0;
            foreach ($db->table('userdetail')->get() as $u) {
                if (!$u->username || Member::where('username', $u->username)->exists()) {
                    continue;
                }
                $email = $u->email ?: null;
                if ($email && Member::where('email', $email)->exists()) {
                    $email = null; // keep the unique index happy
                }
                Member::create([
                    'name' => (string) $u->name,
                    'lastname' => $u->lastname,
                    'birthday' => $u->brithday && $u->brithday !== '0000-00-00' ? $u->brithday : null,
                    'gender' => [1 => 'male', 2 => 'female'][(int) $u->gender] ?? null,
                    'address' => $u->address,
                    'email' => $email,
                    'phone' => $u->tel,
                    'username' => $u->username,
                    'password' => $u->password ?: Str::random(24), // old value was plain text -> hashed by the model
                ]);
                $n++;
            }
            $this->info("members: {$n} (plain-text passwords were hashed)");
        }
    }

    private function importStudents(): void
    {
        $this->requireTables(['students']);

        $n = 0;
        foreach (DB::connection('legacy')->table('students')->orderBy('id')->get() as $s) {
            if (Student::where('student_code', $s->student_code)->orWhere('email', $s->email)->exists()) {
                continue;
            }
            Student::create([
                'student_code' => $s->student_code,
                'first_name' => $s->first_name,
                'last_name' => $s->last_name,
                'email' => $s->email,
                'phone' => $s->phone,
                'sex' => $s->sex,
                'grade' => $s->grade,
                'date_of_birth' => $s->date_of_birth,
                'address' => $s->address,
            ]);
            $n++;
        }
        $this->info("students: {$n}");
    }

    private function importLaravelAdmins(): void
    {
        $this->requireTables(['tbl_admin']);

        $n = 0;
        foreach (DB::connection('legacy')->table('tbl_admin')->get() as $a) {
            if (Admin::where('username', $a->username)->exists()) {
                continue;
            }
            // Already bcrypt: insert directly so the hash is kept untouched.
            DB::table('admins')->insert([
                'name' => $a->name,
                'phone' => $a->phone ?: null,
                'username' => $a->username,
                'password' => $a->password,
                'created_at' => $a->dateCreate ?? now(),
                'updated_at' => now(),
            ]);
            $n++;
        }
        $this->info("admins: {$n} (bcrypt hashes kept, existing passwords still work)");
    }

    // ------------------------------------------------------------ helpers

    private function requireTables(array $tables): void
    {
        foreach ($tables as $t) {
            if (!Schema::connection('legacy')->hasTable($t)) {
                throw new \RuntimeException("Table '{$t}' not found in the legacy database - wrong --database or source?");
            }
        }
    }

    private function imagePath(string $module, ?string $file): ?string
    {
        $file = $file ? basename(str_replace('\\', '/', $file)) : '';
        return $file === '' ? null : "uploads/{$module}/{$file}";
    }
}
