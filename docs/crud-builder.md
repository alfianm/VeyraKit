# CRUD Builder — Web-based Feature Scaffolder

> Builder visual untuk men-generate fitur CRUD lengkap (migration, model, controller, request, policy, Inertia/React page, route, menu, permission) **dari UI web**, tanpa harus menulis kode manual seperti di Filament. Output-nya adalah **kode asli** yang masuk ke filesystem dan tetap bisa dimodifikasi developer kapan saja.

---

## 1. Tujuan & Filosofi

### Tujuan utama
- **One-shot scaffolding via UI**: developer/admin internal bikin satu resource baru (misal "Products", "Articles", "Invoices") dalam satu wizard, lalu fitur tersebut langsung jalan di aplikasi tanpa restart manual yang berat.
- **Code generation, bukan runtime engine**: builder me-render template stub → menulis file PHP/TSX ke filesystem → menjalankan `php artisan migrate` → menulis entry di `routes/web.php` + sidebar.
- **Hasil ramah maintenance**: file yang di-generate mengikuti konvensi project yang sudah ada (Controller class, FormRequest, Policy, Inertia React page, Wayfinder typed routes). Developer bisa lanjut edit manual tanpa "lock-in" ke builder.
- **Sumber kebenaran tetap di kode**, bukan di database. DB hanya menyimpan **metadata** untuk keperluan re-edit lewat builder (lihat §4).

### Non-tujuan (v1)
- Multi-tenant resource (tiap tenant punya resource sendiri).
- Visual page builder lengkap (drag-drop tata letak).
- Workflow/automation builder (trigger, action, scheduler).
- End-user non-teknis sebagai pengguna utama — v1 ditargetkan untuk **developer/admin internal**.
- Custom business logic generator (validasi kompleks, side effect) — silakan ditulis manual di file hasil generate.

### Inspirasi
- **Filament Resources**: konsep "Resource = Model + Form + Table + Pages" → diadopsi sebagai unit utama builder.
- **Laravel Nova Resources**: konvensi field types & rules.
- **Strapi/Directus**: UX wizard untuk content type, tapi tanpa runtime DB-driven.

---

## 2. Stack Alignment

Project ini sudah pakai:

| Layer | Stack |
|---|---|
| Backend | Laravel 13, PHP 8.3 |
| Frontend | Inertia 3 + React 19 + TypeScript |
| Routing typing | `laravel/wayfinder` |
| Permission | `spatie/laravel-permission` |
| UI kit | shadcn/ui (Radix + Tailwind 4) |
| Auth | Laravel Fortify |
| Testing | Pest 4 |
| Formatting | Pint (PHP), Prettier + ESLint (TS) |

Builder **harus** menghasilkan kode yang konsisten dengan konvensi di atas. Contoh acuan: `app/Http/Controllers/UserController.php`, `app/Models/MediaAsset.php`, `resources/js/pages/users/form.tsx`, dan struktur route `users` di `routes/web.php`.

---

## 3. High-level User Flow

Builder diakses di route `/builder` (middleware `auth + verified + permission:manage builder`).

### 3.1. Wizard flow (membuat resource baru)

```
[Step 1] Resource Info
   - Display name (e.g. "Product")
   - Plural display name (e.g. "Products")
   - Table name (auto-suggest: products)
   - Route key + URL prefix (auto-suggest: products → /products)
   - Soft delete? (toggle)
   - Timestamps? (default: on)
   - Icon (lucide-react picker)

[Step 2] Fields
   - Tambah field satu per satu:
     - Name (column name, snake_case)
     - Label (UI label)
     - Type (lihat §6 untuk daftar tipe)
     - Konfigurasi spesifik tipe (length, default, options, related model, dll.)
     - Validasi (required, unique, min, max, regex, custom rules)
     - Nullable? Indexed? Sortable di table? Searchable?
     - Tampil di list? Tampil di form? Tampil di detail?
   - Drag-reorder field
   - Preview migration SQL (read-only)

[Step 3] Relations
   - belongsTo, hasMany, belongsToMany
   - Pilih model target (dari list builder-managed + existing models)
   - Foreign key naming, display field (untuk dropdown/select)

[Step 4] Menu & Navigation
   - Parent menu group (atau buat baru)
   - Posisi (urutan)
   - Icon, label
   - Visibility (permission-gated otomatis)

[Step 5] Permissions
   - Auto-generate 4 permission: view {plural}, create {plural}, edit {plural}, delete {plural}
   - Pilih role yang langsung diberi akses (admin biasanya auto-grant)

[Step 6] Review & Generate
   - Diff preview: file-file apa saja yang akan ditulis/diubah
   - Tombol "Generate" → kirim ke backend
   - Progress real-time (tahapan: write files → run migration → register route → seed permission → clear cache)
   - Jika error di tahap mana pun → rollback (lihat §10)
```

### 3.2. Edit flow (mengubah resource yang sudah di-generate)

- List semua resource yang di-build → klik salah satu → wizard yang sama tapi pre-filled dari **metadata** (lihat §4).
- Perubahan field menghasilkan **migration baru** (`alter_*_table.php`), bukan mengedit migration lama.
- Perubahan menu/permission langsung di-apply tanpa migration.
- Conflict detection: jika file PHP/TSX hasil generate sudah dimodifikasi developer secara manual (hash mismatch), tampilkan warning dan **minta konfirmasi** sebelum overwrite (lihat §10).

### 3.3. Delete flow

- Soft option: nonaktifkan menu + route + permission, tapi tabel & file tetap ada.
- Hard option: drop tabel (migration `drop_*_table.php`) + hapus semua file generated + revoke permission. Confirm modal dengan ketik nama resource.

---

## 4. Metadata Storage

Walau output utama adalah kode, builder butuh menyimpan **metadata** definisi resource untuk:
- Re-render wizard saat user mengedit resource.
- Track file mana saja yang di-generate (untuk delete & conflict detection).
- Track checksum file generated (untuk deteksi modifikasi manual).

### Tabel `builder_resources`
| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint, PK | |
| name | string (snake_case) | Unik. Contoh: `product`. |
| display_name | string | "Product" |
| plural_display_name | string | "Products" |
| table_name | string | "products" |
| route_prefix | string | "products" |
| icon | string | nama lucide icon |
| options | json | `{ soft_delete: true, timestamps: true, searchable: ["name"], ... }` |
| menu_id | FK → builder_menus | nullable |
| created_by | FK → users | |
| created_at, updated_at | timestamp | |

### Tabel `builder_fields`
| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint, PK | |
| resource_id | FK → builder_resources | |
| name | string | column name |
| label | string | |
| type | string | enum: lihat §6 |
| config | json | type-specific config (length, options, related_model_id, ...) |
| validation | json | `{ required: true, unique: false, min: 3, ... }` |
| flags | json | `{ in_list: true, in_form: true, in_detail: true, searchable: false, sortable: true, nullable: false, indexed: false }` |
| order | int | drag-reorder |
| created_at, updated_at | timestamp | |

### Tabel `builder_relations`
| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint, PK | |
| resource_id | FK → builder_resources | |
| type | string | `belongs_to`, `has_many`, `belongs_to_many` |
| related_resource_id | FK → builder_resources | nullable; bisa juga external model |
| related_model_class | string | jika related ke model non-builder (e.g. `App\Models\User`) |
| foreign_key | string | |
| local_key | string | |
| display_field | string | untuk select option label |
| pivot_table | string | nullable, untuk M2M |
| config | json | |

### Tabel `builder_menus`
| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint, PK | |
| parent_id | FK → builder_menus | nullable (root) |
| label | string | |
| icon | string | |
| order | int | |
| permission | string | nullable; jika ada → menu hanya tampil bila user punya permission |
| route_name | string | nullable; jika kosong → cuma group |
| is_builder_generated | bool | true bila berasal dari resource builder |
| is_locked | bool | true untuk core menu (Dashboard, Users, Access Control, dll). Tidak bisa di-rename/reorder/delete via UI builder. Di-seed sekali lewat `CoreMenuSeeder`. |

### Tabel `builder_generated_files`
| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint, PK | |
| resource_id | FK → builder_resources | nullable (some files tanpa resource, e.g. menu update) |
| path | string | path relatif dari project root |
| checksum_at_generation | string | sha256 isi file saat di-generate |
| stub_used | string | nama stub template yang dipakai |
| created_at, updated_at | timestamp | |

> Tabel-tabel ini dibuat lewat migration biasa, terpisah dari tabel-tabel hasil builder.

---

## 5. UI Komponen (Inertia React)

Semua di bawah `resources/js/pages/builder/`:

```
builder/
├── index.tsx                # List semua resource + tombol "New Resource"
├── wizard/
│   ├── index.tsx            # Container wizard (state machine 6 step)
│   ├── step-info.tsx        # Step 1
│   ├── step-fields.tsx      # Step 2 (dengan FieldEditor)
│   ├── step-relations.tsx   # Step 3
│   ├── step-menu.tsx        # Step 4
│   ├── step-permissions.tsx # Step 5
│   └── step-review.tsx      # Step 6 (diff preview + generate)
├── components/
│   ├── field-editor.tsx     # Form per field (type-driven UI)
│   ├── field-list.tsx       # Drag-reorder list (dnd-kit)
│   ├── type-picker.tsx      # Select field type dengan icon
│   ├── migration-preview.tsx# Read-only SQL preview
│   ├── diff-preview.tsx     # File diff per file yang akan ditulis
│   └── generate-progress.tsx# Streaming progress (lihat §8)
└── menus/
    ├── index.tsx            # Manage menu tree
    └── menu-form.tsx        # Add/edit menu item
```

State wizard pakai `useReducer` (atau Zustand kalau sudah kompleks). Submit per step ke endpoint `POST /builder/draft` agar progress tersimpan (bisa lanjut nanti).

---

## 6. Field Types

Setiap field type punya:
- Tampilan input di form (React component).
- Tampilan cell di table.
- Tipe kolom migration (`->string()`, `->integer()`, dll).
- Default validation rules.
- Cast di model.

| Type | Migration | Form input | Table cell | Cast |
|---|---|---|---|---|
| `string` | `string(length)` | `<input>` | text | string |
| `text` | `text()` | `<textarea>` | truncated text | string |
| `integer` | `integer()` | `<input type=number>` | number | int |
| `decimal` | `decimal(p,s)` | `<input type=number step>` | formatted number | decimal |
| `boolean` | `boolean()` | `<Switch>` (shadcn) | badge yes/no | bool |
| `date` | `date()` | `<DatePicker>` | formatted date | date |
| `datetime` | `dateTime()` | `<DateTimePicker>` | formatted dt | datetime |
| `select` | `string` (enum stored as string) | `<Select>` options static | badge | string |
| `relation_belongs_to` | `foreignId().constrained()` | `<Combobox>` async dari relasi | display_field | — |
| `file` | `string` (path) | `<FileUpload>` single | link/download | string |
| `image` | `string` (path) | `<ImageUpload>` (preview) | thumbnail | string |
| `multi_file` | `json` (array of paths) | `<FileUpload multiple>` | count badge | array |
| `rich_text` | `longText()` | `<RichTextEditor>` (TipTap atau similar) | stripped excerpt | string |
| `json` | `json()` | `<JsonEditor>` (Monaco / textarea) | `<pre>` truncated | array/object |

Setiap field type punya **config schema** sendiri yang divalidasi di backend sebelum simpan ke `builder_fields.config`. Contoh `select`:

```json
{
  "options": [
    { "value": "draft", "label": "Draft" },
    { "value": "published", "label": "Published" }
  ],
  "default": "draft"
}
```

Validasi per field disimpan terpisah di `builder_fields.validation`:

```json
{
  "required": true,
  "unique": false,
  "min": 3,
  "max": 255,
  "regex": null,
  "custom_rules": []
}
```

> Upload (`file`, `image`, `multi_file`) memanfaatkan `MediaAsset` model yang sudah ada di project. Generator akan otomatis pakai konvensi yang sama (lihat `app/Models/MediaAsset.php` dan `MediaAssetController`).

---

## 7. Code Generation

### 7.1. File yang di-generate per resource

Misal resource `Product` dengan plural `Products`:

| File | Stub template | Catatan |
|---|---|---|
| `database/migrations/{ts}_create_products_table.php` | `migration.create.stub` | timestamp prefix unik |
| `app/Models/Product.php` | `model.stub` | dengan `$fillable`, casts, relasi, SoftDeletes opsional |
| `app/Http/Controllers/ProductController.php` | `controller.stub` | resource controller; index/create/store/edit/update/destroy |
| `app/Http/Requests/StoreProductRequest.php` | `request.store.stub` | rules dari `builder_fields.validation` |
| `app/Http/Requests/UpdateProductRequest.php` | `request.update.stub` | |
| `app/Policies/ProductPolicy.php` | `policy.stub` | mapping ke 4 permission |
| `database/factories/ProductFactory.php` | `factory.stub` | optional (flag di builder) |
| `database/seeders/ProductSeeder.php` | `seeder.stub` | optional |
| `resources/js/pages/products/index.tsx` | `page.index.stub` | data table (pakai existing pattern di `users/index.tsx`) |
| `resources/js/pages/products/create.tsx` | `page.create.stub` | wrapper of form.tsx |
| `resources/js/pages/products/edit.tsx` | `page.edit.stub` | |
| `resources/js/pages/products/form.tsx` | `page.form.stub` | form per field type, **uncontrolled inputs** + Inertia `errors` prop (server-side validation only, ikut pattern `pages/users/form.tsx`) |
| `resources/js/pages/products/columns.tsx` | `page.columns.stub` | column defs untuk table |
| `resources/js/types/product.ts` | `types.stub` | TS type dari schema (tanpa Zod, sesuai keputusan §13) |
| `tests/Feature/ProductTest.php` | `test.feature.stub` | CRUD happy path + permission |

### 7.2. File yang **di-edit** (bukan di-generate ulang)

| File | Cara edit |
|---|---|
| `routes/web.php` | Append blok route (dikelilingi marker comment `// builder:start product` / `// builder:end product` untuk delete handling). |
| Sidebar menu (DB-driven) | Insert row baru ke `builder_menus` dengan `is_builder_generated = true`. Sidebar otomatis baca via Inertia shared prop (lihat Phase 0). |
| Permission seeder atau langsung DB | Insert 4 permission via `Permission::firstOrCreate`. |
| Activity log | Insert ke `activity_logs` (auto via observer/listener) — log siapa generate apa, kapan. |

### 7.3. Stub locations

Disimpan di `stubs/builder/` (project root). Semua stub pakai placeholder `{{ Name }}`, `{{ name }}`, `{{ names }}`, `{{ table }}`, `{{ fields }}`, dst. Stub bisa di-override developer per project.

### 7.4. Generation pipeline

```
1. Validate metadata (config schema per field type, no reserved names, table belum ada)
2. Render semua file ke memory (belum ditulis ke disk)
3. Dry-run check: konflik nama file existing? → abort
4. Begin DB transaction:
   a. Insert builder_resources + builder_fields + builder_relations
   b. Insert builder_menus entry (is_builder_generated = true)
   c. Insert builder permissions (Spatie: view/create/edit/delete {plural})
   d. Insert activity_logs entry (action: builder.resource.created, by: current user)
5. Tulis semua file ke disk + simpan checksum ke builder_generated_files
6. Run `php artisan migrate --path=database/migrations/{ts}_create_products_table.php`
7. Commit DB transaction
8. Clear caches: route, config, view, optimize
9. Trigger Wayfinder regen: `php artisan wayfinder:generate` (auto, sesuai keputusan §13)
10. Vite build → TIDAK (out of scope, dev manual rebuild)
```

Jika tahap 5–9 gagal → rollback file yang sudah ditulis + rollback migration + rollback DB transaction.

---

## 8. Backend Endpoint

Semua di bawah `/builder/*`, middleware `auth + verified + permission:manage builder`:

| Method | Path | Tujuan |
|---|---|---|
| GET | `/builder` | List resource |
| GET | `/builder/create` | Wizard new |
| POST | `/builder/draft` | Simpan draft (per-step) |
| GET | `/builder/{resource}/edit` | Edit existing |
| POST | `/builder/preview` | Preview diff (return list file + content) |
| POST | `/builder/generate` | Eksekusi generate (streamed response / job + websocket) |
| DELETE | `/builder/{resource}` | Hapus resource (soft/hard via query param) |
| GET | `/builder/menus` | Manage menu tree |
| POST | `/builder/menus` | Buat/update menu |

Long-running generation di-handle via **queued job** + channel `builder.{user_id}` (broadcasting) untuk update progress. Untuk v1, alternatif sederhana: synchronous request dengan streamed JSON chunks via `Symfony\Component\HttpFoundation\StreamedResponse`.

---

## 9. Permission Model

Permission baru untuk builder (di-seed sekali):
- `manage builder` — akses penuh builder UI.
- `view builder` — read-only (lihat list resource).

Per resource yang di-generate, otomatis dibuat 4 permission via Spatie:
- `view {plural}` (e.g. `view products`)
- `create {plural}`
- `edit {plural}`
- `delete {plural}`

Dimasukkan ke Spatie via `Permission::firstOrCreate(['name' => ...])`. Otomatis di-assign ke role `admin` (atau role yang dipilih di wizard step 5).

Policy yang di-generate akan map method ke permission ini, dipakai di controller via `authorizeResource()`.

---

## 10. Edge Cases & Safety

### 10.1. Conflict detection
- Sebelum overwrite file generated, hitung sha256 file di disk vs `builder_generated_files.checksum_at_generation`. Jika beda → file telah dimodifikasi manual.
- UI tampilkan warning + 3 opsi: **Overwrite** (backup ke `.bak`), **Skip** (jangan ubah file), **Merge manually** (download patch).

### 10.2. Reserved names
- Blacklist nama: `user`, `users`, `role`, `permission`, `media`, `setting`, dll. — semua yang sudah dipakai existing modules.
- Validasi snake_case, tidak boleh reserved word PHP/MySQL.

### 10.3. Rollback
- Generation pipeline (§7.4) wrap di DB transaction + try/catch.
- File yang sudah ditulis tapi step berikutnya gagal → hapus file + restore .bak jika ada.
- Migration yang sudah jalan tapi step berikutnya gagal → `migrate:rollback --step=1`.

### 10.4. Production guard
- Builder **diharamkan jalan di production** by default. Cek `app()->environment()`: jika `production` → block, kecuali ada env `BUILDER_ALLOW_PRODUCTION=true` + warning besar.
- Alasan: code generation menulis file → di production filesystem read-only / autoloader perlu re-dump.

### 10.5. Concurrency
- Lock per resource_name saat generate (advisory lock di DB) untuk hindari dua user generate resource sama bersamaan.

### 10.6. Field rename / type change
- Rename column → migration `renameColumn` (butuh doctrine/dbal).
- Type change → migration `change()` dengan warning kalau data loss potential (e.g. `text` → `string(50)`).
- Delete column → soft delete dulu (rename `__deleted_<column>`), confirm baru drop di migration berikutnya.

---

## 11. Roadmap

### Phase 0 — Prerequisite refactor (sebelum builder bisa dipasang)
- Buat migration `create_builder_menus_table` + `CoreMenuSeeder` yang isi semua core menu existing (Dashboard, Users, Access Control, App Settings, Activity, Media, System Health, Jobs, Sessions, Recycle Bin, Notifications, Reports) dengan `is_locked = true`.
- Refactor `resources/js/components/app-sidebar.tsx` & `nav-main.tsx` jadi recursive renderer yang baca dari `props.menus` (Inertia shared data). Hapus hardcoded menu list.
- Tambah middleware `permission:manage builder` dan seed permission `manage builder` + `view builder`.
- Setup folder `stubs/builder/` + command `php artisan vendor:publish --tag=builder-stubs` untuk override.
- Tambah `MenuComposer` (Inertia shared) yang query `builder_menus` (cached) lalu pass ke FE.

### Phase 1 — MVP (target: 1 wizard end-to-end)
- Wizard 6 step lengkap.
- Field types: `string`, `text`, `integer`, `boolean`, `date`, `select`.
- Relations: `belongs_to` saja.
- Menu builder dasar (flat, belum tree).
- Generate file + run migration sync (belum queue/streaming).
- Delete resource (hard delete saja).
- No conflict detection (overwrite kalau exist).

### Phase 2 — Robust
- Semua field type di §6 (termasuk file/image/rich_text/json).
- Relations: `has_many`, `belongs_to_many`.
- Menu builder tree + reorder.
- Conflict detection + diff UI.
- Edit existing resource (incremental migration).
- Queued generation + progress stream.

### Phase 3 — Polish
- Test generator (Pest).
- Factory & seeder generator.
- Import/export resource definition (JSON) untuk share antar project.
- Custom field type plugin API.

---

## 12. Out of Scope (untuk dipertimbangkan nanti)

- Visual layout builder (drag-drop posisi field di form).
- Multi-step form builder (wizard di dalam wizard).
- Workflow builder (state machine, transition).
- Inline editing di table builder.
- Report/chart builder.
- Multi-language / i18n per field label.
- Multi-tenant scoping.
- Versioning resource definition (history & rollback ke versi sebelumnya).
- AI-assisted field suggestion ("describe your entity → generate fields").

---

## 13. Keputusan Final

| # | Topik | Keputusan | Implikasi |
|---|---|---|---|
| 1 | Sidebar menu source | **Full migrate ke DB** — semua menu (termasuk core) dibaca dari `builder_menus` via Inertia shared prop | Core menu di-seed dengan flag `is_locked = true` (tidak bisa diedit/dihapus via UI). Sidebar.tsx di-refactor jadi recursive renderer. |
| 2 | Wayfinder regen | **Auto-regen** tiap akhir generation pipeline | Tambah step `php artisan wayfinder:generate` di pipeline §7.4 (step 9). Stub controller/page pakai typed wayfinder helpers. |
| 3 | Vite production build | **Out of scope** — dev manual rebuild | Builder hanya tulis file TSX. Dev: HMR Vite auto-pickup. Production: builder diblokir (§10.4), jadi tidak relevan. |
| 4 | Field type extension | **Hardcoded enum** untuk v1 | Tipe field di §6 hardcoded sebagai PHP enum + switch statement di generator. Tidak ada plugin API di v1 (bisa di-refactor jadi Registry di v2). |
| 5 | Audit log | **Default ON** — log semua aksi builder ke `activity_logs` | Setiap create/edit/delete resource, generate, dan modifikasi menu/permission via builder dicatat. Memanfaatkan `ActivityLog` model existing. |
| 6 | FE validation | **Server-side only** — ikut pattern existing | Form generated pakai uncontrolled input + Inertia `errors` prop, mirror pattern `resources/js/pages/users/form.tsx`. Tidak generate Zod schema. Tidak tambah dependency baru. |

> Semua keputusan di atas sudah dimasukkan ke section terkait (§4 schema, §7 generation, §10 safety, §11 roadmap).

---

## 14. Acceptance Criteria (Phase 1 MVP)

Dianggap selesai bila:

- [ ] Saya bisa buka `/builder`, klik "New Resource", isi wizard untuk entity `Product` dengan 5 field (name, price, description, is_active, category_id → relasi ke Category) dan submit.
- [ ] Setelah submit, tabel `products` ada di DB, file-file di §7.1 ter-generate, menu "Products" muncul di sidebar, dan saya bisa CRUD lewat `/products`.
- [ ] Permission `view products`, `create products`, `edit products`, `delete products` muncul di Spatie dan role admin auto-grant.
- [ ] Saya bisa hapus resource `Product` dan tabel, file, menu, permission semua bersih.
- [ ] Builder ditolak akses di production environment kecuali env override.
- [ ] Generate gagal di tengah jalan → state DB & filesystem kembali bersih (rollback).
