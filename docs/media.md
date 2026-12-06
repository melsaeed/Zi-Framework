# Private media library

The library uses HTTPS Basic authentication with username `admin`. Generate a password hash locally with a trusted password manager or PHP's `password_hash` and put that hash in `MEDIA_ADMIN_HASH` in the private environment. For example, in Bash or Zsh run `read -rs ZI_PASSWORD`, enter the password, then run `printf '%s' "$ZI_PASSWORD" | php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT), PHP_EOL;'` and `unset ZI_PASSWORD`. Copy the resulting hash verbatim into the private setting. A configured ADMIN_PASSWORD_HASH also grants access to Media. Leave both hashes empty to disable the routes. The FPM request must receive `HTTPS=on` and Basic credentials from your trusted web server. On a reverse proxy, configure this at the trusted ingress.

Open `/admin/media` over HTTPS. Selecting a file starts its upload. The Upload button also works with JavaScript disabled. Files appear newest first. Each download requires the same credentials. The starter stores metadata and content together in MySQL. Database backups therefore include uploaded files.

Set accepted formats on the library input in `modules/Media/fields/file.php`. The same input renders the picker and checks uploaded content with Fileinfo. When upgrading a site with a customized `MEDIA_TYPES` value, copy its intended formats into that input before deployment. The shipped library input accepts JPEG, PNG, WebP, PDF and plain text. Existing stored files remain available.

| Setting | Meaning |
| --- | --- |
| MEDIA_MAX_BYTES | Input and output byte limit, capped at 10 MB. Align PHP upload_max_filesize, post_max_size, Nginx client_max_body_size and MySQL max_allowed_packet with this value and allow room for request overhead. |
| MEDIA_IMAGE_MODE | fit preserves the aspect ratio without enlarging. crop fills the target dimensions with a center crop. |
| MEDIA_IMAGE_WIDTH and MEDIA_IMAGE_HEIGHT | Output bounds for fit or exact dimensions for crop. Each dimension is capped at 2400 pixels. |

Accepted JPEG, PNG and WebP images are decoded with GD and saved as WebP. Source images are limited to eight megapixels. PDF and plain text remain private downloads. Other explicitly allowed MIME types are stored as private downloads with the extension declared on the input. Use server-side rate limiting at the authentication endpoint for an internet-facing deployment.
