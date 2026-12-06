# Private media library

The library uses HTTPS Basic authentication with username `admin`. Generate a password hash locally with a trusted password manager or PHP's `password_hash` and put that hash in `MEDIA_ADMIN_HASH` in the private environment. For example, in Bash or Zsh run `read -rs ZI_PASSWORD`, enter the password, then run `printf '%s' "$ZI_PASSWORD" | php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT), PHP_EOL;'` and `unset ZI_PASSWORD`. Copy the resulting hash verbatim into the private setting. A configured ADMIN_PASSWORD_HASH also grants access to Media. Leave both hashes empty to disable the routes. The FPM request must receive `HTTPS=on` and Basic credentials from your trusted web server. On a reverse proxy, configure this at the trusted ingress.

Open `/admin/media` over HTTPS. Selecting a file starts its upload. The Upload button also works with JavaScript disabled. Files appear newest first. Each download requires the same credentials. The starter stores metadata and content together in MySQL. Database backups therefore include uploaded files.

Set accepted formats on the library input in `modules/Media/fields/file.php`. The same input renders the picker and checks uploaded content with Fileinfo. When upgrading a site with a customized `MEDIA_TYPES` value, copy its intended formats into that input before deployment. The shipped library input accepts JPEG, PNG, WebP, PDF and plain text. Existing stored files remain available.

Set processing options directly on each input. For example, a profile photo can use a square crop:

```php
$avatar = new \Zi\FileInput('avatar', ['image/jpeg' => 'jpg', 'image/png' => 'png'],
    maxBytes: 2097152, imageMode: 'crop', imageWidth: 384, imageHeight: 384);
```

| Input option | Behavior |
| --- | --- |
| maxBytes | Maximum input and processed output size. Default 5 MiB, ceiling 10,000,000 bytes. Align PHP, Nginx and MySQL transport limits with your largest field. |
| imageMode | `fit` keeps the aspect ratio without enlargement. `crop` takes a centered crop and scales to the requested dimensions. |
| imageWidth and imageHeight | Output bounds for fit or exact dimensions for crop. Defaults are 1600 × 1200, with a maximum of 2400 per dimension. |

For an existing installation with customized `MEDIA_MAX_BYTES` or `MEDIA_IMAGE_*` values, transfer those values to the library input when upgrading.

Accepted JPEG, PNG and WebP images are decoded with GD and saved as WebP. Source images are limited to eight megapixels. PDF and plain text remain private downloads. Other explicitly allowed MIME types are stored as private downloads with the extension declared on the input. Use server-side rate limiting at the authentication endpoint for an internet-facing deployment.
