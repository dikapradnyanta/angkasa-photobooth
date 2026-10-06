---
name: angkasabooth-notion-sync
description: >
  Skill untuk mensinkronkan status task di Notion Task Board AngkasaBooth.
  Aktifkan saat developer ingin update status task, PM ingin lihat progress
  sprint, atau saat perlu fetch data task dari Notion untuk konteks kerja.
---

# AngkasaBooth Notion Sync Skill

## Notion Resources

| Resource | ID | Link |
|----------|----|------|
| Main Workspace | `3dc1d2ea-b4df-81c5-98f7-d5158ca7d86d` | [Angkasa Booth](https://app.notion.com/p/Angkasa-Booth-3dc1d2eab4df81c598f7d5158ca7d86d) |
| Task Board DB | `9d49c80f-68f6-46f1-b439-f393a5ee04d2` | [Task Board](https://app.notion.com/p/Angkasa-Booth-3dc1d2eab4df81c598f7d5158ca7d86d) |
| SRS / SDS | `3dc1d2ea-b4df-81f3-aa03-e18711d52955` | [SRS/SDS](https://app.notion.com/p/3dc1d2eab4df81f3aa03e18711d52955) |
| API Reference | `3dc1d2ea-b4df-818f-98ee-c0647e84eadc` | [API Reference](https://app.notion.com/p/3dc1d2eab4df818f98eec0647e84eadc) |
| Database Schema | `3dc1d2ea-b4df-81b9-81ec-dd092edc3d00` | [DB Schema](https://app.notion.com/p/3dc1d2eab4df81b981ecdd092edc3d00) |
| Design System | `3dc1d2ea-b4df-8196-8864-dd1d162c9382` | [Design System](https://app.notion.com/p/3dc1d2eab4df81968864dd1d162c9382) |

## Task Board Properties

| Property | Type | Values |
|----------|------|--------|
| `Status` | select | Backlog, To Do, In Progress, Review/QA, Done |
| `Prioritas` | select | Tinggi, Sedang, Rendah |
| `Area` | select | Frontend, Backend, Integrasi, Dokumentasi |
| `Modul` | select | Auth, Booth, Decoration, Dashboard, API, Dokumentasi |
| `Fase` | select | F1 Fondasi, F2 Lanjutan |
| `Estimasi` | select | < 1 hari, 1 hari, 2-3 hari, > 3 hari |
| `Penanggung Jawab` | people | Tim member |
| `ID` | unique_id | Format: AB-XX |

## Cara Update Status Task (via Notion MCP)

Gunakan tool `API-patch-page` dengan page_id task:

```json
{
  "page_id": "<task-page-id>",
  "properties": {
    "Status": {
      "select": { "name": "Done" }
    }
  }
}
```

Status options: `Backlog` | `To Do` | `In Progress` | `Review/QA` | `Done`

## Cara Fetch Task Aktif (In Progress)

Query database Task Board untuk task "In Progress":
```json
{
  "database_id": "9d49c80f-68f6-46f1-b439-f393a5ee04d2",
  "filter": {
    "property": "Status",
    "select": { "equals": "In Progress" }
  }
}
```

## Cara Lihat Sprint Backlog (To Do)

```json
{
  "database_id": "9d49c80f-68f6-46f1-b439-f393a5ee04d2",
  "filter": {
    "property": "Status",
    "select": { "equals": "To Do" }
  },
  "sorts": [
    { "property": "Prioritas", "direction": "descending" }
  ]
}
```

## Workflow Otomatis (Manual tapi Terstandarisasi)

1. Developer mulai task → Update status "In Progress" via Notion atau Antigravity
2. Developer buat PR → Update status "Review/QA"
3. PM/QA selesai review → Update status "Done"
4. Setiap akhir sprint → PM cek semua task Fase aktif sudah "Done"

## ID Task yang Penting (F1 Fondasi — In Progress)

- **AB-55** — Setup repo, Git Flow, dan environment tim (task ini sendiri!)
  - Page ID: `3ea1d2ea-b4df-8115-a5de-d4997a3f6f08`
