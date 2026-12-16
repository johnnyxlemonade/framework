# Uploads

Lemonade provides profile-based generic-file and image uploads through `UploadFactory`. A configured
uploader performs file-size, extension, server-detected MIME, risk-policy and private-path
validation before it delegates final persistence to internal storage infrastructure. Image profiles
add image and dimension validation and can re-encode the stored image.

## Configuration

Each profile declares an explicit `allowed_extensions` allowlist. The framework detects the actual
MIME type server-side through `ext-fileinfo`, then accepts the upload only when the detected MIME is
a `MimeTypeCatalog` match for the client filename extension and the catalog classification is
authorized by `UploadRiskPolicy`. Client-supplied MIME metadata is never trusted.
`allowed_mime_types` is not an upload configuration option.

```yaml
module: upload
config:
  images:
    admin-image:
      target_directory: images
      max_bytes: 5MB
      allowed_extensions:
        - jpg
        - jpeg
        - png
        - webp
      reencode: true

  files:
    admin-file:
      target_directory: files
      max_bytes: 10MB
      allowed_extensions:
        - jpg
        - jpeg
        - png
        - webp
        - pdf
        - doc
        - docx
        - xls
        - xlsx
        - txt
      allowed_risks:
        - container

    private-document:
      target_directory: documents
      visibility: private
      max_bytes: 10MB
      allowed_extensions:
        - pdf
        - txt
```

All uploads use private storage below `storage/uploads`. `visibility: private` may be
specified explicitly; any other value is rejected. There is no public storage mode.
Files are delivered by application endpoints, never by a filesystem URL.

`target_directory` selects a relative subdirectory such as `files` or `images`.
Both upload pipelines append `DirectoryPathGenerator::shard()` using the generated
filename without its extension, then store the generated filename in that shard.
The default SHA-256 shard depth is three two-hex-character segments. An explicit
depth remains available to callers that need a historical layout.
Chunk completion uses its existing publication token, so retry attempts retain the
same filename and shard. No database ID or application owner is required by the
Framework. `storedRelativePath()` is relative to `storage`, including `uploads/`.

The existing private MIME policy permits passive formats and requires every other
category to be listed explicitly in `allowed_risks`:

```yaml
module: upload
config:
  files:
    private-source-review:
      target_directory: source-review
      visibility: private
      max_bytes: 1MB
      allowed_extensions:
        - php
      allowed_risks:
        - executable
```

An explicit private risk authorization only permits storage. It does not make the content safe to
execute, include, render inline, deserialize, or extract. Container formats require explicit `container` authorization. Document profiles keep their
existing extension allowlists; the default document profile explicitly allows container formats.

## Target-local work files and publication

Before reading framework-owned upload bytes, the framework creates the final three-level shard and
exclusively opens a server-named `token.part` in that directory. There is no global staging payload
and no per-file publication directory. `UploadPathPolicy` validates the upload and chunk metadata
roots against the public web root and rejects traversal and symbolic-link components.

The framework does not trust `UploadedFileInterface::getSize()`. It reads the PSR stream from its
beginning, counts and hashes the bytes actually received, and stops before writing a byte beyond the
profile's `max_bytes` limit. Empty, unreadable, stalled, truncated, or throwing streams fail without
publishing a file. MIME detection, risk policy, and content validation use only the sealed, read-only
target-local snapshot.

Image snapshots are completely decoded before publication, including when `reencode` is `false`.
JPEG, PNG, and WebP decoding retains the image subsystem's width, height, pixel-count, input-byte,
codec, and conservative PHP memory-budget checks. With `reencode: true`, newly encoded bytes are
written to a sibling `token.encoded.part`, decoded again, and published; data trailing the original
image is therefore not retained.

After every required check succeeds, publication verifies the work file's measured size and SHA-256,
atomically hard-links it to the generated final name, and removes the `.part` name. Existing targets
are never replaced and a concurrent collision fails safely. Normal publication does not copy payload
bytes. Reusing an existing file on a completion retry still requires matching its size and digest.
A process failure can leave a sufficiently old work file; scheduled cleanup reclaims it without
exposing it through persistent-path or delivery contracts.

`target_directory` is always a relative directory below the private upload root. Absolute
paths, `.` or `..` segments, empty segments, backslashes, stream-wrapper syntax, control characters,
and symbolic-link path components are rejected. Fixed storage configuration is validated by
`UploadPathPolicy`; `UploadStorage` requires that policy as a constructor dependency.

`max_bytes` accepts either a positive raw byte integer, such as `10485760`, or a positive whole
number followed by `B`, `KB`, `MB`, or `GB`; whitespace before the unit is allowed and units are
case-insensitive. These units use binary multipliers: `1KB = 1024` bytes, `1MB = 1024 * 1024`
bytes, and `1GB = 1024 * 1024 * 1024` bytes. Zero, negative, decimal, unknown-unit, and overflowing
values are configuration errors.

Applications select an existing file or image profile and pass an `UploadedFileInterface` to the
configured uploader. The resulting `UploadedFile` or `UploadedImage` is the same regardless of how
the temporary upload bytes reached the framework. `storedPath()` is the absolute physical path;
`storedRelativePath()` is relative to application storage and must never be treated as a URL.
The obsolete visibility and public-relative-path accessors have been removed.

`UploadFactory` and its configured uploaders are the supported application API. `UploadStorage` is
internal trusted-code infrastructure: it enforces private paths, permissions, byte identity and
atomic publication, but deliberately does not perform MIME, risk or image validation. Passing
untrusted bytes to it directly bypasses the validated upload contract.

`FileUploadValidator`, `ImageUploadValidator`, `UploadService`, staging classes, and storage classes
are internal pipeline boundaries. Their constructors and method signatures may change as the
framework strengthens the pipeline; applications should continue to use `UploadFactory::file()` or
`UploadFactory::image()`.

Application-provided `MimeTypeDefinition` instances must now pass a `MimeRisk` explicitly. Omitting
the classification is a configuration error rather than an implicit `Passive` classification.

## Sequential chunk uploads

`ChunkUploadService` is an optional transport layer for applications that need to receive one file
in sequential chunks. It does not register HTTP routes or controllers: the consuming application
owns authorization, endpoint shape and response mapping.

The service is request-scoped and resolves the target profile through the existing `UploadFactory`.
Its public flow is:

```text
start -> append -> complete
                 \-> abort
```

`start($kind, $profile, $originalFilename, $declaredSize)` accepts an explicit `file` or `image`
kind, resolves the corresponding existing profile and rejects a declared size above that profile's
`max_bytes` before it creates temporary data. A private filesystem quota lock atomically reserves the
declared bytes and one active-session slot, including when multiple workers start uploads concurrently.
The client filename is retained only for extension validation; it is never used as a filesystem path.
Optional context must be JSON-serializable and fit the configured encoded-byte limit.

`append($uploadId, $offset, $body)` accepts exactly the next byte offset. It reads at most one
server-authorized chunk, verifies the assembled size against both the declared size and the
profile's maximum, then advances the stored offset and server-owned chunk counter only after the
full payload is flushed and synchronized and the metadata replacement is durable. If a process dies
after payload synchronization but before publishing the higher offset, the next append truncates the
unconfirmed tail back to the last stored offset before writing the retried chunk. A payload shorter
than its confirmed offset fails closed. Empty, stalled, throwing, oversized, parallel, and
out-of-order streams are rejected without advancing metadata. The chunk-count ceiling prevents
bypassing request-cost limits with an extreme number of tiny chunks.

`complete($uploadId)` verifies the final assembled size and submits the existing target-local
`.part` directly to the standard validators and publication flow without another payload copy:

```text
UploadFactory -> Configured*Uploader -> UploadService -> validators -> UploadStorage
```

Therefore MIME, extension, image, dimension and re-encoding behavior remain exactly the same as
for a normal multipart upload. Deterministic validation and image-processing failures atomically
retire the session. Storage and other infrastructure failures leave it retryable when no final file
was returned.

Successful completion stores a short-lived result receipt in the existing session metadata. A
repeated authorized `complete()` returns the same published result, including after a lost HTTP
response. The application calls `confirm()` after its database transaction commits; the receipt
remains until session expiry so another response retry cannot duplicate the database binding.
`append()`, `complete()`, `confirm()` and `abort()` serialize on a pre-created session lock.
Each session requires a random publication token distinct from its bearer upload ID.
Its lock is created during session initialization; missing locks are never recreated for old sessions. A retry after
process termination targets the same final filename, repeats all validation and processing, and may
reuse an existing regular file only when its measured size and SHA-256 exactly match the newly
validated snapshot. Different content fails closed and is never overwritten.

`abort($uploadId)` atomically retires the session directory, metadata and assembled payload. Calling
it for a missing valid session is safe. Physical deletion follows as best effort; an inactive retired
directory left by an interruption is reclaimed by a later cleanup pass.

## Limits and temporary storage

`ChunkUploadConfig` has these secure defaults:

- 2 MiB per chunk;
- 3600-second session TTL;
- 128 active sessions;
- 512 MiB total declared bytes reserved across active sessions;
- 1024 chunks per session;
- 16 KiB of encoded session context;
- 24 hours before an unlocked target-local work file is considered orphaned.

`ChunkUploadService::chunkBytes()` exposes the server-authoritative chunk limit to an application
endpoint; clients do not select their own maximum. Applications with a justified larger workload may
replace the `ChunkUploadConfig` singleton from an application provider. No environment variable,
database, Redis service, queue worker, or configuration change is required for the defaults.

Temporary data is stored outside the public web root below:

```text
storage/writable/uploads/chunks/<two-hex-character-shard>/<random-upload-id>/
```

Each session contains `meta.json` and a pre-created lock file. The assembled payload is the trusted
target-local `token.part` recorded in the metadata; chunk storage contains no second payload copy.
Directly derivable publication and replay values are not stored a second time: the publication token
is the validated `.part` filename and the previous chunk offset is the confirmed offset minus the
last accepted chunk size. Chunk session metadata is an internal runtime format without legacy-session
compatibility. Finish or explicitly abort active chunk sessions before deploying a version that
changes this format; stale metadata from the previous runtime must be retired by scheduled cleanup.
Directories use mode `0700`; private payload, metadata and lock files use `0600`. Session IDs are
cryptographically random bearer capabilities. Session, quota, and payload paths reject symbolic links.

## Cleanup

HTTP uploads and session creation do not scan storage. New sessions are fully prepared below a hidden
metadata initialization namespace while holding their session lock, then atomically published under
the global quota lock.

The explicit operational command remains available for production maintenance:

```bash
vendor/bin/lemonade upload:chunks:cleanup
```

A typical scheduler runs it every fifteen minutes from the application root:

```cron
*/15 * * * * cd /srv/application && php vendor/bin/lemonade upload:chunks:cleanup
```

It performs a complete explicit pass over expired or sufficiently old corrupt sessions, retired
session directories, target-local `.part` and `.encoded.part` files, and empty hexadecimal shard
directories. Cleanup obtains session and file locks without waiting, respects TTL, never follows
symbolic links, and never scans outside its private roots. Schedule it regularly; otherwise abandoned
work files and expired completion receipts remain until the next run.

Missing upload directories are created with mode `0700`; new upload files use `0600`.
Existing directories keep their deployment-managed permissions. Uploads do not traverse parent
directories to reset modes or require an exact mode match. Work files retain their read-only seal
during validation and publication.

Final publication requires local-filesystem atomic hard links. The link operation must succeed
before the temporary name is removed. Filesystems that do not support hard links fail without
copying or renaming over an existing target or exposing a partial file. Same-filesystem atomic rename support is likewise required for single-use chunk-session
retirement.

## Image originals and disposable variants

`ApplicationContext::uploadPath()` always resolves below `storage/uploads`.
`ImageVariantPathResolver` receives each original's validated upload-root-relative storage key from
application metadata. New originals use the same
`target_directory/{three-level-shard}/token.ext` layout as generic files; asset ID and source version
identify the logical image and its cache, not the physical original path.

Variants live separately under
`storage/cache/images/{shard}/{assetId}/{sourceVersion}/{variantKey}.{ext}`.
The existing `storage/cache/images/variant-locks` convention is unchanged. New variant caches use the
three-level shard, while asset ID, source version, and variant-key calculation remain unchanged.
Generation, cache lookup, reads, and cleanup use the same resolver. No old-original-path lookup or
fallback is provided.

Generated `ImageReference` instances expose dimensions and format, not a direct
public path. Framework no longer registers `PublicUploadImageUrlResolver` or an
automatic image view helper. Applications deliver uploads through their existing
endpoints; optional image view helpers require explicit application URL integration.

Deploy the new runtime together with the owning package's metadata migration. Historical originals
remain in place; their historical relative paths are stored as authoritative metadata. Existing data
is not migrated by bootstrap, requests, or cleanup. Variant cache is regeneratable and may be removed
during the maintenance rollout.
