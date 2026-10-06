# Coding Standards — AngkasaBooth

Aturan ini berlaku untuk semua kode di proyek ini.
AI assistant WAJIB mengikuti standar ini saat membuat atau memodifikasi kode.

---

## Backend — Laravel 11 (PHP 8.3)

### Style
- Gunakan **Laravel Pint** (bukan PHP_CodeSniffer manual)
- Standard: PSR-12 + opinionated Laravel style
- Jalankan sebelum commit: `./vendor/bin/pint`

### Response API
Selalu gunakan format konsisten:
```json
{
  "success": true,
  "message": "Deskripsi singkat",
  "data": { ... }
}
```

Error:
```json
{
  "success": false,
  "message": "Pesan error yang informatif",
  "errors": { ... }
}
```

### Validasi
- Selalu gunakan `FormRequest`, BUKAN inline `$request->validate()`
- Pesan validasi dalam Bahasa Indonesia

### Model (MongoDB)
- Gunakan `mongodb/laravel-mongodb` (bukan Eloquent biasa)
- Fillable HARUS didefinisikan secara eksplisit
- Gunakan `$casts` untuk tipe data (terutama Carbon untuk tanggal)

### Auth / Security
- Semua endpoint (kecuali auth & client token) wajib `auth:sanctum` middleware
- Role check via `$user->role === 'admin'`
- Token sesi client disimpan di `sessions.client_token` (UUID)

### Testing
- Minimal 70% coverage untuk fitur baru
- Test file: `tests/Feature/` untuk endpoint API
- Gunakan `RefreshDatabase` + MongoDB test database

---

## Frontend — Vue.js 3 (Composition API)

### Style
- ESLint + Prettier (config ada di masing-masing `frontend/*/eslint.config.js`)
- Jalankan sebelum commit: `npm run lint`

### Komponen
- Gunakan `<script setup>` (tidak perlu `defineComponent`)
- Props HARUS didefinisikan dengan tipe dan default value
- Emit HARUS didefinisikan dengan `defineEmits`

```vue
<script setup>
const props = defineProps({
  sessionId: { type: String, required: true },
  isLoading: { type: Boolean, default: false }
})

const emit = defineEmits(['capture', 'close'])
</script>
```

### State Management (Pinia)
- Satu store per domain: `useSessionStore`, `useAssetStore`, dll.
- Jangan simpan state sensitif (token) di store yang tidak persisted
- Admin token: `localStorage` (Sanctum)
- Client token: `sessionStorage` (sesi sementara)

### API Calls
- Semua panggilan API via composable `useApi.js` atau Pinia action
- Jangan panggil `axios.get(...)` langsung di komponen
- Selalu handle loading, error, dan success state

### Penamaan File
- Views: `PascalCase.vue`
- Components: `PascalCase.vue`
- Composables: `useNama.js`
- Stores: `useNamaStore.js`
- Utils: `camelCase.js`

---

## Git & Commit

### Conventional Commits
Format: `<type>(<scope>): <deskripsi> <ID>`

```
feat(booth): tambah preview filter AB-12
fix(api): perbaiki 500 error di upload foto AB-15
chore(ci): update GitHub Actions Node version AB-55
docs(readme): update quick start guide AB-55
test(auth): tambah test login admin AB-23
```

### Branch Naming
```
feature/nama-fitur-AB-XX
fix/nama-bug-AB-XX
chore/nama-task-AB-XX
hotfix/nama-critical-fix-AB-XX
```

### Commit Rules
- Satu commit = satu perubahan logis
- Jangan commit file `.env`, `vendor/`, `node_modules/`, `dist/`
- Jangan commit `console.log()` atau `dd()` yang ketinggalan
