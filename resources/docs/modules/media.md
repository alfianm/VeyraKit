# Media Manager

**Routes:** `media.*` under `/media`.
**Permission:** `manage media`.

A simple upload library for shared assets — logos, favicons, brochures, attachments. Soft-deletes are enabled, so deletes go to the recycle bin.

## Features

- Upload (single file at a time today; multi-file planned).
- Search by filename.
- Stats — total assets, total size.
- Soft delete and restore.

## Storage

Files are stored on the default Laravel filesystem disk (`config/filesystems.php`). The kit ships configured for `local`. For production:

1. Configure an S3 disk in `config/filesystems.php`.
2. Set `FILESYSTEM_DISK=s3` in `.env`.
3. Existing rows continue to work — only new uploads land on the new disk.

## Files

| Layer      | File                                            |
| ---------- | ----------------------------------------------- |
| Controller | `app/Http/Controllers/MediaAssetController.php` |
| Page       | `resources/js/pages/media/index.tsx`            |
| Model      | `app/Models/MediaAsset.php`                     |

## Surfacing media elsewhere

Media records expose a `url` accessor. To embed an image in another module:

```php
$asset = MediaAsset::find($id);
$url = $asset->url; // safe to render in <img>
```

## Roadmap

- Bulk upload via drag-and-drop.
- Image variants (thumb, medium) auto-generated on upload.
- Inline picker for the App Settings → Branding logo field.

Next: [Activity Log](/docs/activity-log).
